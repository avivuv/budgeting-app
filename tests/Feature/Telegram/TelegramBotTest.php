<?php

use App\Clients\Telegram\TelegramApiException;
use App\Clients\Telegram\TelegramClient;
use App\Enums\FamilyRole;
use App\Enums\ReceiptStatus;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Jobs\ProcessReceiptJob;
use App\Jobs\SendTelegramMessageJob;
use App\Models\Receipt;
use App\Models\TelegramChat;
use App\Models\TelegramDraft;
use App\Models\TelegramOutbox;
use App\Models\TelegramUpdate;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\RecurringReminderNotification;
use App\Services\Telegram\TelegramDeliveryService;
use App\Services\Telegram\TelegramLinkService;
use App\Services\Telegram\TelegramNotificationService;
use App\Services\Telegram\TelegramPollingService;
use App\Services\Telegram\TelegramUpdateService;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\GoldenFamily;

beforeEach(function () {
    $this->travelTo('2026-12-26 12:00:00');
    config(['telegram.token' => '123456:test-token', 'telegram.username' => 'BudgetTestBot', 'telegram.webhook_secret' => 'test-secret']);
    Queue::fake();
    Notification::fake();
    Http::preventStrayRequests();
    $this->golden = GoldenFamily::seed();
    foreach ([1101 => $this->golden->ayah, 1102 => $this->golden->ibu] as $id => $user) {
        $user->forceFill(['telegram_user_id' => $id, 'telegram_chat_id' => $id, 'telegram_default_family_id' => $this->golden->family->id])->save();
    }
    TelegramChat::query()->create(['chat_id' => -1001, 'title' => 'Grup Keluarga']);
});

function tgMessage(string $text, int $sender = 1101, ?int $chat = null, array $extra = []): array
{
    $chat ??= $sender;

    return ['message' => array_replace_recursive([
        'message_id' => 88, 'from' => ['id' => $sender, 'is_bot' => false],
        'chat' => ['id' => $chat, 'type' => $chat < 0 ? 'supergroup' : 'private', 'title' => 'Keluarga'], 'text' => $text,
    ], $extra)];
}

it('[TG-06] auto-saves only complete text transactions when enabled [BR-B12]', function () {
    $this->golden->family->forceFill(['settings' => ['telegram' => ['auto_save' => true]]])->save();
    tgProcess(tgMessage('bensin 50rb'));
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(1);
    tgProcess(tgMessage('sesuatu 123rb'));
    expect(TelegramDraft::query()->where('status', 'pending')->count())->toBe(1)
        ->and(Transaction::query()->where('source', 'telegram')->count())->toBe(1);
});

it('[TG-07] refuses unlinked outsiders viewers removed members and deleted families [BR-J04][BR-B09]', function () {
    tgProcess(tgMessage('/c bensin 50rb', 9999, -1001));
    $this->golden->family->members()->updateExistingPivot($this->golden->ibu->id, ['role' => FamilyRole::Viewer->value]);
    tgProcess(tgMessage('/c bensin 50rb', 1102, -1001));
    $this->golden->family->members()->detach($this->golden->ibu->id);
    tgProcess(tgMessage('/c bensin 50rb', 1102, -1001));
    $this->golden->family->delete();
    tgProcess(tgMessage('bensin 50rb'));
    expect(TelegramDraft::withoutGlobalScopes()->count())->toBe(0);
});

