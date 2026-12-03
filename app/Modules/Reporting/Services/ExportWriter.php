<?php

namespace App\Modules\Reporting\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\WriterInterface;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;

/**
 * Writes rows to a file as they come (decision EXP-C). CSV (UTF-8 with
 * BOM, so Excel reads accents) and XLSX stream through OpenSpout with flat
 * memory; money columns become numbers in XLSX. PDF is built by dompdf
 * from a table and is only offered up to ExportService::PDF_MAX_ROWS rows.
 */
class ExportWriter
{
    private ?WriterInterface $spout = null;

    /** @var list<list<string|null>> */
    private array $pdfRows = [];

    private int $rows = 0;

    /**
     * @param  list<array{label: string, type: string}>  $columns
     */
    public function __construct(
        private ExportFormat $format,
        private string $path,
        private array $columns,
        private string $title,
        private string $subtitle,
    ) {
        if ($format === ExportFormat::Pdf) {
            return;
        }

        $this->spout = $format === ExportFormat::Csv ? new CsvWriter(new CsvOptions) : new XlsxWriter;
        $this->spout->openToFile($path);
        $this->spout->addRow(Row::fromValues(array_column($columns, 'label'), (new Style)->setFontBold()));
    }

    /**
     * @param  list<string|null>  $values
     */
    public function add(array $values): void
    {
        $this->rows++;

        if ($this->spout === null) {
            $this->pdfRows[] = $values;

            return;
        }

        if ($this->format === ExportFormat::Xlsx) {
            foreach ($this->columns as $index => $column) {
                if ($column['type'] === 'money' && $values[$index] !== null) {
                    $values[$index] = (float) $values[$index];
                }
            }
        }

        $this->spout->addRow(Row::fromValues($values));
    }

    /**
     * Finishes the file; returns the number of data rows.
     */
    public function close(): int
    {
        if ($this->spout !== null) {
            $this->spout->close();

            return $this->rows;
        }

        $this->writePdf(view('reporting::exports.table-pdf', [
            'title' => $this->title, 'subtitle' => $this->subtitle, 'columns' => $this->columns, 'rows' => $this->pdfRows,
        ])->render(), count($this->columns) > 8 ? 'landscape' : 'portrait');

        return $this->rows;
    }

    public function writePdf(string $html, string $orientation = 'portrait'): void
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        if (file_put_contents($this->path, $dompdf->output()) === false) {
            throw new RuntimeException('Berkas PDF tidak dapat ditulis.');
        }
    }
}
