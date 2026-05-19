<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\Cache;

class BookCacheService
{
    public const TAG_CATEGORIES = 'books:categories';

    public const TAG_CATALOG = 'books:catalog';

    public function catalogTtl(): int
    {
        return (int) config('pageturner.cache.catalog_ttl', 300);
    }

    public function isbnTtl(): int
    {
        return (int) config('pageturner.cache.isbn_ttl', 600);
    }

    protected function store()
    {
        return Cache::store(config('pageturner.cache.store', config('cache.default')));
    }

    public function rememberCatalog(string $key, Closure $callback): CursorPaginator
    {
        if ($this->supportsTagging()) {
            return Cache::tags([self::TAG_CATALOG])->remember($key, $this->catalogTtl(), $callback);
        }

        return $callback();
    }

    protected function supportsTagging(): bool
    {
        return config('pageturner.cache.store') === 'redis'
            && in_array(config('cache.stores.redis.driver'), ['redis'], true);
    }

    public function rememberIsbn(string $isbn, Closure $callback)
    {
        $key = 'books.isbn.'.hash('xxh128', $isbn);

        return $this->store()->remember($key, $this->isbnTtl(), $callback);
    }

    public function forgetIsbn(?string $isbn): void
    {
        if ($isbn === null) {
            return;
        }

        $this->store()->forget('books.isbn.'.hash('xxh128', $isbn));
    }

    public function flushCategory(int $categoryId): void
    {
        if ($this->supportsTagging()) {
            Cache::tags([self::TAG_CATEGORIES, 'books:category:'.$categoryId])->flush();
        }

        $this->flushCatalog();
    }

    public function flushCatalog(): void
    {
        if ($this->supportsTagging()) {
            Cache::tags([self::TAG_CATALOG])->flush();
        }
    }

    public function warmCategoryList(array $categoryIds): void
    {
        foreach ($categoryIds as $categoryId) {
            $key = 'books.category.warm.'.$categoryId;
            $this->store()->put($key, true, $this->catalogTtl());
        }
    }
}