it('[TG-13] scans a photo then reviews and confirms split once without auto-saving [BR-H07][BR-H08]', function () {
    config(['receipt.driver' => 'fake', 'filesystems.uploads' => 'local']);
    Storage::fake('local');
    $this->golden->family->forceFill(['settings' => ['telegram' => ['auto_save' => true]]])->save();
    $image = UploadedFile::fake()->image('struk.jpg', 120, 140);
    Http::fake([
        'https://api.telegram.org/bot*/getFile' => Http::response(['ok' => true, 'result' => ['file_path' => 'photos/struk.jpg', 'file_size' => $image->getSize()]]),
        'https://api.telegram.org/file/*' => Http::response(file_get_contents($image->getPathname()), 200, ['Content-Type' => 'image/jpeg']),
    ]);
    tgProcess(tgMessage('', extra: ['photo' => [['file_id' => 'photo-1', 'file_size' => $image->getSize()]]]));
    $draft = TelegramDraft::query()->sole();
    $receipt = Receipt::query()->sole();
    expect($receipt->status)->toBe(ReceiptStatus::Pending)->and(Transaction::query()->where('source', 'receipt')->count())->toBe(0);
    app()->call([new ProcessReceiptJob($this->golden->family->id, $receipt->id), 'handle']);
    $receipt->refresh();
    $draft->refresh();
    expect($receipt->status)->toBe(ReceiptStatus::Parsed);
    tgProcess(['callback_query' => array_replace_recursive(tgCallback($draft)['callback_query'], ['data' => 'wallet:'.$draft->id.':'.$this->golden->wallets['Tunai']->id])]);
    tgProcess(tgCallback($draft, 'split'));
    tgProcess(tgCallback($draft, 'split'));
    expect($receipt->fresh()->status)->toBe(ReceiptStatus::Confirmed)
        ->and((int) Transaction::query()->where('receipt_id', $receipt->id)->sum('amount'))->toBe($receipt->total);
    $this->assertDatabaseHas('transactions', ['receipt_id' => $receipt->id, 'created_by' => $this->golden->ayah->id, 'source' => 'receipt']);
});

it('[TG-14] rejects oversized documents and unsafe Telegram file paths before storing a scan', function () {
    tgProcess(tgMessage('', extra: ['document' => ['file_id' => 'huge', 'file_name' => 'huge.pdf', 'file_size' => 11 * 1024 * 1024]]));
    Http::assertNothingSent();
    Http::fake(['*' => Http::response(['ok' => true, 'result' => ['file_path' => '../secret.txt']])]);
    tgProcess(tgMessage('', extra: ['document' => ['file_id' => 'unsafe', 'file_name' => 'struk.pdf', 'file_size' => 100]]));
    expect(Receipt::query()->count())->toBe(0)->and(TelegramDraft::query()->count())->toBe(0);
    Http::assertSentCount(1);
});

it('[TG-15] builds summaries budgets recent previews and PDF using existing services', function () {
    foreach (['/hariini', '/minggu', '/bulan', '/budget', '/terakhir', '/laporan 2026-10'] as $command) {
        tgProcess(tgMessage($command));
    }
    expect(TelegramDraft::query()->where('status', 'saved')->count())->toBe(5);
    $pdf = TelegramOutbox::query()->where('method', 'sendDocument')->sole();
    expect(base64_decode($pdf->payload['document_base64']))->toStartWith('%PDF');
});

it('[TG-16] deduplicates group notifications and rechecks membership and link at delivery', function () {
    $notification = new RecurringReminderNotification($this->golden->family->id, $this->golden->family->name, 1, 'Listrik', 'Rp 100.000', '2026-12-26', '26 Des 2026', false);
    $notices = app(TelegramNotificationService::class);
    $notices->send($this->golden->ayah, $notification);
    $notices->send($this->golden->ibu, $notification);
    expect(TelegramOutbox::query()->where('chat_id', -1001)->count())->toBe(1);
    $outbox = TelegramOutbox::query()->where('chat_id', 1102)->sole();
    $this->golden->family->members()->detach($this->golden->ibu->id);
    app(TelegramDeliveryService::class)->send($outbox->id);
    Http::assertNothingSent();
    expect($outbox->fresh()->sent_at)->not->toBeNull();
    $outbox = TelegramOutbox::query()->where('chat_id', 1101)->sole();
    Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 990]])]);
    app(TelegramDeliveryService::class)->send($outbox->id);
    app(TelegramDeliveryService::class)->send($outbox->id);
    Http::assertSentCount(1);
});

