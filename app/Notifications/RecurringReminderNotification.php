<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminder for an upcoming or due recurring bill/transaction (BR-G03).
 */
class RecurringReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $familyId,
        public readonly string $familyName,
        public readonly int $ruleId,
        public readonly string $titleText,
        public readonly string $amountFormatted,
        public readonly string $dueDate,
        public readonly string $dueDateFormatted,
        public readonly bool $autoCreate,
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
        return "Pengingat tagihan: {$this->titleText}";
    }

    public function message(): string
    {
        $mode = $this->autoCreate
            ? 'akan dicatat otomatis'
            : 'menunggu konfirmasi "Sudah dibayar"';

        return "{$this->titleText} sebesar {$this->amountFormatted} jatuh tempo {$this->dueDateFormatted} ({$mode}).";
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
            ->action('Lihat transaksi berulang', url($this->path()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'recurring_reminder',
            'family_id' => $this->familyId,
            'recurring_rule_id' => $this->ruleId,
            'due_date' => $this->dueDate,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->path(),
        ];
    }
}
