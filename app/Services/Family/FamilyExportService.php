<?php

declare(strict_types=1);

namespace App\Services\Family;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\User;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Repositories\Contracts\FamilyRepositoryInterface;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Full family data export as a ZIP archive (JSON + CSV + receipt files, BR-I08).
 */
class FamilyExportService
{
    public function __construct(
        private readonly FamilyRepositoryInterface $families,
        private readonly ActivityRepositoryInterface $activities,
        private readonly TenantContext $tenant,
    ) {}

    public function exportZip(Family $family, User $actor): string
    {
        if ($this->families->roleOf($family, $actor) !== FamilyRole::Owner) {
            abort(403, 'Hanya pemilik keluarga yang dapat mengunduh seluruh data.');
        }

        /** @var array<string, mixed> $snapshot */
        $snapshot = $this->tenant->run($family, fn (): array => $this->families->exportSnapshot($family));

        $tmpPath = tempnam(sys_get_temp_dir(), 'family-export-');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Gagal membuat arsip ZIP export.');
        }

        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $zip->addFromString('family.json', $json !== false ? $json : '{}');
        $zip->addFromString('transactions.csv', $this->buildTransactionsCsv($snapshot));

        $disk = Storage::disk((string) config('filesystems.uploads', 'local'));
        /** @var list<array<string, mixed>> $receipts */
        $receipts = $snapshot['receipts'] ?? [];

        foreach ($receipts as $receipt) {
            $filePath = $receipt['file_path'] ?? null;
            if (is_string($filePath) && $filePath !== '' && $disk->exists($filePath)) {
                $content = $disk->get($filePath);
                if ($content !== null) {
                    $receiptId = (int) ($receipt['id'] ?? 0);
                    $zip->addFromString('receipts/'.$receiptId.'-'.basename($filePath), $content);
                }
            }
        }

        $zip->close();

        $this->activities->record($family->id, $family, $actor, 'exported', 'Mengunduh export seluruh data keluarga');

        return $tmpPath;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function buildTransactionsCsv(array $snapshot): string
    {
        $wallets = $this->indexByName($snapshot['wallets'] ?? []);
        $categories = $this->indexByName($snapshot['categories'] ?? []);
        $members = $this->indexByName($snapshot['members'] ?? []);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        // UTF-8 BOM so Excel opens Indonesian characters cleanly.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Tanggal',
            'Jenis',
            'Kategori',
            'Dompet',
            'Dompet tujuan',
            'Nominal',
            'Catatan',
            'Merchant',
            'Tag',
            'Dicatat oleh',
            'Sumber',
        ]);

        /** @var list<array<string, mixed>> $transactions */
        $transactions = $snapshot['transactions'] ?? [];

        foreach ($transactions as $t) {
            /** @var list<string> $tags */
            $tags = $t['tags'] ?? [];

            fputcsv($handle, [
                (string) ($t['date'] ?? ''),
                (string) ($t['type'] ?? ''),
                $categories[(int) ($t['category_id'] ?? 0)] ?? '',
                $wallets[(int) ($t['wallet_id'] ?? 0)] ?? '',
                $wallets[(int) ($t['to_wallet_id'] ?? 0)] ?? '',
                (string) ($t['amount'] ?? 0),
                (string) ($t['note'] ?? ''),
                (string) ($t['merchant'] ?? ''),
                implode(', ', $tags),
                $members[(int) ($t['created_by'] ?? 0)] ?? 'Mantan anggota',
                (string) ($t['source'] ?? ''),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv !== false ? $csv : '';
    }

    /**
     * @return array<int, string>
     */
    private function indexByName(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $map = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'], $row['name'])) {
                $map[(int) $row['id']] = (string) $row['name'];
            }
        }

        return $map;
    }
}