it('[TG-17] honors Telegram retry_after and uses bounded delivery rates', function () {
    Http::fake(['*' => Http::response(['ok' => false, 'parameters' => ['retry_after' => 17]], 429)]);
    try {
        app(TelegramClient::class)->call('sendMessage', ['chat_id' => 1101, 'text' => 'Test']);
    } catch (TelegramApiException $e) {
        expect($e->retryAfter)->toBe(17);
    }
    $job = new SendTelegramMessageJob(1, -1001);
    expect($job->middleware())->toHaveCount(2);
    $limiter = RateLimiter::limiter('telegram-chat');
    expect($limiter($job)->maxAttempts)->toBe(20);
    $delivery = app(TelegramDeliveryService::class);
    $delivery->message(1101, 'Retry test', familyId: $this->golden->family->id, userId: $this->golden->ayah->id);
    $outbox = TelegramOutbox::query()->sole();
    $queued = new SendTelegramMessageJob($outbox->id, 1101);
    $worker = Mockery::mock(Job::class);
    $worker->shouldReceive('release')->once()->with(17);
    $queued->setJob($worker);
    $queued->handle($delivery);
    expect($outbox->fresh()->sent_at)->toBeNull();
});

it('[TG-17] suppresses an unchanged preview and stops delivery to a blocked bot chat', function () {
    Http::fake([
        '*/editMessageText' => Http::response(['ok' => false, 'description' => 'Bad Request: message is not modified'], 400),
        '*/sendMessage' => Http::response(['ok' => false, 'description' => 'Forbidden'], 403),
    ]);
    expect(app(TelegramClient::class)->call('editMessageText', ['chat_id' => 1101, 'message_id' => 1, 'text' => 'Same']))->toBeTrue();
    $delivery = app(TelegramDeliveryService::class);
    $delivery->message(1101, 'Blocked test', familyId: $this->golden->family->id, userId: $this->golden->ayah->id);
    $outbox = TelegramOutbox::query()->sole();
    (new SendTelegramMessageJob($outbox->id, 1101))->handle($delivery);
    expect($this->golden->ayah->fresh()->telegram_chat_id)->toBeNull()->and($outbox->fresh()->sent_at)->not->toBeNull();
});

it('[TG-19] exposes no previous tenant groups to a user without a family', function () {
    $new = User::factory()->create();
    Sanctum::actingAs($new, ['read', 'write']);
    $this->getJson('/api/v1/telegram')->assertOk()->assertJsonPath('data.groups', [])->assertJsonPath('data.can_manage', false);
    $this->postJson('/api/v1/telegram/link', ['purpose' => 'private'])->assertCreated();
    $this->postJson('/api/v1/telegram/link', ['purpose' => 'group'])->assertForbidden();
});

it('[TG-12] preserves newer web edits when a saved transaction receives a reply correction [BR-J10]', function () {
    tgProcess(tgMessage('bensin 50rb'));
    $draft = TelegramDraft::query()->sole();
    $draft->forceFill(['message_id' => 456])->save();
    tgProcess(tgCallback($draft));
    $transaction = Transaction::query()->where('source', 'telegram')->sole();
    Sanctum::actingAs($this->golden->ayah, ['read', 'write']);
    $this->putJson('/api/v1/transactions/'.$transaction->id, [
        'type' => 'expense', 'amount' => '50rb', 'date' => $transaction->date->toDateString(),
        'wallet_id' => $this->golden->wallets['BCA']->id, 'category_id' => $transaction->category_id, 'note' => 'Diubah di web', 'tags' => [],
    ])->assertOk();
    tgProcess(tgMessage('ubah 45rb', extra: ['reply_to_message' => ['message_id' => 456, 'from' => ['is_bot' => true, 'username' => 'BudgetTestBot']]]));
    expect($transaction->fresh()->amount)->toBe(45000)->and($transaction->fresh()->wallet_id)->toBe($this->golden->wallets['BCA']->id)->and($transaction->fresh()->note)->toBe('Diubah di web');
});

