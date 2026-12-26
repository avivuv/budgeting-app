<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when a recurring rule is automatically paused because its wallet or
 * category was archived (BR-G04).
 */
class RecurringPausedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $familyId,
        public readonly string $familyName,
        public readonly int $ruleId,
        public readonly string $titleText,
        public readonly string $reasonText,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', ...(config('telegram.token') ? [TelegramChannel::class] : [])];
    }

    public function title(): string
    {
        return "Aturan berulang \"{$this->titleText}\" dijeda";
    }

    public function message(): string
    {
        return $this->reasonText.' Perbarui dompet atau kategori untuk mengaktifkan kembali.';
    }

    private function path(): string
    {
        return '/recurring';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->title()} · {$this->familyName}")
            ->greeting('Halo!')
            ->line($this->message())
            ->action('Buka transaksi berulang', url($this->path()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'recurring_paused',
            'family_id' => $this->familyId,
            'recurring_rule_id' => $this->ruleId,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->path(),
        ];
    }
}
