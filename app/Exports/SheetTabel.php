<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Satu lembar Excel generik: judul, kepala kolom, baris, format rupiah/persen, dan baris yang ditebalkan. */
class SheetTabel implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  list<string>  $kepala
     * @param  list<list<string|int|float|null>>  $baris
     * @param  list<string>  $kolomRupiah  huruf kolom berformat rupiah, mis. ['C','D']
     * @param  list<string>  $kolomPersen
     * @param  list<int>  $barisTebal  indeks (0-based) baris data yang ditebalkan (subtotal/total)
     */
    public function __construct(
        private readonly string $judul,
        private readonly array $kepala,
        private readonly array $baris,
        private readonly array $kolomRupiah = [],
        private readonly array $kolomPersen = [],
        private readonly array $barisTebal = [],
    ) {
    }

    public function array(): array
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return $this->kepala;
    }

    public function title(): string
    {
        return mb_substr($this->judul, 0, 31);
    }

    /** @return array<int, array<string, mixed>> */
    public function styles(Worksheet $sheet): array
    {
        $gaya = [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '101418']],
            ],
        ];

        foreach ($this->barisTebal as $indeks) {
            $gaya[$indeks + 2] = [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF3C9']],
            ];
        }

        return $gaya;
    }

    /** @return array<string, string> */
    public function columnFormats(): array
    {
        return array_merge(
            array_fill_keys($this->kolomRupiah, '"Rp" #,##0'),
            array_fill_keys($this->kolomPersen, '0.0"%"'),
        );
    }
}