it('[TG-07] rejects forged transfer category callbacks without poisoning the update queue', function () {
    tgProcess(tgMessage('tf 50rb bca ke gopay'));
    $draft = TelegramDraft::query()->sole();
    $id = tgProcess(tgCallback($draft, 'cats'));
    expect(TelegramUpdate::query()->findOrFail($id)->processed_at)->not->toBeNull()
        ->and(Transaction::query()->where('source', 'telegram')->count())->toBe(0);
});

it('[TG-18] keeps polling offset after persistence and refuses to overwrite webhook mode', function () {
    Http::fake([
        '*/getWebhookInfo' => Http::sequence()
            ->push(['ok' => true, 'result' => ['url' => '']])
            ->push(['ok' => true, 'result' => ['url' => '']])
            ->push(['ok' => true, 'result' => ['url' => 'https://example.test/telegram/webhook']]),
        '*/getUpdates' => Http::response(['ok' => true, 'result' => [['update_id' => 9876, ...tgMessage('/bantuan')]]]),
    ]);
    $this->artisan('telegram:poll --once')->assertSuccessful();
    $this->artisan('telegram:poll --once')->assertSuccessful();
    expect(TelegramUpdate::query()->where('update_id', 9876)->count())->toBe(1);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/getUpdates') && $request['offset'] === 9877);
    expect(fn () => app(TelegramPollingService::class)->checkMode())->toThrow(RuntimeException::class);
});

it('[TG-18] registers a secure webhook path and deletes it without discarding pending updates', function () {
    Http::fake(['*' => Http::response(['ok' => true, 'result' => true])]);
    $this->artisan('telegram:set-webhook http://example.test')->assertFailed();
    Http::assertNothingSent();
    $this->artisan('telegram:set-webhook https://example.test')->assertSuccessful();
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/setWebhook') && $request['url'] === 'https://example.test/telegram/webhook' && $request['secret_token'] === 'test-secret');
    $this->artisan('telegram:delete-webhook')->assertSuccessful();
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/deleteWebhook') && $request['drop_pending_updates'] === false);
});

it('[TG-19] repeats linking-code creation with the same idempotency key without minting another credential [BR-B13]', function () {
    Sanctum::actingAs($this->golden->ayah, ['read', 'write']);
    $first = $this->withHeader('Idempotency-Key', 'telegram-link-retry')->postJson('/api/v1/telegram/link', ['purpose' => 'private'])->assertCreated()->json('data.code');
    $this->postJson('/api/v1/telegram/link', ['purpose' => 'private'])->assertCreated()->assertJsonPath('data.code', $first);
    $this->assertDatabaseCount('telegram_link_codes', 1);
});

it('[TG-19] protects settings and scopes group revocation and unlinks pending credentials', function () {
    $this->getJson('/api/v1/telegram')->assertUnauthorized();
    Sanctum::actingAs($this->golden->ayah, ['read', 'write']);
    $this->getJson('/api/v1/telegram')->assertOk()->assertJsonPath('data.linked', true)->assertJsonMissingPath('data.token');
    $this->postJson('/api/v1/telegram/link', ['purpose' => 'private'])->assertCreated()->assertJsonStructure(['data' => ['code', 'qr_svg', 'url', 'expires_at']]);
    $this->patchJson('/api/v1/telegram', ['auto_save' => true, 'group_show_balance' => true])->assertOk()->assertJsonPath('data.auto_save', true);
    Sanctum::actingAs($this->golden->ibu, ['read', 'write']);
    $this->patchJson('/api/v1/telegram', ['group_show_balance' => false])->assertForbidden();
    $this->patchJson('/api/v1/telegram', ['notifications_enabled' => false])->assertOk()->assertJsonPath('data.notifications_enabled', false);
    Sanctum::actingAs($this->golden->ayah, ['read']);
    $this->postJson('/api/v1/telegram/link', ['purpose' => 'private'])->assertForbidden();
    Sanctum::actingAs($this->golden->ayah, ['read', 'write']);
    $this->patchJson('/api/v1/telegram', ['auto_save' => false])->assertOk();
    tgProcess(tgMessage('bensin 50rb'));
    $this->deleteJson('/api/v1/telegram/groups/99999')->assertNotFound();
    $this->deleteJson('/api/v1/telegram/link')->assertNoContent();
    expect($this->golden->ayah->fresh()->telegram_user_id)->toBeNull()
        ->and(TelegramDraft::query()->sole()->status)->toBe('cancelled');
    $this->assertDatabaseMissing('telegram_link_codes', ['user_id' => $this->golden->ayah->id]);
});

