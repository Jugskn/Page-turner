<?php

namespace App\Console\Commands;

use App\Support\IsbnGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GenerateTestFixturesCommand extends Command
{
    protected $signature = 'fixtures:generate
                            {--books=10500 : Number of rows in the large books import file}
                            {--output=database/fixtures : Output directory}';

    protected $description = 'Generate Excel/CSV test fixtures for imports and other lab features';

  /** @var list<string> */
    protected array $categories = [
        'Fiction',
        'Science & Technology',
        'History & Politics',
        'Self-Help & Motivation',
        "Children's Literature",
        'Mystery & Thriller',
        'Biography',
        'Young Adult',
    ];

  /** @var list<string> */
    protected array $authors = [
        'Juan Dela Cruz', 'Maria Santos', 'Josefa Reyes', 'Andres Ramos',
        'Luzviminda Torres', 'Benigno Alvarez', 'Elena Mendoza', 'Ricardo Villanueva',
        'Ana Patricia Lim', 'Carlos Mendez', 'Sofia Herrera', 'Miguel Tan',
    ];

  /** @var list<string> */
    protected array $titlePrefixes = [
        'The', 'A', 'Chronicles of', 'Tales from', 'Journey to', 'Secret of', 'Legend of',
    ];

  /** @var list<string> */
    protected array $titleSubjects = [
        'Midnight Garden', 'Silent Harbor', 'Forgotten City', 'Crystal Lake', 'Iron Valley',
        'Golden Fields', 'Storm Peak', 'Hidden River', 'Ancient Road', 'Bright Horizon',
    ];

    public function handle(): int
    {
        $outputDir = base_path($this->option('output'));
        $bookCount = max(10000, (int) $this->option('books'));

        File::ensureDirectoryExists($outputDir);

        $this->info("Writing fixtures to {$outputDir}");

        $this->writeBooksXlsx("books-import-{$bookCount}.xlsx", $outputDir, $bookCount, 1);
        $this->writeBooksXlsx('books-import-100-sample.xlsx', $outputDir, 100, 1);
        $this->writeBooksXlsx('books-import-validation-errors.xlsx', $outputDir, 0, 1, true);
        $this->writeBooksCsv("books-import-{$bookCount}.csv", $outputDir, $bookCount, 50001);

        $this->writeUsersXlsx('users-import-200.xlsx', $outputDir, 200);
        $this->writeUsersXlsx('users-import-validation-errors.xlsx', $outputDir, 0, true);

        $this->writeReadme($outputDir, $bookCount);

        $this->newLine();
        $this->components->info('Test fixtures generated successfully.');

        return self::SUCCESS;
    }

    protected function writeBooksXlsx(string $filename, string $dir, int $count, int $isbnStart, bool $withErrors = false): void
    {
        $path = $dir.DIRECTORY_SEPARATOR.$filename;
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['isbn', 'title', 'author', 'price', 'stock', 'category', 'description'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;

        if ($withErrors) {
            $errorRows = [
                ['INVALID', '', 'Author', '10.00', '5', 'Fiction', 'Bad ISBN and empty title'],
                ['9780141439518', 'Valid Row', 'Jane Author', '299.00', '10', 'Fiction', 'Should import'],
                ['123', 'Short ISBN', 'Author', '50.00', '1', 'Fiction', 'ISBN too short'],
                ['9780141439518', 'Duplicate ISBN', 'Author Two', '100.00', '2', 'Fiction', 'Updates first book'],
                ['9780201379624', 'Missing Category', 'Author', '25.00', '3', '', 'Empty category'],
                ['9780201379625', 'Bad Price', 'Author', '-5.00', '1', 'Fiction', 'Negative price'],
                ['9780201379626', 'Bad Stock', 'Author', '19.99', '-1', 'Fiction', 'Negative stock'],
                ['9780201379627', 'Zero Price', 'Author', '0', '5', 'Fiction', 'Price below minimum'],
                ['9780201379628', 'No Author', '', '15.00', '1', 'Fiction', 'Missing author'],
                ['9780201379629', 'New Category', 'Author', '22.50', '8', 'Experimental Genre', 'Creates category'],
            ];

            foreach ($errorRows as $data) {
                $sheet->fromArray($data, null, "A{$row}");
                $row++;
            }

            $this->line("  <fg=gray>{$filename}</> (validation sample, ".($row - 2).' rows)');
        } else {
            for ($i = 0; $i < $count; $i++) {
                $sequence = $isbnStart + $i;
                $sheet->fromArray($this->bookRow($sequence), null, "A{$row}");

                if ($i > 0 && $i % 2000 === 0) {
                    $this->output->write('.');
                }

                $row++;
            }

            $this->line("  <fg=gray>{$filename}</> ({$count} rows)");
        }

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    protected function writeBooksCsv(string $filename, string $dir, int $count, int $isbnStart): void
    {
        $path = $dir.DIRECTORY_SEPARATOR.$filename;
        $handle = fopen($path, 'w');

        fputcsv($handle, ['isbn', 'title', 'author', 'price', 'stock', 'category', 'description']);

        for ($i = 0; $i < $count; $i++) {
            fputcsv($handle, $this->bookRow($isbnStart + $i));
        }

        fclose($handle);
        $this->line("  <fg=gray>{$filename}</> ({$count} rows, CSV)");
    }

    /**
     * @return list<string|int|float>
     */
    protected function bookRow(int $sequence): array
    {
        $prefix = $this->titlePrefixes[$sequence % count($this->titlePrefixes)];
        $subject = $this->titleSubjects[($sequence >> 3) % count($this->titleSubjects)];
        $price = round(150 + (($sequence % 50) * 17.5) + (($sequence % 100) / 100), 2);
        $stock = ($sequence % 100) + 1;

        return [
            IsbnGenerator::isbn13($sequence),
            "{$prefix} {$subject} #{$sequence}",
            $this->authors[$sequence % count($this->authors)],
            number_format($price, 2, '.', ''),
            $stock,
            $this->categories[$sequence % count($this->categories)],
            "Import fixture volume {$sequence} for PageTurner lab testing.",
        ];
    }

    protected function writeUsersXlsx(string $filename, string $dir, int $count, bool $withErrors = false): void
    {
        $path = $dir.DIRECTORY_SEPARATOR.$filename;
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['name', 'email', 'password', 'role'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;

        if ($withErrors) {
            $errorRows = [
                ['', 'bad@example.com', 'password123', 'customer'],
                ['Valid User', 'fixture-valid@pageturner.test', 'password123', 'customer'],
                ['Bad Role', 'fixture-role@pageturner.test', 'password123', 'manager'],
                ['Short Pass', 'fixture-short@pageturner.test', 'short', 'customer'],
                ['Not Email', 'not-an-email', 'password123', 'customer'],
                ['Admin OK', 'fixture-admin@pageturner.test', 'password123', 'admin'],
            ];

            foreach ($errorRows as $data) {
                $sheet->fromArray($data, null, "A{$row}");
                $row++;
            }

            $this->line("  <fg=gray>{$filename}</> (validation sample)");
        } else {
            for ($i = 1; $i <= $count; $i++) {
                $role = $i <= 5 ? 'admin' : 'customer';
                $sheet->fromArray([
                    "Fixture User {$i}",
                    "fixture-user-{$i}@pageturner.test",
                    'password123',
                    $role,
                ], null, "A{$row}");
                $row++;
            }

            $this->line("  <fg=gray>{$filename}</> ({$count} users, 5 admin + ".($count - 5).' customer)');
        }

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
    }

    protected function writeReadme(string $dir, int $bookCount): void
    {
        $readme = <<<MD
# PageTurner test fixtures

Generated by `php artisan fixtures:generate`. Regenerate anytime with:

```bash
php artisan fixtures:generate
php artisan fixtures:generate --books=15000
```

## Books import (admin → Import Books)

| File | Purpose |
|------|---------|
| `books-import-{$bookCount}.xlsx` | Large import (10,000+ rows) for performance / bulk testing |
| `books-import-{$bookCount}.csv` | Same data as CSV (faster to regenerate) |
| `books-import-100-sample.xlsx` | Quick smoke test (100 rows) |
| `books-import-validation-errors.xlsx` | Mixed valid/invalid rows (skipped rows, error handling) |

**Columns:** `isbn`, `title`, `author`, `price`, `stock`, `category`, `description`

ISBNs use sequence starting at 1 (large file) or 50001 (CSV) to reduce clashes with existing DB rows.

## Users import (admin → Import Users)

| File | Purpose |
|------|---------|
| `users-import-200.xlsx` | 200 users (`fixture-user-N@pageturner.test`, password `password123`) |
| `users-import-validation-errors.xlsx` | Invalid rows for validation testing |

**Columns:** `name`, `email`, `password`, `role` (`admin` or `customer`)

## Other testing (no fixture file needed)

- **Orders export / daily sales:** seed orders with `php artisan db:seed --class=LabDatasetSeeder`
- **Mass DB books:** `php artisan db:seed --class=MassBookSeeder` (config in `config/pageturner.php`)
- **Backup:** `php artisan backup:run`
- **API / catalog:** use seeded data or import books first

MD;

        File::put($dir.DIRECTORY_SEPARATOR.'README.md', $readme);
        $this->line('  <fg=gray>README.md</>');
    }
}
