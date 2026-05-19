<?php

namespace App\Repositories;

use App\Models\Book;
use App\Services\BookCacheService;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BookRepository
{
    public function __construct(
        protected BookCacheService $cache,
    ) {}

    protected function catalogColumns(): array
    {
        return [
            'id',
            'isbn',
            'title',
            'author',
            'price',
            'stock',
            'category_id',
            'status',
            'is_active',
            'published_at',
            'is_bestseller',
            'format',
        ];
    }

    protected function baseCatalogQuery(): Builder
    {
        return Book::query()
            ->select($this->catalogColumns())
            ->with(['category:id,name,slug'])
            ->where('is_active', true)
            ->where('status', 'available');
    }

    public function catalogCursor(?int $categoryId = null, int $perPage = 8): CursorPaginator
    {
        $cacheKey = 'books.catalog.cursor.'.md5(json_encode([
            $categoryId,
            $perPage,
            request()->input('cursor'),
        ]));

        return $this->cache->rememberCatalog($cacheKey, function () use ($categoryId, $perPage) {
            return $this->baseCatalogQuery()
                ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId))
                ->orderByDesc('published_at')
                ->orderBy('id')
                ->cursorPaginate($perPage);
        });
    }

    public function catalogPaginated(?int $categoryId = null, int $perPage = 8): LengthAwarePaginator
    {
        return $this->baseCatalogQuery()
            ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findByIsbn(string $isbn): ?Book
    {
        return $this->cache->rememberIsbn($isbn, function () use ($isbn) {
            return Book::query()
                ->select($this->catalogColumns())
                ->with(['category:id,name,slug'])
                ->where('isbn', $isbn)
                ->first();
        });
    }

    public function byCategory(int $categoryId, int $perPage = 12): CursorPaginator
    {
        $cacheKey = 'books.category.'.$categoryId.'.'.$perPage.'.'.request()->input('cursor');

        return $this->cache->rememberCatalog($cacheKey, function () use ($categoryId, $perPage) {
            return $this->baseCatalogQuery()
                ->where('category_id', $categoryId)
                ->orderByDesc('is_bestseller')
                ->orderByDesc('published_at')
                ->cursorPaginate($perPage);
        });
    }

    public function search(string $term, int $perPage = 12): LengthAwarePaginator|Collection
    {
        if (config('scout.driver') === 'collection' || config('scout.driver') === 'null') {
            return $this->baseCatalogQuery()
                ->where(function (Builder $q) use ($term) {
                    $q->where('title', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%');
                })
                ->paginate($perPage);
        }

        return Book::search($term)
            ->where('is_active', true)
            ->paginate($perPage);
    }

    public function exportQuery(?int $categoryId = null, ?string $status = null): Builder
    {
        return Book::query()
            ->select([
                'books.id',
                'books.isbn',
                'books.title',
                'books.author',
                'books.price',
                'books.stock',
                'books.description',
                'books.status',
                'books.category_id',
                'categories.name as category_name',
            ])
            ->leftJoin('categories', 'categories.id', '=', 'books.category_id')
            ->when($categoryId, fn (Builder $q) => $q->where('books.category_id', $categoryId))
            ->when($status, fn (Builder $q) => $q->where('books.status', $status))
            ->orderBy('books.id');
    }
}
