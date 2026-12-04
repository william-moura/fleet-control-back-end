<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseExport implements FromCollection, WithHeadings, WithEvents, ShouldAutoSize
{
    protected Collection $data;
    protected array $headings;
    protected ?string $titleContador;
    protected $contador;
    protected ?string $titleContador2;
    protected $contador2;

    public function __construct(
        Collection $data,
        array $headings,
        ?string $titleContador = null,
        $contador = null,
        ?string $titleContador2 = null,
        $contador2 = null
    ) {
        $this->data = $data;
        $this->headings = $headings;
        $this->titleContador = $titleContador;
        $this->contador = $contador;
        $this->titleContador2 = $titleContador2;
        $this->contador2 = $contador2;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Calcula dinamicamente a última coluna (ex: 'D', 'F', etc.)
                $totalColumns = count($this->headings);
                $lastColumn = Coordinate::stringFromColumnIndex($totalColumns);

                // Linha 1 é o cabeçalho -> Estiliza o cabeçalho em verde igual ao PDF
                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '04750E'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                // Próxima linha disponível após cabeçalho (1) + total de registros
                $currentRow = $this->data->count() + 2;

                // Adiciona a 1ª linha de destaque, se existir
                if ($this->contador !== null) {
                    $this->addHighlightRow(
                        $sheet,
                        $currentRow,
                        $lastColumn,
                        "{$this->titleContador}: {$this->contador}",
                        'E6F4EA', // Verde suave
                        true,
                        $this->contador2 === null
                    );
                    $currentRow++;
                }

                // Adiciona a 2ª linha de destaque, se existir
                if ($this->contador2 !== null) {
                    $this->addHighlightRow(
                        $sheet,
                        $currentRow,
                        $lastColumn,
                        "{$this->titleContador2}: {$this->contador2}",
                        'D7EEDD', // Verde levemente mais intenso na linha final
                        $this->contador === null,
                        true
                    );
                }
            },
        ];
    }

    private function addHighlightRow(
        $sheet,
        int $row,
        string $lastColumn,
        string $text,
        string $bgColor,
        bool $isFirst,
        bool $isLast
    ): void {
        $range = "A{$row}:{$lastColumn}{$row}";

        // Mescla todas as colunas da linha (equivalente ao colspan no HTML)
        $sheet->mergeCells($range);
        $sheet->setCellValue("A{$row}", $text);
        $sheet->getRowDimension($row)->setRowHeight(24);

        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '04750E'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $bgColor],
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => $isFirst ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                    'color' => ['rgb' => $isFirst ? '04750E' : 'B7DFC1'],
                ],
                'bottom' => [
                    'borderStyle' => $isLast ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                    'color' => ['rgb' => $isLast ? '04750E' : 'B7DFC1'],
                ],
            ],
        ]);
    }
}