<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Weekly or monthly financial summary digest (database + email).
 */
class ScheduledSummaryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<array{name: string, amount_formatted: string}>  $topCategories
     */
    public function __construct(
        public readonly string $kind,
        public readonly int $familyId,
        public readonly string $familyName,
        public readonly string $periodLabel,
        public readonly string $from,
        public readonly string $to,
        public readonly string $incomeFormatted,
        public readonly string $expenseFormatted,
        public readonly string $netFormatted,
        public readonly array $topCategories = [],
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
        return $this->kind === 'weekly_summary'
            ? "Ringkasan mingguan · {$this->periodLabel}"
            : "Ringkasan bulanan · {$this->periodLabel}";
    }

    public function message(): string
    {
        return "Pemasukan {$this->incomeFormatted}, pengeluaran {$this->expenseFormatted}, selisih {$this->netFormatted}.";
    }

    private function path(): string
    {
        return '/reports?from='.$this->from.'&to='.$this->to;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("{$this->title()} · {$this->familyName}")
            ->greeting('Halo!')
            ->line($this->message());

        if ($this->topCategories !== []) {
            $lines = array_map(
                fn (array $cat): string => "• {$cat['name']}: {$cat['amount_formatted']}",
                $this->topCategories,
            );
            $mail->line('Pengeluaran terbesar: '.implode(', ', $lines));
        }

        return $mail->action('Lihat laporan lengkap', url($this->path()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'family_id' => $this->familyId,
            'from' => $this->from,
            'to' => $this->to,
            'period_label' => $this->periodLabel,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->path(),
        ];
    }
}
