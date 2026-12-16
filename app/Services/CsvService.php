<?php

declare(strict_types=1);

namespace App\Services;

use App\Utils\Utils;
use Generator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\LazyCollection;
use RuntimeException;
use SplFileObject;
use Throwable;

final class CsvService
{
    /**
     * Candidate delimiters, checked against the header line.
     * Tab MUST be in double quotes: '\t' would be a literal backslash + "t".
     */
    private const DELIMITERS = [',', ';', '|', "\t"];

    /** UTF-8 byte order mark that some editors put at the start of a file. */
    private const BOM = "\xEF\xBB\xBF";

    /**
     * Reads only the header row from a CSV file.
     *
     * @return list<string>
     */
    public function readHeaders(string $path): array
    {
        $this->checkFile($path);

        $file = new SplFileObject($path, 'r');

        $file->setCsvControl($this->detectDelimiter($path), '"', '');

        $headers = $file->fgetcsv();

        if (! is_array($headers)) {
            throw new RuntimeException(sprintf(
                'Could not read headers from %s',
                $path
            ));
        }

        return $this->cleanHeaders($headers, $path);
    }

    /**
     * Reads a CSV file row by row.
     *
     * @return Generator<int, array<string, string>> line number => [column name => value]
     */
    public function read(string $path): Generator
    {
        $this->checkFile($path);

        $file = new SplFileObject($path, 'r');
        $file->setFlags(
            SplFileObject::READ_CSV
                | SplFileObject::READ_AHEAD
                | SplFileObject::SKIP_EMPTY
                | SplFileObject::DROP_NEW_LINE
        );
        $file->setCsvControl($this->detectDelimiter($path), '"', '');

        $headers = null;

        foreach ($file as $index => $row) {
            // With READ_CSV a row is always an array; this guard is for PHPStan,
            // because SplFileObject::current() is typed as string|array|false.
            if (! is_array($row)) {
                continue;
            }

            // First row is the header: keep it and move on.
            if ($headers === null) {
                $headers = $this->cleanHeaders($row, $path);

                continue;
            }

            $lineNumber = $index + 1; // +1 for headers

            if (count($row) !== count($headers)) {
                throw new RuntimeException(sprintf(
                    '%s line %d: expected %d columns, got %d',
                    $path,
                    $lineNumber,
                    count($headers),
                    count($row),
                ));
            }

            $values = array_map(static fn (mixed $value): string => (string) $value, $row);

            yield $lineNumber => array_combine($headers, $values);
        }
    }

    /**
     * Picks the candidate delimiter that occurs most often in the header line.
     */
    public function detectDelimiter(string $path): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException(sprintf('File not found or not readable: %s', $path));
        }

        $file = new SplFileObject($path, 'r');
        $headerLine = (string) $file->fgets();

        $bestDelimiter = null;
        $bestCount = 0;

        foreach (self::DELIMITERS as $delimiter) {
            $count = substr_count($headerLine, $delimiter);

            if ($count > $bestCount) {
                $bestDelimiter = $delimiter;
                $bestCount = $count;
            }
        }

        if ($bestDelimiter === null) {
            throw new RuntimeException(sprintf('Could not detect delimiter in %s', $path));
        }

        return $bestDelimiter;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return list<string>
     */
    private function cleanHeaders(array $row, string $path): array
    {
        $headers = array_map(static fn (mixed $header): string => mb_strtolower(trim((string) $header)), $row);

        if (str_starts_with($headers[0], self::BOM)) {
            $headers[0] = substr($headers[0], strlen(self::BOM));
        }

        if (count(array_unique($headers)) !== count($headers)) {
            throw new RuntimeException(sprintf('%s: duplicate column names in header', $path));
        }

        return $headers;
    }

    private function checkFile(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException(sprintf('File not found or not readable: %s', $path));
        }
    }

    public function write(string $path, LazyCollection $rows): int
    {

        File::ensureDirectoryExists(dirname($path));

        try {
            $tempPath = $path.'.tmp';
            $out = new SplFileObject($tempPath, 'w');
            $headers = ['Datum', 'Member', 'Bijenstand', 'Volk Id', 'Gewicht(kg)', 'Bloemsoort', 'Kwaliteit', 'Opmerking'];
            $separator = ',';
            $enclosure = '"';
            $escape = '';
            $out->fputcsv($headers, $separator, $enclosure, $escape);

            $count = 0;
            foreach ($rows as $row) {
                $mapped = [
                    $row->date,
                    Utils::formatName($row->member),
                    $row->apiary,
                    $row->colony,
                    number_format($row->weight_in_grams / 1000, 3, '.', ''),
                    Utils::capitalize($row->nectar ?? ''),
                    Utils::capitalize($row->quality ?? ''),
                    Utils::capitalize($row->notes ?? ''),
                ];
                $out->fputcsv($mapped, $separator, $enclosure, $escape);
                $count++;
            }

            $out = null;

            if (! rename($tempPath, $path)) {
                throw new RuntimeException('Could not rename temporary export file.');
            }

            return $count;
        } catch (Throwable $e) {
            $out = null;

            if (file_exists($tempPath)) {
                unlink($tempPath);
            }

            throw $e;
        }
    }
}
