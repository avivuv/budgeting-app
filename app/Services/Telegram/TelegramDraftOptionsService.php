<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Enums\CategoryType;
use App\Exceptions\Telegram\TelegramRuleException;
use App\Models\TelegramDraft;
use App\Services\Category\CategoryService;
use App\Services\Report\PeriodService;
use App\Services\Wallet\WalletService;
use App\Support\Money\AmountParser;
use Carbon\CarbonImmutable;

class TelegramDraftOptionsService
{
    public function __construct(private readonly CategoryService $categories, private readonly WalletService $wallets, private readonly PeriodService $periods) {}

    /** @return array<int, string> */
    public function choices(string $field, string $type): array
    {
        if ($field === 'wallet_id' || $field === 'to_wallet_id') {
            return $this->wallets->list()->pluck('name', 'id')->all();
        }
        $names = [];
        foreach ($this->categories->tree(CategoryType::from($type)) as $parent) {
            foreach ([$parent, ...$parent->children] as $category) {
                $names[$category->id] = $category->name;
            }
        }

        return $names;
    }

    public function date(string $value): string
    {
        $today = $this->periods->today();
        $value = mb_strtolower(trim($value));
        $date = match ($value) {
            'kemarin' => $today->subDay(), 'hari ini', 'hariini', 'today' => $today,
            default => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) && CarbonImmutable::hasFormat($value, 'Y-m-d') ? CarbonImmutable::createFromFormat('!Y-m-d', $value) : null,
        };
        if (! $date || $date->greaterThan($today) || $date->lessThan($today->subYears(5))) {
            throw new TelegramRuleException('invalid_correction');
        }

        return $date->toDateString();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public function warnings(array $payload): array
    {
        return $this->wallets->negativeBalanceWarnings([
            is_int($payload['wallet_id'] ?? null) ? $payload['wallet_id'] : null,
            is_int($payload['to_wallet_id'] ?? null) ? $payload['to_wallet_id'] : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function correct(array $payload, string $text): array
    {
        $text = trim($text);
        $amount = AmountParser::parse(preg_replace('/^ubah\s+/iu', '', $text) ?? $text);
        if ($amount !== null && $amount > 0) {
            $payload['amount'] = $amount;

            return $payload;
        }
        if (preg_match('/^(kategori\s+|!)(.+)$/iu', $text, $m)) {
            $field = 'category_id';
            $term = $m[2];
        } elseif (preg_match('/^(dompet\s+|@)(.+)$/iu', $text, $m)) {
            $field = 'wallet_id';
            $term = $m[2];
        } elseif (preg_match('/^tanggal\s+(.+)$/iu', $text, $m)) {
            $payload['date'] = $this->date($m[1]);

            return $payload;
        } elseif (preg_match('/^catatan\s+(.+)$/isu', $text, $m) && mb_strlen($m[1]) <= 255) {
            $payload['note'] = $m[1];

            return $payload;
        } else {
            throw new TelegramRuleException('invalid_correction');
        }
        if ($field === 'category_id' && $payload['type'] === 'transfer') {
            throw new TelegramRuleException('invalid_correction');
        }
        $choices = $this->choices($field, (string) $payload['type']);
        $term = mb_strtolower(trim($term));
        foreach ($choices as $id => $name) {
            if (str_contains(mb_strtolower($name), $term)) {
                $payload[$field] = $id;

                return $payload;
            }
        }
        throw new TelegramRuleException('invalid_correction');
    }

    /** @return array<string, mixed> */
    public function keyboard(TelegramDraft $draft, string $action = '', int $page = 0): array
    {
        $id = $draft->id;
        $rows = [];
        $field = match ($action) {
            'cats' => 'category_id', 'wallets' => 'wallet_id', 'targets' => 'to_wallet_id', default => null
        };
        if ($field) {
            $options = $this->choices($field, (string) ($draft->payload['type'] ?? 'expense'));
            $short = ['category_id' => 'cat', 'wallet_id' => 'wallet', 'to_wallet_id' => 'target'][$field];
            $page = max(0, $page);
            foreach (array_slice($options, $page * 8, 8, true) as $value => $label) {
                $rows[] = [['text' => mb_substr($label, 0, 50), 'callback_data' => "{$short}:{$id}:{$value}"]];
            }
            $nav = [];
            if ($page > 0) {
                $nav[] = ['text' => 'Sebelumnya', 'callback_data' => "{$action}:{$id}:".($page - 1)];
            }
            if (count($options) > ($page + 1) * 8) {
                $nav[] = ['text' => 'Berikutnya', 'callback_data' => "{$action}:{$id}:".($page + 1)];
            }
            if ($nav) {
                $rows[] = $nav;
            }
        } elseif ($action === 'dates') {
            foreach (['Hari ini' => 'hariini', 'Kemarin' => 'kemarin'] as $label => $value) {
                $rows[] = [['text' => $label, 'callback_data' => "date:{$id}:{$value}"]];
            }
        }
        if ($draft->status === 'saved' && $draft->transaction_id !== null) {
            $rows[] = [['text' => 'Hapus transaksi', 'callback_data' => "delete:{$id}"]];
        }
        if ($draft->status === 'pending') {
            $rows[] = [['text' => 'Simpan', 'callback_data' => "save:{$id}"], ['text' => 'Batal', 'callback_data' => "cancel:{$id}"]];
            if (($draft->payload['type'] ?? '') !== 'transfer') {
                $rows[] = [['text' => 'Kategori', 'callback_data' => "cats:{$id}"]];
            }
            $rows[] = [['text' => 'Dompet', 'callback_data' => "wallets:{$id}"], ['text' => 'Tanggal', 'callback_data' => "dates:{$id}"]];
            if (($draft->payload['type'] ?? '') === 'transfer') {
                $rows[] = [['text' => 'Dompet tujuan', 'callback_data' => "targets:{$id}"]];
            }
            if ($draft->kind === 'receipt') {
                $rows[] = [['text' => 'Pecah per item', 'callback_data' => "split:{$id}"]];
            }
        }

        return ['inline_keyboard' => $rows];
    }
}
