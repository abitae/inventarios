<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use XMLReader;
use XMLWriter;
use ZipArchive;

class XlsxWorkbook
{
    private const MAX_ENTRY_BYTES = 20 * 1024 * 1024;

    private const MAX_COLUMNS = 100;

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function write(string $path, array $headers, array $rows): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw ValidationException::withMessages([
                'file' => 'No se pudo generar el archivo Excel.',
            ]);
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($headers, $rows));
        $zip->close();
    }

    /**
     * @return list<list<string>>
     */
    public function read(string $path): array
    {
        return array_values($this->readNumbered($path));
    }

    /**
     * Read the non-empty rows keyed by their row number in the sheet.
     *
     * @return array<int, list<string>>
     */
    public function readNumbered(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel no se pudo abrir.',
            ]);
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetXml = $this->readFirstSheetXml($zip);
        } finally {
            $zip->close();
        }

        return $this->parseSheet($sheetXml, $sharedStrings);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function sheetXml(array $headers, array $rows): string
    {
        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('worksheet');
        $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $writer->startElement('sheetData');

        $this->writeSheetRow($writer, 1, $headers);

        foreach ($rows as $index => $row) {
            $this->writeSheetRow($writer, $index + 2, $row);
        }

        $writer->endElement();
        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * @param  list<string|int|float|null>  $values
     */
    private function writeSheetRow(XMLWriter $writer, int $rowNumber, array $values): void
    {
        $writer->startElement('row');
        $writer->writeAttribute('r', (string) $rowNumber);

        foreach ($values as $columnIndex => $value) {
            $cell = $this->columnLetter($columnIndex).$rowNumber;
            $writer->startElement('c');
            $writer->writeAttribute('r', $cell);
            $writer->writeAttribute('t', 'inlineStr');
            $writer->startElement('is');
            $writer->startElement('t');
            $writer->writeAttribute('xml:space', 'preserve');
            $writer->text($value === null ? '' : (string) $value);
            $writer->endElement();
            $writer->endElement();
            $writer->endElement();
        }

        $writer->endElement();
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $this->entry($zip, 'xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $reader = $this->xmlReader($xml);
        $strings = [];
        $current = '';
        $insideItem = false;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $insideItem = true;
                $current = '';
            }

            if ($insideItem && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $current .= $reader->readString();
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                $strings[] = $current;
                $insideItem = false;
            }
        }

        $reader->close();

        return $strings;
    }

    /**
     * Read an entry with a cap on its decompressed size.
     */
    private function entry(ZipArchive $zip, string $name): string|false
    {
        $stat = $zip->statName($name);

        if ($stat === false) {
            return false;
        }

        $contents = $stat['size'] > self::MAX_ENTRY_BYTES
            ? false
            : $zip->getFromName($name, self::MAX_ENTRY_BYTES + 1);

        if ($contents === false || strlen($contents) > self::MAX_ENTRY_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'El contenido del archivo Excel es demasiado grande o no se pudo leer.',
            ]);
        }

        return $contents;
    }

    private function readFirstSheetXml(ZipArchive $zip): string
    {
        $sheetPath = $this->firstSheetPath($zip);
        $xml = $this->entry($zip, $sheetPath);

        if ($xml === false) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel no contiene una hoja de cálculo.',
            ]);
        }

        return $xml;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $this->entry($zip, 'xl/workbook.xml');
        $rels = $this->entry($zip, 'xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
                return 'xl/worksheets/sheet1.xml';
            }

            throw ValidationException::withMessages([
                'file' => 'El archivo Excel no es válido.',
            ]);
        }

        $relationshipId = $this->firstSheetRelationshipId($workbook);
        $target = $this->relationshipTarget($rels, $relationshipId);

        if ($target === null) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel no contiene una hoja de cálculo.',
            ]);
        }

        $target = ltrim(str_replace('\\', '/', $target), '/');

        if (str_starts_with($target, 'xl/')) {
            return $target;
        }

        return 'xl/'.$target;
    }

    private function firstSheetRelationshipId(string $workbookXml): string
    {
        $reader = $this->xmlReader($workbookXml);

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'sheet') {
                continue;
            }

            $relationshipId = $reader->getAttribute('r:id')
                ?? $reader->getAttributeNs('id', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

            $reader->close();

            if ($relationshipId === null || $relationshipId === '') {
                break;
            }

            return $relationshipId;
        }

        $reader->close();

        throw ValidationException::withMessages([
            'file' => 'El archivo Excel no contiene una hoja de cálculo.',
        ]);
    }

    private function relationshipTarget(string $relsXml, string $relationshipId): ?string
    {
        $reader = $this->xmlReader($relsXml);

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'Relationship') {
                continue;
            }

            if ($reader->getAttribute('Id') === $relationshipId) {
                $target = $reader->getAttribute('Target');
                $reader->close();

                return $target;
            }
        }

        $reader->close();

        return null;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return array<int, list<string>>
     */
    private function parseSheet(string $sheetXml, array $sharedStrings): array
    {
        $reader = $this->xmlReader($sheetXml);
        $rows = [];
        $rowNumber = 0;
        $currentRow = [];
        $currentColumn = 0;
        $cellType = null;
        $cellValue = '';
        $insideInline = false;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                $rowNumber = max($rowNumber + 1, (int) $reader->getAttribute('r'));
                $currentRow = [];
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                $reference = $reader->getAttribute('r') ?? '';
                $currentColumn = $this->columnIndexFromReference($reference, count($currentRow));
                $cellType = $reader->getAttribute('t');
                $cellValue = '';
                $insideInline = false;
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'v') {
                $cellValue = $reader->readString();
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'is') {
                $insideInline = true;
            }

            if ($insideInline && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $cellValue .= $reader->readString();
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'is') {
                $insideInline = false;
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'c' && $currentColumn < self::MAX_COLUMNS) {
                $currentRow[$currentColumn] = $this->normalizeCellValue($cellType, $cellValue, $sharedStrings);
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                if ($currentRow === []) {
                    continue;
                }

                ksort($currentRow);
                $max = max(array_keys($currentRow));
                $normalized = [];

                for ($index = 0; $index <= $max; $index++) {
                    $normalized[] = $currentRow[$index] ?? '';
                }

                if ($this->rowHasValues($normalized)) {
                    $rows[$rowNumber] = $normalized;
                }
            }
        }

        $reader->close();

        return $rows;
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private function normalizeCellValue(?string $cellType, string $cellValue, array $sharedStrings): string
    {
        if ($cellType === 's') {
            return $sharedStrings[(int) $cellValue] ?? '';
        }

        if ($cellType === 'b') {
            return $cellValue === '1' ? '1' : '0';
        }

        return trim($cellValue);
    }

    /**
     * @param  list<string>  $row
     */
    private function rowHasValues(array $row): bool
    {
        foreach ($row as $value) {
            if (trim($value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function columnIndexFromReference(string $reference, int $fallback): int
    {
        if (preg_match('/^([A-Z]+)/', strtoupper($reference), $matches) !== 1) {
            return $fallback;
        }

        $index = 0;

        foreach (str_split($matches[1]) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function xmlReader(string $xml): XMLReader
    {
        $reader = new XMLReader;
        if ($reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) !== true) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel no es válido.',
            ]);
        }

        return $reader;
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML;
    }

    private function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets>
<sheet name="Activos" sheetId="1" r:id="rId1"/>
</sheets>
</workbook>
XML;
    }

    private function workbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>
XML;
    }
}
