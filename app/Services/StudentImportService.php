<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentImportService
{
    public const HEADERS = ['nis', 'name', 'class_name'];

    /**
     * @return array{imported: int, failed: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath): array
    {
        $rows = $this->readRows($filePath);

        $classIds = Kelas::pluck('id', 'name');

        $imported = 0;
        $failed = [];

        DB::transaction(function () use ($rows, $classIds, &$imported, &$failed) {
            foreach ($rows as $row) {
                $line = $row['row'];
                $data = $row['data'];

                if (blank($data['nis']) || blank($data['name']) || blank($data['class_name'])) {
                    $failed[] = ['row' => $line, 'message' => 'Kolom nis, name, dan class_name wajib diisi.'];

                    continue;
                }

                if (! $classIds->has($data['class_name'])) {
                    $failed[] = ['row' => $line, 'message' => "Kelas '{$data['class_name']}' tidak ditemukan."];

                    continue;
                }

                try {
                    Student::updateOrCreate(
                        ['nis' => $data['nis']],
                        [
                            'name' => $data['name'],
                            'class_id' => $classIds[$data['class_name']],
                            'status' => Student::STATUS_AKTIF,
                        ],
                    );

                    $imported++;
                } catch (\Throwable $e) {
                    $failed[] = ['row' => $line, 'message' => 'Gagal menyimpan: '.$e->getMessage()];
                }
            }
        });

        return ['imported' => $imported, 'failed' => $failed];
    }

    public function writeTemplate(): Xlsx
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([self::HEADERS], null, 'A1');
        $sheet->fromArray([['2026090001', 'Nama Siswa Contoh', 'VII-A']], null, 'A2');

        return new Xlsx($spreadsheet);
    }

    /**
     * @return array<int, array{row: int, data: array<string, string|null>}>
     */
    private function readRows(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $sheet = $reader->load($filePath)->getActiveSheet();

        $rows = [];

        foreach ($sheet->toArray(null, false, false) as $index => $cells) {
            $values = array_map(fn ($cell) => is_scalar($cell) ? trim((string) $cell) : null, $cells);

            if ($index === 0) {
                continue;
            }

            if (array_filter($values, fn ($v) => $v !== null && $v !== '') === []) {
                continue;
            }

            $data = array_combine(
                self::HEADERS,
                array_pad(array_slice($values, 0, 3), 3, null),
            ) ?? [];

            $rows[] = ['row' => $index + 1, 'data' => $data];
        }

        return $rows;
    }
}
