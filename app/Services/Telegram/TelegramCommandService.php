<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\DTOs\Telegram\TelegramContextData;
use App\DTOs\Transaction\TransactionFilterData;
use App\Enums\ReportTab;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Repositories\Contracts\TelegramRepositoryInterface;
use App\Services\Budget\BudgetService;
use App\Services\Report\ExportService;
use App\Services\Report\PeriodService;
use App\Services\Transaction\TransactionService;
use App\Services\Wallet\WalletService;
use App\Support\Money\MoneyFormatter;
use Illuminate\Support\Facades\Gate;

class TelegramCommandService
{
    public function __construct(
        private readonly TelegramDeliveryService $delivery, private readonly WalletService $wallets,
        private readonly BudgetService $budgets, private readonly TransactionService $transactions,
        private readonly PeriodService $periods, private readonly ExportService $exports,
        private readonly TelegramRepositoryInterface $telegram,
    ) {}

    public function handle(TelegramContextData $context, string $command, string $argument): void
    {
        $text = '';
        switch ($command) {
            case 'saldo':
                if ($context->isGroup && ! data_get($context->family->settings, 'group_show_balance', false)) {
                    throw new TelegramRuleException('balance_hidden');
                }
                $wallets = $this->wallets->list();
                $balances = $this->wallets->balances($wallets);
                foreach ($wallets as $wallet) {
                    $text .= $wallet->name.': '.MoneyFormatter::format($balances[$wallet->id] ?? 0)."\n";
                }
                $text .= 'Total: '.MoneyFormatter::format(array_sum($balances));
                break;
            case 'hariini': case 'minggu': case 'bulan':
                $today = $this->periods->today();
                $from = match ($command) {
                    'hariini' => $today, 'minggu' => $today->startOfWeek(), default => $this->periods->current()->start
                };
                $totals = $this->transactions->totals(new TransactionFilterData(from: $from->toDateString(), to: $today->toDateString()));
                $text = $from->toDateString().' – '.$today->toDateString()."\nPemasukan: ".MoneyFormatter::format($totals['income'])."\nPengeluaran: ".MoneyFormatter::format($totals['expense'])."\nSelisih: ".MoneyFormatter::format($totals['income'] - $totals['expense']);
                break;
            case 'budget':
                foreach ($this->budgets->overview($this->periods->current()) as $budget) {
                    $filled = min(10, max(0, (int) floor(($budget->percentage ?? 0) / 10)));
                    $text .= $budget->categoryName.': '.$budget->spentFormatted.' / '.$budget->amountFormatted."\n".str_repeat('■', $filled).str_repeat('□', 10 - $filled).' · '.$budget->remainingFormatted.' · '.$budget->statusLabel."\n";
                }
                break;
            case 'terakhir':
                foreach ($this->transactions->paginate(perPage: 5)->items() as $transaction) {
                    $text .= $transaction->date->toDateString().' · '.MoneyFormatter::format($transaction->amount).' · '.($transaction->note ?? $transaction->type->label())."\n";
                }
                break;
            case 'undo':
                $transaction = $this->telegram->latestOwn($context->user->id);
                if (! $transaction || ! $transaction->created_at || $transaction->created_at->lt(now()->subDay())) {
                    throw new TelegramRuleException('no_undo');
                }
                Gate::forUser($context->user)->authorize('delete', $transaction);
                $this->transactions->delete($transaction);
                $text = __('telegram.deleted');
                break;
            case 'laporan':
                if ($argument !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $argument)) {
                    throw new TelegramRuleException('invalid_correction');
                }
                $period = $this->periods->fromKey($argument ?: null);
                $pdf = $this->exports->pdf(ReportTab::Cashflow, $period->start, $period->end);
                $this->delivery->queue($context->chatId, 'sendDocument', ['document_base64' => base64_encode((string) $pdf->getContent()), 'caption' => 'Laporan '.$period->key()], familyId: $context->family->id, userId: $context->user->id);

                return;
            default: $text = __('telegram.help');
        }
        $this->delivery->message($context->chatId, trim($text) ?: __('telegram.empty'), familyId: $context->family->id, userId: $context->user->id);
    }
}
