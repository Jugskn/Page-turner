<?php

namespace App\Imports;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BooksImport implements ToCollection, WithHeadingRow, WithChunkReading, SkipsOnFailure
{
    use SkipsFailures;

    public int $successCount = 0;

    public function collection(Collection $rows): void
    {
        $categories = Category::pluck('id', 'name');

        foreach ($rows as $row) {
            $data = $this->normalizeRow($row);

            $validator = Validator::make($data, $this->rules());

            if ($validator->fails()) {
                continue;
            }

            $validated = $validator->validated();
            $categoryId = $categories[$validated['category']] ?? Category::firstOrCreate(['name' => $validated['category']])->id;

            Book::updateOrCreate(
                ['isbn' => $validated['isbn']],
                [
                    'title' => $validated['title'],
                    'author' => $validated['author'],
                    'price' => $validated['price'],
                    'stock' => $validated['stock'],
                    'description' => $validated['description'] ?? null,
                    'category_id' => $categoryId,
                    'status' => ($validated['stock'] ?? 0) > 0 ? 'available' : 'sold',
                ]
            );

            $this->successCount++;
        }
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    protected function normalizeRow(Collection|array $row): array
    {
        $row = $row instanceof Collection ? $row->toArray() : $row;

        return [
            'isbn' => trim((string) ($row['isbn'] ?? '')),
            'title' => trim((string) ($row['title'] ?? '')),
            'author' => trim((string) ($row['author'] ?? '')),
            'price' => $row['price'] ?? null,
            'stock' => $row['stock'] ?? 0,
            'category' => trim((string) ($row['category'] ?? '')),
            'description' => $row['description'] ?? null,
        ];
    }

    protected function rules(): array
    {
        return [
            'isbn' => ['required', 'regex:/^(?:\d{9}[\dXx]|\d{13})$/'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock' => ['required', 'integer', 'min:0'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }
}
