<?php

namespace App\Exports;

use App\Repositories\BookRepository;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BooksExport implements FromQuery, WithChunkReading, WithHeadings, WithMapping
{
    protected BookRepository $bookRepository;

    public function __construct(
        protected ?int $categoryId = null,
        protected ?string $status = null,
        ?BookRepository $books = null,
    ) {
        $this->bookRepository = $books ?? app(BookRepository::class);
    }

    public function query(): Builder
    {
        return $this->bookRepository->exportQuery($this->categoryId, $this->status);
    }

    public function chunkSize(): int
    {
        return (int) config('pageturner.export.chunk_size', 2000);
    }

    public function headings(): array
    {
        return ['ISBN', 'Title', 'Author', 'Price', 'Stock', 'Category', 'Description', 'Status'];
    }

    public function map($book): array
    {
        $categoryName = $book->category_name ?? null;

        return [
            $book->isbn,
            $book->title,
            $book->author,
            $book->price,
            $book->stock,
            $categoryName,
            $book->description,
            $book->status,
        ];
    }
}
