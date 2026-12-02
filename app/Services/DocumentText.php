<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use XMLReader;
use ZipArchive;

final class DocumentText
{
    public function extract(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        if (strtolower($file->getClientOriginalExtension()) === 'pdf') {
            $text = (new \Smalot\PdfParser\Parser())->parseFile($path)->getText();
        } elseif (in_array(strtolower($file->getClientOriginalExtension()), ['txt', 'csv'], true)) {
            $text = file_get_contents($path, false, null, 0, 200000);
        } else {
            $text = $this->office($path);
        }
        if (!is_string($text) || !mb_check_encoding($text, 'UTF-8')) {
            throw new RuntimeException('Texto inválido.');
        }
        return mb_substr(trim(preg_replace('/[^\P{C}\r\n\t]/u', '', $text)), 0, 80000);
    }

    private function office(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Formato inválido.');
        }
        try {
            if ($zip->locateName('word/document.xml') !== false) {
                return implode(' ', $this->xmlValues($zip, 'word/document.xml', ['t']));
            }

            $shared = $zip->locateName('xl/sharedStrings.xml') !== false
                ? $this->xmlValues($zip, 'xl/sharedStrings.xml', ['si']) : [];
            $text = [];
            for ($index = 1; $index <= 12; $index++) {
                $name = 'xl/worksheets/sheet'.$index.'.xml';
                if ($zip->locateName($name) === false) {
                    continue;
                }
                $text[] = implode(' · ', $this->xmlValues($zip, $name, ['c'], $shared));
            }
            return implode("\n", $text);
        } finally {
            $zip->close();
        }
    }

    private function xmlValues(ZipArchive $zip, string $entry, array $elements, array $shared = []): array
    {
        $stat = $zip->statName($entry);
        if (!$stat || $stat['size'] > 1500000) {
            throw new RuntimeException('Documento excede o limite de leitura.');
        }
        $xml = $zip->getFromName($entry, 1500001);
        if (!is_string($xml) || stripos($xml, '<!DOCTYPE') !== false) {
            throw new RuntimeException('Documento inválido.');
        }
        $reader = new XMLReader();
        if (!$reader->XML($xml, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('Documento inválido.');
        }
        $values = [];
        try {
            while (count($values) < 5000 && $reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && in_array($reader->localName, $elements, true)) {
                    $type = $reader->getAttribute('t');
                    $value = trim($reader->readString());
                    $values[] = $type === 's' && ctype_digit($value) ? ($shared[(int) $value] ?? '') : $value;
                }
            }
        } finally {
            $reader->close();
        }
        return $values;
    }
}
