<?php

namespace App\Reports;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Writes a report to a temporary file. */
class ReportFile
{
    /** Excel, with real numbers and dates, so that they can be added up and sorted. @return string the path */
    public static function xlsx(Report $report): string
    {
        $options = new Options;
        $options->setColumnWidthForRange(22, 1, count($report->columns));
        $writer = new Writer($options);
        $writer->openToFile($path = tempnam(sys_get_temp_dir(), 'report'));
        $writer->getCurrentSheet()->setSheetView((new SheetView)->setFreezeRow(2)->setRightToLeft(app()->getLocale() === 'ar'));
        $types = $report->types();
        $plain = array_map(self::style(...), $types);
        $bold = array_map(fn (Column $type) => self::style($type)->setFontBold(), $types);
        $cells = fn (array $values, array $styles) => new Row(array_map(self::cell(...), $values, $types, $styles));

        $writer->addRow(new Row(array_map(fn (string $name) => new StringCell($name, null), $report->names()), (new Style)->setFontBold()->setBackgroundColor('F5D77F')));
        foreach ($report->rows as $values) {
            $writer->addRow($cells($values, $plain));
        }
        if ($report->totals) {
            $writer->addRow(new Row(array_map(fn (mixed $value, Column $type, Style $style) => is_string($value) ? new StringCell($value, (new Style)->setFontBold()) : self::cell($value, $type, $style), $report->totals, $types, $bold)));
        }
        $writer->close();

        return $path;
    }

    /** CSV for other programs. The mark at the beginning lets Excel read the Arabic correctly. @return string the path */
    public static function csv(Report $report): string
    {
        $file = fopen($path = tempnam(sys_get_temp_dir(), 'report'), 'wb');
        fwrite($file, "\u{FEFF}");
        $write = fn (array $values) => fputcsv($file, $values, escape: '', eol: "\r\n");
        $write($report->names());
        $types = $report->types();
        foreach ($report->rows as $values) {
            $write(array_map(self::written(...), $values, $types));
        }
        if ($report->totals) {
            $write(array_map(fn (mixed $value, Column $type) => is_string($value) ? $value : self::written($value, $type), $report->totals, $types));
        }
        fclose($file);

        return $path;
    }

    private static function style(Column $type): Style
    {
        return match ($type) {
            Column::Money => (new Style)->setFormat('#,##0.00'),
            Column::Percent => (new Style)->setFormat('0.0"%"'),
            Column::Date => (new Style)->setFormat('yyyy-mm-dd'),
            Column::Moment => (new Style)->setFormat('yyyy-mm-dd hh:mm'),
            default => new Style,
        };
    }

    private static function cell(mixed $value, Column $type, Style $style): Cell
    {
        return match (true) {
            $value === null || $value === '' => new EmptyCell(null, null),
            $type === Column::Text => new StringCell((string) $value, null),
            $value instanceof DateTimeInterface => new DateTimeCell(self::local($value, $type), $style),
            default => new NumericCell($value, $style),
        };
    }

    private static function written(mixed $value, Column $type): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof DateTimeInterface => self::local($value, $type)->format($type === Column::Date ? 'Y-m-d' : 'Y-m-d H:i'),
            // Something typed by a visitor must not become a formula when the file is opened in Excel.
            $type === Column::Text => preg_match('/^[=+\-@\t\r]/', $value) ? "'$value" : (string) $value,
            default => (string) $value,
        };
    }

    /** Moments are shown in Egypt time. Days have no time, so they stay as they are. */
    private static function local(DateTimeInterface $value, Column $type): DateTimeInterface
    {
        return $type === Column::Moment ? Carbon::instance($value)->timezone(config('app.display_timezone')) : $value;
    }
}
