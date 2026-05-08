<?php

namespace App\Services;

use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Options as CsvWriterOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TableExportService
{
    public static function downloadExcel($records, array $columns, string $filename): StreamedResponse
    {
        if (method_exists($records, 'items')) {
            $records = $records->items();
        }
        $records = collect($records);
        
        $headers = array_map(fn ($column) => $column->getLabel(), $columns);
        $columnNames = array_map(fn ($column) => $column->getName(), $columns);

        return response()->streamDownload(function () use ($records, $columnNames, $headers) {
            $writer = new XlsxWriter(new XlsxWriterOptions());
            $writer->openToBrowser('export.xlsx');

            // Header row with bold style
            $headerStyle = new Style();
            $headerStyle->setFontBold(true);
            $writer->addRow(Row::fromValues($headers, $headerStyle));

            // Data rows
            foreach ($records as $record) {
                if (! is_object($record)) {
                    continue;
                }
                
                $rowData = [];
                foreach ($columnNames as $columnName) {
                    $value = $record->{$columnName} ?? '';
                    if (is_array($value)) {
                        $value = implode(', ', $value);
                    }
                    $rowData[] = $value;
                }
                $writer->addRow(Row::fromValues($rowData));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public static function downloadCsv($records, array $columns, string $filename): StreamedResponse
    {
        if (method_exists($records, 'items')) {
            $records = $records->items();
        }
        $records = collect($records);
        
        $headers = array_map(fn ($column) => $column->getLabel(), $columns);
        $columnNames = array_map(fn ($column) => $column->getName(), $columns);

        return response()->streamDownload(function () use ($records, $columnNames, $headers) {
            $options = new CsvWriterOptions();
            $options->DELIMITER = ',';
            $options->SHOULD_ADD_BOM = true; // For UTF-8 support in Excel

            $writer = new CsvWriter($options);
            $writer->openToBrowser('export.csv');

            // Header row
            $writer->addRow(Row::fromValues($headers));

            // Data rows
            foreach ($records as $record) {
                if (! is_object($record)) {
                    continue;
                }
                
                $rowData = [];
                foreach ($columnNames as $columnName) {
                    $value = $record->{$columnName} ?? '';
                    if (is_array($value)) {
                        $value = implode(', ', $value);
                    }
                    $rowData[] = $value;
                }
                $writer->addRow(Row::fromValues($rowData));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