it('[TG-20] deactivates a removed group binding and a blocked private chat', function () {
    foreach ([-1001, 1101] as $chatId) {
        tgProcess(['my_chat_member' => ['chat' => ['id' => $chatId], 'new_chat_member' => ['status' => 'kicked']]]);
    }
    expect(TelegramChat::query()->sole()->is_active)->toBeFalse()->and($this->golden->ayah->fresh()->telegram_chat_id)->toBeNull();
});

it('[TG-21] cleans old processed envelopes and purges family Telegram data without deleting users', function () {
    $id = tgProcess(tgMessage('bensin 50rb'));
    TelegramUpdate::query()->whereKey($id)->update(['updated_at' => now()->subDays(2)]);
    $draft = TelegramDraft::query()->sole();
    $draft->forceFill(['expires_at' => now()->subDays(2)])->save();
    app(TelegramUpdateService::class)->cleanup();
    expect(TelegramUpdate::query()->count())->toBe(0)->and(TelegramDraft::query()->count())->toBe(0);
    tgProcess(tgMessage('parkir 5rb'));
    $this->golden->family->forceFill(['deleted_at' => now()->subDays(31)])->save();
    $this->artisan('families:purge')->assertSuccessful();
    $this->assertDatabaseMissing('telegram_chats', ['family_id' => $this->golden->family->id]);
    $this->assertDatabaseMissing('telegram_drafts', ['family_id' => $this->golden->family->id]);
    $this->assertDatabaseMissing('telegram_outbox', ['target_family_id' => $this->golden->family->id]);
    $this->assertDatabaseHas('users', ['id' => $this->golden->ayah->id, 'telegram_default_family_id' => null]);
});

function tgProcess(array $payload, ?int $updateId = null): int
{
    static $next = 1;
    $service = app(TelegramUpdateService::class);
    $id = $service->accept(['update_id' => $updateId ?? $next++, ...$payload]);
    $service->process($id);

    return $id;
}

function tgCallback(TelegramDraft $draft, string $action = 'save', int $sender = 1101, ?int $chat = null): array
{
    $chat ??= $draft->chat_id;

    return ['callback_query' => ['id' => 'cb-'.random_int(1, 999999), 'from' => ['id' => $sender], 'data' => $action.':'.$draft->id,
        'message' => ['message_id' => $draft->message_id ?? 5, 'chat' => ['id' => $chat, 'type' => $chat < 0 ? 'supergroup' : 'private']]]];
}

it('[TG-04] validates webhook authentication and envelope before accepting work', function () {
    $payload = ['update_id' => 901, ...tgMessage('bensin 50rb')];
    $this->postJson('/telegram/webhook', $payload)->assertForbidden();
    $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'wrong')->postJson('/telegram/webhook', $payload)->assertForbidden();
    $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'test-secret')->postJson('/telegram/webhook', ['update_id' => -1])->assertUnprocessable();
    $this->postJson('/telegram/webhook', $payload)->assertOk()->assertJsonPath('ok', true);
    expect(TelegramUpdate::query()->count())->toBe(1)->and(Transaction::query()->where('source', 'telegram')->count())->toBe(0);
    config(['telegram.webhook_secret' => '']);
    $this->postJson('/telegram/webhook', $payload)->assertStatus(503);
});

