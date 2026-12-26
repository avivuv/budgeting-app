<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Exceptions\Telegram\TelegramRuleException;
use App\Repositories\Contracts\TelegramRepositoryInterface;

class TelegramBotService
{
    public function __construct(
        private readonly TelegramLinkService $links, private readonly TelegramContextService $contexts,
        private readonly TelegramDraftService $drafts, private readonly TelegramCommandService $commands,
        private readonly TelegramReceiptService $receipts, private readonly TelegramDeliveryService $delivery,
        private readonly TelegramRepositoryInterface $telegram,
    ) {}

    /** @param array<string, mixed> $update */
    public function handle(array $update): void
    {
        if (is_array($update['my_chat_member'] ?? null)) {
            $event = $update['my_chat_member'];
            if (in_array(data_get($event, 'new_chat_member.status'), ['left', 'kicked'], true) && is_int(data_get($event, 'chat.id'))) {
                $this->telegram->deactivateChat($event['chat']['id']);
            }

            return;
        }
        if (is_array($update['callback_query'] ?? null)) {
            $this->callback($update['callback_query']);

            return;
        }
        $message = $update['message'] ?? null;
        if (! is_array($message) || ! is_int(data_get($message, 'from.id')) || ! is_int(data_get($message, 'chat.id')) || data_get($message, 'from.is_bot') || isset($message['sender_chat'])) {
            return;
        }
        $chatId = $message['chat']['id'];
        $senderId = $message['from']['id'];
        $group = in_array(data_get($message, 'chat.type'), ['group', 'supergroup'], true);
        if (! $group && data_get($message, 'chat.type') !== 'private') {
            return;
        }
        $raw = $message['text'] ?? $message['caption'] ?? '';
        if (! is_string($raw)) {
            return;
        }
        $text = $this->addressed($raw, $group, $message);
        if ($text === null) {
            return;
        }
        preg_match('/^\/([a-z_]+)(?:\s+(.*))?$/isu', $text, $parts);
        $command = mb_strtolower($parts[1] ?? '');
        $argument = trim($parts[2] ?? '');
        if ($command === 'start' && ! $group) {
            if ($argument !== '') {
                $this->links->redeem($argument, $senderId, $chatId, false, '');
            }
            $this->delivery->message($chatId, $argument !== '' ? __('telegram.linked') : __('telegram.link_first').' '.url('/settings/telegram'));

            return;
        }
        if ($command === 'hubungkan' && $group) {
            $this->links->redeem($argument, $senderId, $chatId, true, (string) data_get($message, 'chat.title', ''));
            $this->delivery->message($chatId, __('telegram.group_linked'));

            return;
        }
        if ($command === 'keluarga' && ! $group) {
            $user = $this->contexts->user($senderId);
            if ($user->telegram_chat_id !== $chatId) {
                throw new TelegramRuleException('forbidden');
            }
            $this->delivery->message($chatId, __('telegram.choose_family'), ['reply_markup' => $this->contexts->familyKeyboard($user)]);

            return;
        }
        $replyId = data_get($message, 'reply_to_message.message_id');
        $reply = is_int($replyId) && $command === '' ? $this->telegram->resolveReply($chatId, $replyId) : null;
        $context = $this->contexts->resolve($senderId, $chatId, $group, $reply?->family_id);
        $this->contexts->run($context, function () use ($context, $message, $reply, $text, $command, $argument): void {
            if ($reply) {
                $this->drafts->correct($context, $this->drafts->authorized($context, $reply->id), $text);

                return;
            }
            $file = $message['document'] ?? null;
            if (is_array($message['photo'] ?? null)) {
                $photos = $message['photo'];
                $file = end($photos);
            }
            if (is_array($file)) {
                $this->contexts->canWrite($context);
                $this->receipts->receive($context, $file, (int) ($message['message_id'] ?? 0));
            } elseif ($command === 'c' || $command === '') {
                $this->contexts->canWrite($context);
                $this->drafts->text($context, $command === 'c' ? $argument : $text);
            } elseif ($command === 'terakhir') {
                $this->drafts->recent($context);
            } else {
                $this->commands->handle($context, $command, $argument);
            }
        });
    }

    /** @param array<string, mixed> $message */
    private function addressed(string $text, bool $group, array $message): ?string
    {
        $username = (string) config('telegram.username');
        if (preg_match('/^\/[a-z_]+@([a-z0-9_]+)/iu', $text, $match)) {
            if (strcasecmp($match[1], $username) !== 0) {
                return null;
            }
            $text = preg_replace('/^(\/[a-z_]+)@[a-z0-9_]+/iu', '$1', $text) ?? $text;
        }
        if (! $group || str_starts_with($text, '/')) {
            return trim($text);
        }
        $pattern = '/(?<![\w@])@'.preg_quote($username, '/').'(?!\w)/iu';
        if ($username !== '' && preg_match($pattern, $text)) {
            return trim(preg_replace($pattern, '', $text) ?? $text);
        }
        $replyBot = data_get($message, 'reply_to_message.from');
        if (is_array($replyBot) && ($replyBot['is_bot'] ?? false) && strcasecmp((string) ($replyBot['username'] ?? ''), $username) === 0) {
            return trim($text);
        }

        return null;
    }

    /** @param array<string, mixed> $callback */
    private function callback(array $callback): void
    {
        $chatId = data_get($callback, 'message.chat.id');
        $senderId = data_get($callback, 'from.id');
        if (! is_int($chatId) || ! is_int($senderId) || ! is_string($callback['data'] ?? null) || ! is_string($callback['id'] ?? null)) {
            return;
        }
        [$action, $id, $value] = array_pad(explode(':', $callback['data'], 3), 3, null);
        $group = in_array(data_get($callback, 'message.chat.type'), ['group', 'supergroup'], true);
        if ($action === 'family') {
            $user = $this->contexts->user($senderId);
            if ($group || $user->telegram_chat_id !== $chatId || ! ctype_digit((string) $id)) {
                throw new TelegramRuleException('forbidden');
            }
            $this->contexts->changeFamily($user, (int) $id);
            $this->delivery->message($chatId, __('telegram.family_changed'));
        } else {
            $draft = $id ? $this->telegram->resolveDraft($id) : null;
            if (! $draft) {
                throw new TelegramRuleException('expired');
            }
            $context = $this->contexts->resolve($senderId, $chatId, $group, $draft->family_id);
            $this->contexts->run($context, function () use ($context, $draft, $callback, $action, $value): void {
                $this->contexts->canWrite($context);
                $messageId = data_get($callback, 'message.message_id');
                $locked = $this->drafts->authorized($context, $draft->id, is_int($messageId) ? $messageId : null);
                $this->drafts->action($context, $locked, $action, $value);
            });
        }
        $this->delivery->queue($chatId, 'answerCallbackQuery', ['callback_query_id' => $callback['id']]);
    }

    /** @param array<string, mixed> $update */
    public function error(array $update, string $message): void
    {
        if (is_string(data_get($update, 'callback_query.id')) && is_int(data_get($update, 'callback_query.message.chat.id'))) {
            $this->delivery->queue($update['callback_query']['message']['chat']['id'], 'answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => mb_substr($message, 0, 190), 'show_alert' => true]);
        } elseif (is_int(data_get($update, 'message.chat.id'))) {
            $this->delivery->message($update['message']['chat']['id'], $message);
        }
    }
}
