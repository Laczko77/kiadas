<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TransactionCsvService
{
    /**
     * @var list<string>
     */
    public const EXPECTED_HEADERS = ['date', 'type', 'category', 'amount', 'description'];

    public function __construct(
        private readonly TransactionQueryService $queryService,
    ) {}

    /**
     * Stream filtered transactions for the authenticated user as UTF-8 CSV.
     *
     * @param  array{date_from: ?string, date_to: ?string, category_id: ?int, type: ?string}  $filters
     */
    public function streamExport(User $user, array $filters): StreamedResponse
    {
        $filename = 'tranzakciok-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($user, $filters): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, self::EXPECTED_HEADERS, ',', '"', '');

            $query = $this->queryService->filteredExportQuery($user, $filters);

            foreach ($query->cursor() as $transaction) {
                fputcsv($handle, [
                    (string) $transaction->date,
                    (string) $transaction->type,
                    $this->escapeFormula((string) ($transaction->category_name ?? '')),
                    Money::minorToDecimal((int) $transaction->amount_minor),
                    $this->escapeFormula((string) ($transaction->description ?? '')),
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Parse, validate row-by-row, and atomically import transactions from a CSV upload.
     *
     * @throws ValidationException
     */
    public function importFromFile(User $user, UploadedFile $file): int
    {
        $path = $file->getRealPath();
        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => 'A feltöltött fájl nem olvasható.',
            ]);
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'A feltöltött fájl megnyitása sikertelen.',
            ]);
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw ValidationException::withMessages([
                    'file' => 'A feltöltött CSV fájl üres.',
                ]);
            }

            $cleanFirstLine = $this->stripUtf8Bom($firstLine);
            $delimiter = $this->detectDelimiter($cleanFirstLine);
            $rawHeaders = str_getcsv($cleanFirstLine, $delimiter, '"', '');

            $headers = array_map(
                static fn (?string $col): string => strtolower(trim((string) $col)),
                $rawHeaders,
            );

            if ($headers !== self::EXPECTED_HEADERS) {
                throw ValidationException::withMessages([
                    'file' => 'Érvénytelen CSV fejléc. Elvárt oszlopok: '.implode(',', self::EXPECTED_HEADERS).'.',
                ]);
            }

            $availableCategories = Category::availableFor($user)
                ->get(['id', 'name', 'type']);

            $categoriesByName = [];
            $categoriesByNameAndType = [];

            foreach ($availableCategories as $category) {
                $nameKey = mb_strtolower($category->name);
                $categoriesByName[$nameKey][] = $category;
                $categoriesByNameAndType["{$nameKey}|{$category->type->value}"] = $category;
            }

            $rowsToInsert = [];
            $rowErrors = [];
            $lineNumber = 1;
            $now = now();

            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $lineNumber++;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $parsed = $this->parseCsvRow(
                    $row,
                    $lineNumber,
                    $user->id,
                    $categoriesByName,
                    $categoriesByNameAndType,
                    $now,
                );

                if ($parsed['error'] !== null) {
                    $rowErrors[] = $parsed['error'];

                    continue;
                }

                $rowsToInsert[] = $parsed['row'];
            }
        } finally {
            fclose($handle);
        }

        if ($rowErrors !== []) {
            $visibleErrors = array_slice($rowErrors, 0, 20);
            if (count($rowErrors) > 20) {
                $remaining = count($rowErrors) - 20;
                $visibleErrors[] = "És további {$remaining} hibás sor található a fájlban.";
            }

            throw ValidationException::withMessages([
                'file' => 'A CSV importálása sikertelen: '.count($rowErrors).' hibás sor található.',
                'rows' => $visibleErrors,
            ]);
        }

        if ($rowsToInsert === []) {
            throw ValidationException::withMessages([
                'file' => 'A feltöltött CSV fájl nem tartalmaz importálható tranzakciót.',
            ]);
        }

        DB::transaction(function () use ($rowsToInsert): void {
            foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                Transaction::query()->insert($chunk);
            }
        });

        return count($rowsToInsert);
    }

    /**
     * @param  array<int, ?string>  $row
     * @param  array<string, list<Category>>  $categoriesByName
     * @param  array<string, Category>  $categoriesByNameAndType
     * @return array{row: ?array<string, mixed>, error: ?string}
     */
    private function parseCsvRow(
        array $row,
        int $lineNumber,
        int $userId,
        array $categoriesByName,
        array $categoriesByNameAndType,
        Carbon $now,
    ): array {
        if (count($row) < 4 || count($row) > 5) {
            return [
                'row' => null,
                'error' => "{$lineNumber}. sor: Érvénytelen oszlopszám (elvárt: 4 vagy 5 oszlop).",
            ];
        }

        $rawDate = trim((string) ($row[0] ?? ''));
        $rawType = strtolower(trim((string) ($row[1] ?? '')));
        $rawCategory = trim((string) ($row[2] ?? ''));
        $rawAmount = trim((string) ($row[3] ?? ''));
        $rawDescription = trim((string) ($row[4] ?? ''));

        $issues = [];

        if (! $this->isValidDate($rawDate)) {
            $issues[] = 'érvénytelen dátum (elvárt: ÉÉÉÉ-HH-NN)';
        }

        if (! in_array($rawType, TransactionType::values(), true)) {
            $issues[] = 'érvénytelen típus (income vagy expense lehet)';
        }

        $category = $this->resolveCategory(
            $rawCategory,
            $rawType,
            $categoriesByName,
            $categoriesByNameAndType,
            $issues,
        );

        $amountMinor = $this->parsePositiveAmount($rawAmount, $issues);

        if (mb_strlen($rawDescription) > 255) {
            $issues[] = 'a megjegyzés legfeljebb 255 karakter lehet';
        }

        if ($issues !== []) {
            return [
                'row' => null,
                'error' => "{$lineNumber}. sor: ".implode('; ', $issues).'.',
            ];
        }

        return [
            'row' => [
                'user_id' => $userId,
                'category_id' => $category->id,
                'type' => $rawType,
                'amount_minor' => $amountMinor,
                'date' => $rawDate,
                'description' => $rawDescription !== '' ? $rawDescription : null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            'error' => null,
        ];
    }

    /**
     * @param  array<string, list<Category>>  $categoriesByName
     * @param  array<string, Category>  $categoriesByNameAndType
     * @param  list<string>  $issues
     */
    private function resolveCategory(
        string $rawCategory,
        string $rawType,
        array $categoriesByName,
        array $categoriesByNameAndType,
        array &$issues,
    ): ?Category {
        if ($rawCategory === '') {
            $issues[] = 'hiányzó kategória';

            return null;
        }

        $nameKey = mb_strtolower($rawCategory);
        $validType = in_array($rawType, TransactionType::values(), true);

        if ($validType) {
            $match = $categoriesByNameAndType["{$nameKey}|{$rawType}"] ?? null;
            if ($match !== null) {
                return $match;
            }

            $issues[] = isset($categoriesByName[$nameKey])
                ? "a(z) '{$rawCategory}' kategória típusa nem egyezik a sor típusával"
                : "ismeretlen kategória: '{$rawCategory}'";

            return null;
        }

        if (! isset($categoriesByName[$nameKey])) {
            $issues[] = "ismeretlen kategória: '{$rawCategory}'";
        }

        return null;
    }

    /**
     * @param  list<string>  $issues
     */
    private function parsePositiveAmount(string $rawAmount, array &$issues): ?int
    {
        if ($rawAmount === '') {
            $issues[] = 'hiányzó összeg';

            return null;
        }

        try {
            $parsedMinor = Money::parseMajorToMinor($rawAmount);
        } catch (InvalidArgumentException) {
            $issues[] = "érvénytelen összeg: '{$rawAmount}'";

            return null;
        }

        if ($parsedMinor <= 0) {
            $issues[] = 'az összegnek 0-nál nagyobbnak kell lennie';

            return null;
        }

        return $parsedMinor;
    }

    private function escapeFormula(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'{$value}";
        }

        return $value;
    }

    private function stripUtf8Bom(string $line): string
    {
        return str_starts_with($line, "\xEF\xBB\xBF")
            ? substr($line, 3)
            : $line;
    }

    private function detectDelimiter(string $headerLine): string
    {
        if (! str_contains($headerLine, ',') && str_contains($headerLine, ';')) {
            return ';';
        }

        return ',';
    }

    /**
     * @param  array<int, ?string>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function isValidDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $value);

            return $parsed !== false && $parsed->format('Y-m-d') === $value;
        } catch (Throwable) {
            return false;
        }
    }
}
