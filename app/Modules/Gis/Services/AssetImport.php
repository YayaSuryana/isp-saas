<?php

namespace App\Modules\Gis\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SplFileObject;

/**
 * Bulk import of ODC or ODP coordinates from CSV (decision GIS-F).
 *
 * The header names the columns (any order, extra columns ignored); comma or
 * semicolon separated, and with semicolons a decimal comma is accepted, as
 * spreadsheet programs with Indonesian settings write it. Every row is
 * checked first; one bad row rejects the whole file. Rows are matched to
 * existing assets by code and updated, the rest are created, in one
 * transaction, each change in audit_logs.
 */
class AssetImport
{
    public const MAX_ROWS = 2000;

    public const MAX_PORTS = 1024;

    private const MAX_ERRORS = 20;

    public function __construct(
        private TenantContext $tenantContext,
        private AuditTrail $audit,
        private OdpSearch $search,
    ) {}

    /**
     * @throws AssetImportException
     */
    public function import(AssetKind $kind, string $path): AssetImportResult
    {
        $rows = $this->read($kind, $path);

        return DB::transaction(function () use ($kind, $rows): AssetImportResult {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ["gis:import:{$this->tenantContext->id()}"]);

            $existing = $this->existing($kind, array_column($rows, 'code'));
            $odcIds = $kind === AssetKind::Odp ? $this->odcIds(array_column($rows, 'odc_code')) : [];
            $usedPorts = $kind === AssetKind::Odp ? $this->usedPorts() : [];
            $errors = [];

            foreach ($rows as $row) {
                if ($kind === AssetKind::Odp && ! isset($odcIds[$row['odc_code']])) {
                    $errors[] = "Baris {$row['line']}: ODC {$row['odc_code']} tidak ditemukan. Impor ODC-nya dulu.";
                }

                $model = $existing[$row['code']] ?? null;
                $used = $model === null ? 0 : ($usedPorts[$model->id] ?? 0);

                if ($used > $row['total_ports']) {
                    $errors[] = "Baris {$row['line']}: {$row['code']} sudah dipakai {$used} pelanggan, total_ports tidak boleh kurang dari itu.";
                }
            }

            if ($errors !== []) {
                throw new AssetImportException(array_slice($errors, 0, self::MAX_ERRORS));
            }

            $created = $updated = 0;

            foreach ($rows as $row) {
                $attributes = [
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'total_ports' => $row['total_ports'],
                    ...($kind === AssetKind::Odp ? ['odc_id' => $odcIds[$row['odc_code']]] : []),
                ];
                $location = sprintf('SRID=4326;POINT(%.7F %.7F)', $row['longitude'], $row['latitude']);
                $model = $existing[$row['code']] ?? null;

                if ($model === null) {
                    $model = ($kind === AssetKind::Odc ? new Odc : new Odp)->fill([...$attributes, 'location' => $location]);
                    $model->save();
                    $this->audit->created($model);
                    $created++;

                    continue;
                }

                $moved = round((float) $model->getAttribute('lat'), 7) !== round($row['latitude'], 7)
                    || round((float) $model->getAttribute('lng'), 7) !== round($row['longitude'], 7);
                $model->offsetUnset('lat');
                $model->offsetUnset('lng');
                $model->syncOriginal();
                $model->fill([...$attributes, ...($moved ? ['location' => $location] : [])]);

                if ($model->isDirty()) {
                    $this->audit->saveChanges($model, []);
                    $updated++;
                }
            }

            return new AssetImportResult($kind, $created, $updated, count($rows) - $created - $updated);
        });
    }

    /**
     * Parses and checks every row.
     *
     * @return list<array{line: int, code: string, name: string, odc_code: string, total_ports: int, latitude: float, longitude: float}>
     *
     * @throws AssetImportException
     */
    private function read(AssetKind $kind, string $path): array
    {
        $file = new SplFileObject($path);
        $first = (string) $file->fgets();
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn (?string $name): string => strtolower(trim((string) $name)), str_getcsv($first, $delimiter, '"', ''));
        $missing = array_values(array_diff($kind->columns(), $header));

        if ($missing !== []) {
            throw new AssetImportException(['Kolom wajib tidak ada di baris judul: '.implode(', ', $missing).'. Kolom yang diharapkan: '.implode(',', $kind->columns()).'.']);
        }

        $index = array_flip($header);
        $rows = [];
        $errors = [];
        $codes = [];
        $line = 1;

        while (! $file->eof()) {
            $values = $file->fgetcsv($delimiter, '"', '');
            $line++;

            if (! is_array($values) || array_filter($values, fn ($value): bool => trim((string) $value) !== '') === []) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw new AssetImportException(['Berkas berisi lebih dari '.number_format(self::MAX_ROWS, 0, ',', '.').' baris. Pecah menjadi beberapa berkas.']);
            }

            $cell = fn (string $column): string => trim((string) ($values[$index[$column] ?? -1] ?? ''));
            $number = fn (string $column): string => $delimiter === ';' ? str_replace(',', '.', $cell($column)) : $cell($column);
            $row = [
                'line' => $line,
                'code' => $cell('code'),
                'name' => $cell('name'),
                'odc_code' => $kind === AssetKind::Odp ? $cell('odc_code') : '',
                'total_ports' => $cell('total_ports'),
                'latitude' => $number('latitude'),
                'longitude' => $number('longitude'),
            ];
            $problems = $this->problems($kind, $row);

            if ($row['code'] !== '' && isset($codes[$row['code']])) {
                $problems[] = "kode {$row['code']} sudah ada di baris {$codes[$row['code']]}";
            }

            $codes[$row['code']] ??= $line;

            if ($problems !== []) {
                $errors[] = "Baris {$line}: ".implode('; ', $problems).'.';

                continue;
            }

            $rows[] = [...$row, 'total_ports' => (int) $row['total_ports'], 'latitude' => (float) $row['latitude'], 'longitude' => (float) $row['longitude']];
        }

        if ($errors !== []) {
            throw new AssetImportException(array_slice($errors, 0, self::MAX_ERRORS));
        }

        if ($rows === []) {
            throw new AssetImportException(['Berkas tidak berisi baris data di bawah baris judul.']);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function problems(AssetKind $kind, array $row): array
    {
        $problems = [];
        $decimal = '/^-?\d{1,3}(\.\d+)?$/';

        if ($row['code'] === '' || mb_strlen($row['code']) > 50) {
            $problems[] = 'code wajib diisi, maksimal 50 karakter';
        }

        if ($row['name'] === '' || mb_strlen($row['name']) > 255) {
            $problems[] = 'name wajib diisi, maksimal 255 karakter';
        }

        if ($kind === AssetKind::Odp && $row['odc_code'] === '') {
            $problems[] = 'odc_code wajib diisi';
        }

        if (preg_match('/^\d+$/', $row['total_ports']) !== 1 || (int) $row['total_ports'] < 1 || (int) $row['total_ports'] > self::MAX_PORTS) {
            $problems[] = 'total_ports harus bilangan bulat 1–'.self::MAX_PORTS;
        }

        if (preg_match($decimal, $row['latitude']) !== 1 || abs((float) $row['latitude']) > 90) {
            $problems[] = 'latitude harus angka desimal -90 sampai 90, mis. -6.9147';
        }

        if (preg_match($decimal, $row['longitude']) !== 1 || abs((float) $row['longitude']) > 180) {
            $problems[] = 'longitude harus angka desimal -180 sampai 180, mis. 107.6098';
        }

        return $problems;
    }

    /**
     * Assets of the tenant with these codes, with their coordinates as lat
     * and lng.
     *
     * @param  list<string>  $codes
     * @return array<string, Model>
     */
    private function existing(AssetKind $kind, array $codes): array
    {
        $query = $kind === AssetKind::Odc ? Odc::query() : Odp::query();

        return $query->whereIn('code', $codes)
            ->select('*')
            ->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')
            ->get()
            ->keyBy('code')
            ->all();
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, int>
     */
    private function odcIds(array $codes): array
    {
        return Odc::query()->whereIn('code', array_values(array_unique($codes)))->pluck('id', 'code')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * @return array<int, int> ODP id => ports in use
     */
    private function usedPorts(): array
    {
        return $this->search->usedPorts()->pluck('ports', 'odp_id')->map(fn ($ports): int => (int) $ports)->all();
    }
}
