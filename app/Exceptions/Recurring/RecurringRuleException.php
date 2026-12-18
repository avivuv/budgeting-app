<?php

declare(strict_types=1);

namespace App\Exceptions\Recurring;

use App\Exceptions\BusinessRuleException;

class RecurringRuleException extends BusinessRuleException
{
    public static function archivedWallet(): self
    {
        return new self('BR-G04', 'Dompet yang diarsipkan tidak bisa dipakai untuk aturan berulang.', 'wallet_id');
    }

    public static function archivedCategory(): self
    {
        return new self('BR-G04', 'Kategori yang diarsipkan tidak bisa dipakai untuk aturan berulang.', 'category_id');
    }

    public static function cannotResumeArchived(): self
    {
        return new self('BR-G04', 'Tidak bisa mengaktifkan aturan karena dompet atau kategori sudah diarsipkan.', 'general');
    }

    public static function pausedRuleCannotBePaid(): self
    {
        return new self('BR-G04', 'Aturan berulang sedang dijeda.', 'general');
    }

    public static function invalidType(): self
    {
        return new self('BR-B03', 'Aturan berulang hanya mendukung pemasukan atau pengeluaran.', 'type');
    }

    public static function categoryTypeMismatch(): self
    {
        return new self('BR-B02', 'Jenis kategori tidak cocok dengan jenis transaksi.', 'category_id');
    }

    public static function alreadyProcessed(): self
    {
        return new self('BR-G02', 'Transaksi untuk tanggal jatuh tempo ini sudah dicatat.', 'general');
    }
}
