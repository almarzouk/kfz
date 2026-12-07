<?php

namespace App\Domain\Crm\Imports;

use RuntimeException;

final class CsvImportReader
{
    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    public function read(string $absolutePath): array
    {
        $handle = fopen($absolutePath, 'r');

        if ($handle === false) {
            throw new RuntimeException('Import file could not be opened.');
        }

        $headers = fgetcsv($handle);

        if ($headers === false || $headers === [null]) {
            fclose($handle);

            throw new RuntimeException('Import file is empty or missing a header row.');
        }

        $headers = array_map(
            fn (mixed $header): string => trim((string) $header),
            $headers,
        );

        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null]) {
                continue;
            }

            $values = [];

            foreach ($headers as $index => $header) {
                $values[$header] = isset($line[$index]) ? trim((string) $line[$index]) : null;
            }

            if ($this->rowIsBlank($values)) {
                continue;
            }

            $rows[] = $values;
        }

        fclose($handle);

        return [
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /** @param array<string, string|null> $values */
    private function rowIsBlank(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }
}
