<?php
namespace App\Console\Commands;

use App\Models\ResearchDataset;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportDataset extends Command
{
    protected $signature = 'dataset:import
        {file=dataset.csv}
        {--text=text}
        {--processed=processed_text}
        {--label=label}
        {--delimiter=,}
        {--replace}';

    protected $description =
        'Import dataset penelitian dari CSV ke MySQL';

    public function handle(): int
    {
        $path = storage_path(
            'app/private/datasets/' .
            basename($this->argument('file'))
        );

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        $delimiter = $this->option('delimiter');

        if (strlen($delimiter) !== 1) {
            $this->error('Delimiter harus satu karakter.');
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error('File CSV tidak dapat dibuka.');
            return self::FAILURE;
        }

        try {

            $headers = fgetcsv(
                $handle, 0, $delimiter, '"', ''
            );

            if (! $headers) {
                throw new RuntimeException('CSV kosong.');
            }

            $headers = array_map(function ($header) {
                return trim(
                    preg_replace('/^\xEF\xBB\xBF/', '', $header)
                );
            }, $headers);

            $textIndex = array_search(
                $this->option('text'), $headers, true
            );

            $processedIndex = array_search(
                $this->option('processed'), $headers, true
            );

            $labelIndex = array_search(
                $this->option('label'), $headers, true
            );

            if ($textIndex === false || $labelIndex === false) {
                throw new RuntimeException(
                    'Kolom teks atau label tidak ditemukan. ' .
                    'Header tersedia: ' . implode(', ', $headers)
                );
            }

            if ($processedIndex === false) {
                $this->warn(
                    'Kolom preprocessing tidak ditemukan. ' .
                    'Nilai akan disimpan sebagai NULL.'
                );
            }

            if (ResearchDataset::exists()) {

                if (! $this->option('replace')) {
                    $this->error(
                        'Dataset sudah tersedia. ' .
                        'Gunakan --replace untuk menggantinya.'
                    );

                    return self::FAILURE;
                }

                if (! $this->confirm(
                    'Ganti seluruh dataset penelitian di MySQL?'
                )) {
                    return self::SUCCESS;
                }
            }

            $imported  = 0;
            $rowNumber = 1;

            DB::transaction(function () use (
                $handle,
                $delimiter,
                $headers,
                $textIndex,
                $processedIndex,
                $labelIndex,
                &$imported,
                &$rowNumber
            ) {

                if ($this->option('replace')) {
                    ResearchDataset::query()->delete();
                }

                $batch = [];

                $now = now();

                while (($row = fgetcsv(
                    $handle, 0, $delimiter, '"', ''
                )) !== false) {

                    $rowNumber++;

                    if ($row === [null]) {
                        continue;
                    }

                    if (count($row) !== count($headers)) {
                        throw new RuntimeException(
                            "Jumlah kolom tidak sesuai pada record {$rowNumber}."
                        );
                    }

                    $text = trim($row[$textIndex] ?? '');

                    $label = strtolower(
                        trim($row[$labelIndex] ?? '')
                    );

                    $label = match ($label) {
                        'positive', 'positif' => 'positif',
                        'negative', 'negatif' => 'negatif',
                        default => null,
                    };

                    if ($text === '' || $label === null) {
                        throw new RuntimeException(
                            "Teks atau label tidak valid pada record {$rowNumber}."
                        );
                    }

                    $processed = $processedIndex !== false
                        ? trim($row[$processedIndex] ?? '')
                        : null;

                    $batch[] = [
                        'text'           => $text,
                        'processed_text' => $processed,
                        'label'          => $label,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];

                    $imported++;

                    if (count($batch) >= 500) {
                        ResearchDataset::insert($batch);
                        $batch = [];
                    }
                }

                if (! empty($batch)) {
                    ResearchDataset::insert($batch);
                }

                if ($imported === 0) {
                    throw new RuntimeException(
                        'Tidak ada data yang dapat diimport.'
                    );
                }
            });

            $this->info("Berhasil import {$imported} data.");

            $this->table(
                ['Sentimen', 'Jumlah'],
                [
                    [
                        'Positif',
                        ResearchDataset::where(
                            'label', 'positif'
                        )->count(),
                    ],
                    [
                        'Negatif',
                        ResearchDataset::where(
                            'label', 'negatif'
                        )->count(),
                    ],
                    [
                        'Total',
                        ResearchDataset::count(),
                    ],
                ]
            );

            return self::SUCCESS;

        } catch (Throwable $e) {

            $this->error($e->getMessage());

            return self::FAILURE;

        } finally {

            fclose($handle);

        }
    }
}