it('[TG-05][TG-06] processes duplicate updates and confirms multiple lines exactly once [BR-J08][BR-B13][BR-B12]', function () {
    $payload = tgMessage("bensin 50rb\nparkir 5rb");
    $id = tgProcess($payload, 5001);
    tgProcess($payload, 5001);
    app(TelegramUpdateService::class)->process($id);
    expect(TelegramDraft::query()->count())->toBe(2);
    foreach (TelegramDraft::query()->get() as $draft) {
        tgProcess(tgCallback($draft));
        tgProcess(tgCallback($draft));
    }
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(2)
        ->and((int) Transaction::query()->where('source', 'telegram')->sum('amount'))->toBe(55000);
    $this->assertDatabaseHas('transactions', ['source' => 'telegram', 'created_by' => $this->golden->ayah->id, 'amount' => 50000]);
});

it('[TG-01] consumes private linking codes once and rejects expired codes [BR-J01]', function () {
    $this->golden->ayah->forceFill(['telegram_user_id' => null, 'telegram_chat_id' => null])->save();
    $links = app(TelegramLinkService::class);
    $link = $links->create($this->golden->ayah, 'private');
    expect($link->qrSvg)->toContain('<svg')->and($link->url)->toContain('https://t.me/BudgetTestBot?start=');
    tgProcess(tgMessage('/start '.$link->code));
    expect($this->golden->ayah->fresh()->telegram_user_id)->toBe(1101);
    tgProcess(tgMessage('/start '.$link->code));
    expect(TelegramOutbox::query()->latest('id')->first()->payload['text'])->toContain('Kode tidak valid');
    $link = $links->create($this->golden->ayah, 'private');
    $this->travel(16)->minutes();
    tgProcess(tgMessage('/start '.$link->code));
    expect(TelegramOutbox::query()->latest('id')->first()->payload['text'])->toContain('kedaluwarsa');
});

it('[TG-02][TG-03] binds a group only for its linked code issuer with manage permission [BR-J02][BR-J03]', function () {
    $links = app(TelegramLinkService::class);
    $link = $links->create($this->golden->ayah, 'group');
    tgProcess(tgMessage('/hubungkan '.$link->code, 1102, -2002));
    $this->assertDatabaseMissing('telegram_chats', ['chat_id' => -2002]);
    tgProcess(tgMessage('/hubungkan '.$link->code, 1101, -2002));
    $this->assertDatabaseHas('telegram_chats', ['chat_id' => -2002, 'family_id' => $this->golden->family->id]);
    $link = $links->create($this->golden->ibu, 'private');
    tgProcess(tgMessage('/start '.$link->code, 1101));
    expect($this->golden->ayah->fresh()->telegram_user_id)->toBe(1101)->and($this->golden->ibu->fresh()->telegram_user_id)->toBe(1102);
    expect(fn () => $links->create($this->golden->ibu, 'group'))->toThrow(TelegramRuleException::class);
});

it('[TG-07] rejects another actor another chat expired drafts and suspended families [BR-J04][BR-J05][BR-I05][BR-I06]', function () {
    tgProcess(tgMessage('/c bensin 50rb', 1101, -1001));
    $draft = TelegramDraft::query()->sole();
    tgProcess(tgCallback($draft, sender: 1102));
    tgProcess(tgCallback($draft, chat: -9999));
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(0);
    $this->travel(11)->minutes();
    tgProcess(tgCallback($draft));
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(0);
    $this->golden->family->forceFill(['suspended_at' => now()])->save();
    tgProcess(tgMessage('bensin 50rb'));
    expect(TelegramDraft::query()->count())->toBe(1);
});

it('[TG-08] ignores ordinary group chatter and commands addressed to another bot [BR-J06]', function () {
    foreach (['bensin 50rb', '/c@OtherBot bensin 50rb', '@BudgetTestBotOther bensin 50rb'] as $text) {
        tgProcess(tgMessage($text, chat: -1001));
    }
    expect(TelegramDraft::query()->count())->toBe(0);
    tgProcess(tgMessage('@BudgetTestBot bensin 50rb', chat: -1001));
    expect(TelegramDraft::query()->count())->toBe(1);
    tgProcess(tgMessage('/c@BudgetTestBot parkir 5rb', chat: -1001));
    expect(TelegramDraft::query()->count())->toBe(2);
});

