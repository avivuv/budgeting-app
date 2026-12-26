<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\DTOs\Receipt\ReceiptDraftData;
use App\DTOs\Telegram\TelegramContextData;
use App\DTOs\Transaction\TransactionData;
use App\Enums\ReceiptConfirmMode;
use App\Enums\ReceiptStatus;
use App\Enums\TransactionType;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\TelegramDraft;
use App\Models\Transaction;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Receipt\ReceiptService;
use App\Services\Transaction\TransactionParser;
use App\Services\Transaction\TransactionService;
use App\Support\Money\MoneyFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TelegramDraftService
{
    public function __construct(
        private readonly TelegramRepositoryInterface $telegram,
        private readonly TelegramDeliveryService $delivery,
        private readonly TransactionService $transactions,
        private readonly TransactionParser $parser,
        private readonly ReceiptService $receipts,
        private readonly TelegramDraftOptionsService $options,
    ) {}

    public function text(TelegramContextData $context, string $text): void
    {
        Gate::forUser($context->user)->authorize('create', Transaction::class);
        foreach ($this->parser->parse($text) as $parsed) {
            if ($parsed->amount === null) {
                $this->delivery->message($context->chatId, __('telegram.help'));

                continue;
            }
            $draft = $this->create($context, [
                'type' => $parsed->type->value, 'amount' => $parsed->amount, 'date' => $parsed->date,
                'wallet_id' => $parsed->walletId, 'to_wallet_id' => $parsed->toWalletId, 'category_id' => $parsed->categoryId,
                'note' => $parsed->note, 'tags' => $parsed->tags, 'source' => 'telegram',
            ]);
            if ($parsed->complete && data_get($context->family->settings, 'telegram.auto_save', false)) {
                $this->confirm($context, $draft);
            }
            $this->show($draft);
        }
    }

    /** @param array<string, mixed> $payload */
    public function create(TelegramContextData $context, array $payload, ?int $receiptId = null): TelegramDraft
    {
        return $this->telegram->createDraft([
            'id' => Str::uuid()->toString(), 'user_id' => $context->user->id, 'chat_id' => $context->chatId,
            'kind' => $receiptId ? 'receipt' : 'transaction', 'receipt_id' => $receiptId,
            'payload' => $payload, 'expires_at' => now()->addMinutes(10),
        ]);
    }

    public function authorized(TelegramContextData $context, string $id, ?int $messageId = null): TelegramDraft
    {
        $draft = $this->telegram->lockDraft($id);
        if ($draft->user_id !== $context->user->id || $draft->chat_id !== $context->chatId || ($messageId !== null && $draft->message_id !== null && $messageId !== $draft->message_id)) {
            throw new TelegramRuleException('forbidden');
        }
        if ($draft->status === 'cancelled' || ($draft->status === 'pending' && $draft->expires_at->isPast())) {
            throw new TelegramRuleException('expired');
        }

        return $draft;
    }

    public function action(TelegramContextData $context, TelegramDraft $draft, string $action, ?string $value): void
    {
        $type = $draft->payload['type'] ?? 'expense';
        if (! in_array($action, ['save', 'split', 'cancel', 'delete', 'cat', 'wallet', 'target', 'date', 'cats', 'wallets', 'targets', 'dates'], true)
            || ($type === 'transfer' && in_array($action, ['cat', 'cats'], true))
            || ($type !== 'transfer' && in_array($action, ['target', 'targets'], true))
            || ($action === 'split' && $draft->kind !== 'receipt')) {
            throw new TelegramRuleException('invalid_correction');
        }
        if ($draft->status === 'saved') {
            if ($action === 'delete' && $draft->transaction_id !== null) {
                $this->correct($context, $draft, 'hapus');
            } else {
                $this->delivery->message($context->chatId, __('telegram.saved'));
            }

            return;
        }
        if ($action === 'save' || $action === 'split') {
            $this->confirm($context, $draft, $action === 'split');
        } elseif ($action === 'cancel') {
            if ($draft->receipt_id) {
                $this->receipts->reject($this->receipts->find($draft->receipt_id));
            }
            $this->telegram->updateDraft($draft, ['status' => 'cancelled']);
        } elseif (in_array($action, ['cat', 'wallet', 'target', 'date'], true)) {
            $payload = $draft->payload;
            if ($action === 'date') {
                $payload['date'] = $this->options->date((string) $value);
            } else {
                $field = ['cat' => 'category_id', 'wallet' => 'wallet_id', 'target' => 'to_wallet_id'][$action];
                if ($field === 'category_id' && $payload['type'] === 'transfer') {
                    throw new TelegramRuleException('invalid_correction');
                }
                $choices = $this->options->choices($field, (string) $payload['type']);
                if ($value === null || ! ctype_digit($value) || ! isset($choices[(int) $value])) {
                    throw new TelegramRuleException('invalid_correction');
                }
                $payload[$field] = (int) $value;
            }
            $this->telegram->updateDraft($draft, ['payload' => $payload]);
        }
        $this->show($draft, in_array($action, ['cats', 'wallets', 'targets', 'dates'], true) ? $action : '', min(1000, max(0, (int) $value)));
    }

    public function confirm(TelegramContextData $context, TelegramDraft $draft, bool $split = false): void
    {
        Gate::forUser($context->user)->authorize('create', Transaction::class);
        $payload = $draft->payload;
        if (! is_int($payload['amount'] ?? null) || ! is_int($payload['wallet_id'] ?? null) || (($payload['type'] ?? '') !== 'transfer' && ! is_int($payload['category_id'] ?? null))) {
            throw new TelegramRuleException('incomplete');
        }
        Validator::make($payload, ['note' => ['nullable', 'string', 'max:'.($draft->kind === 'receipt' ? 120 : 255)], 'tags' => ['sometimes', 'array', 'max:20'], 'tags.*' => ['string', 'max:50']])->validate();
        if ($draft->receipt_id) {
            $receipt = $this->receipts->find($draft->receipt_id);
            if ($receipt->status !== ReceiptStatus::Confirmed) {
                $receipt = $this->receipts->update($receipt, new ReceiptDraftData(
                    total: $payload['amount'], receiptDate: (string) $payload['date'], merchant: is_string($payload['note'] ?? null) ? $payload['note'] : $receipt->merchant,
                    categoryId: $payload['category_id'], walletId: $payload['wallet_id'],
                ));
                $this->receipts->confirm($receipt, $split ? ReceiptConfirmMode::Split : ReceiptConfirmMode::Total, $context->user);
            }
            $this->telegram->updateDraft($draft, ['status' => 'saved']);
        } else {
            $transaction = $this->transactions->create(TransactionData::from($payload), $context->user);
            $this->telegram->updateDraft($draft, ['status' => 'saved', 'transaction_id' => $transaction->id]);
        }
    }

    public function correct(TelegramContextData $context, TelegramDraft $draft, string $text): void
    {
        Gate::forUser($context->user)->authorize('create', Transaction::class);
        if ($draft->kind === 'receipt' && $draft->status === 'saved') {
            throw new TelegramRuleException('forbidden');
        }
        if (mb_strtolower(trim($text)) === 'hapus') {
            if ($draft->transaction_id) {
                $transaction = $this->transactions->find($draft->transaction_id);
                Gate::forUser($context->user)->authorize('delete', $transaction);
                $this->transactions->delete($transaction);
            } elseif ($draft->receipt_id) {
                $this->receipts->reject($this->receipts->find($draft->receipt_id));
            }
            $this->telegram->updateDraft($draft, ['status' => 'cancelled']);
        } else {
            $current = $draft->payload;
            if ($draft->transaction_id) {
                $transaction = $this->transactions->find($draft->transaction_id);
                Gate::forUser($context->user)->authorize('update', $transaction);
                $data = TransactionData::fromTransaction($transaction);
                $current = [...$data->toModelArray(), 'type' => $transaction->type->value, 'source' => $transaction->source->value, 'tags' => $data->tags];
            }
            $payload = $this->options->correct($current, $text);
            if ($draft->transaction_id) {
                $transaction = $this->transactions->find($draft->transaction_id);
                Gate::forUser($context->user)->authorize('update', $transaction);
                $this->transactions->update($transaction, TransactionData::from($payload));
            }
            $this->telegram->updateDraft($draft, ['payload' => $payload]);
        }
        $this->show($draft);
    }

    public function recent(TelegramContextData $context): void
    {
        $transactions = $this->transactions->paginate(perPage: 5);
        if ($transactions->isEmpty()) {
            $this->delivery->message($context->chatId, __('telegram.empty'));
        }
        foreach ($transactions->items() as $transaction) {
            $data = TransactionData::fromTransaction($transaction);
            $draft = $this->create($context, [...$data->toModelArray(), 'tags' => $data->tags]);
            $this->telegram->updateDraft($draft, ['status' => 'saved', 'transaction_id' => $transaction->id]);
            $this->show($draft);
        }
    }

    public function show(TelegramDraft $draft, string $action = '', int $page = 0): void
    {
        $payload = $draft->payload;
        $type = (string) ($payload['type'] ?? 'expense');
        $amount = is_int($payload['amount'] ?? null) ? MoneyFormatter::format($payload['amount']) : '?';
        $wallets = $this->options->choices('wallet_id', $type);
        $category = $type !== 'transfer' ? ($this->options->choices('category_id', $type)[$payload['category_id'] ?? 0] ?? '?') : 'Transfer';
        $text = ($draft->status === 'saved' ? __('telegram.saved')."\n" : '').TransactionType::from($type)->label().' · '.$amount."\n".$category.' · '.($wallets[$payload['wallet_id'] ?? 0] ?? '?').' · '.($payload['date'] ?? '?')."\n".($payload['note'] ?? '');
        if ($draft->status === 'cancelled') {
            $text = __('telegram.cancelled');
        }
        if ($draft->status === 'saved') {
            $text .= "\n".implode("\n", $this->options->warnings($payload));
        }
        $keyboard = $this->options->keyboard($draft, $action, $page);
        if ($draft->message_id !== null) {
            $this->delivery->queue($draft->chat_id, 'editMessageText', ['message_id' => $draft->message_id, 'text' => mb_substr($text, 0, 4000), 'reply_markup' => $keyboard], $draft);
        } else {
            $this->delivery->message($draft->chat_id, $text, ['reply_markup' => $keyboard], $draft);
        }
    }
}