it('[TG-09] obeys group balance visibility without changing private access [BR-J07]', function () {
    tgProcess(tgMessage('/saldo', chat: -1001));
    expect(TelegramOutbox::query()->latest('id')->first()->payload['text'])->toContain('Saldo tidak ditampilkan');
    $this->golden->family->forceFill(['settings' => ['group_show_balance' => true]])->save();
    tgProcess(tgMessage('/saldo', chat: -1001));
    expect(TelegramOutbox::query()->latest('id')->first()->payload['text'])->toContain('16.412.500');
    tgProcess(tgMessage('/saldo'));
    expect(TelegramOutbox::query()->latest('id')->first()->payload['text'])->toContain('16.412.500');
});

it('[TG-10] switches private defaults independently from the web family [BR-J09]', function () {
    $second = createFamily($this->golden->ayah, 'Kedua');
    $this->golden->ayah->forceFill(['current_family_id' => $this->golden->family->id])->save();
    $callback = ['callback_query' => ['id' => 'family-choice', 'from' => ['id' => 1101], 'data' => 'family:'.$second->id, 'message' => ['chat' => ['id' => 1101, 'type' => 'private']]]];
    tgProcess($callback);
    expect($this->golden->ayah->fresh()->telegram_default_family_id)->toBe($second->id)
        ->and($this->golden->ayah->fresh()->current_family_id)->toBe($this->golden->family->id);
});

it('[TG-11] undoes only the most recently created transaction of the sender within 24 hours [BR-B10]', function () {
    tgProcess(tgMessage('bensin 50rb'));
    $draft = TelegramDraft::query()->sole();
    tgProcess(tgCallback($draft));
    $own = Transaction::query()->where('source', 'telegram')->sole();
    tgProcess(tgMessage('parkir 5rb', 1102));
    $other = TelegramDraft::query()->where('user_id', $this->golden->ibu->id)->sole();
    tgProcess(tgCallback($other, sender: 1102));
    tgProcess(tgMessage('/undo'));
    $this->assertSoftDeleted('transactions', ['id' => $own->id]);
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(1);
    $this->travel(25)->hours();
    tgProcess(tgMessage('/undo', 1102));
    expect(Transaction::query()->where('source', 'telegram')->count())->toBe(1);
});

it('[TG-12] corrects a pending and saved transaction by replying with normal edit rules [BR-J10][BR-B09][BR-B14]', function () {
    tgProcess(tgMessage('bensin 50rb'));
    $draft = TelegramDraft::query()->sole();
    $draft->forceFill(['message_id' => 555])->save();
    $reply = ['reply_to_message' => ['message_id' => 555, 'from' => ['is_bot' => true, 'username' => 'BudgetTestBot']]];
    tgProcess(tgMessage('ubah 45rb', extra: $reply));
    tgProcess(tgCallback($draft));
    $transaction = Transaction::query()->where('source', 'telegram')->sole();
    expect($transaction->amount)->toBe(45000);
    foreach (['kategori belanja', 'dompet bca', 'tanggal kemarin', 'catatan bensin motor'] as $correction) {
        tgProcess(tgMessage($correction, extra: $reply));
    }
    $transaction->refresh();
    expect($transaction->wallet_id)->toBe($this->golden->wallets['BCA']->id)->and($transaction->category_id)->toBe($this->golden->categories['Belanja']->id)->and($transaction->note)->toBe('bensin motor');
    $this->assertDatabaseHas('activity_log', ['subject_id' => $transaction->id, 'causer_id' => $this->golden->ayah->id, 'event' => 'updated'], 'activity');
    tgProcess(tgMessage('hapus', extra: $reply));
    $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
});
