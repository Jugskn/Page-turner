<?php

namespace App\Observers;

use App\Models\Book;
use App\Services\BookCacheService;

class BookObserver
{
    public function __construct(
        protected BookCacheService $cache,
    ) {}

    public function saving(Book $book): void
    {
        if ($book->isDirty('status')) {
            $book->is_active = $book->status === 'available';
        }

        if ($book->isDirty('stock') && $book->stock <= 0 && $book->status === 'available') {
            $book->status = 'sold';
            $book->is_active = false;
        }
    }

    public function saved(Book $book): void
    {
        $this->cache->forgetIsbn($book->getOriginal('isbn'));
        $this->cache->forgetIsbn($book->isbn);

        if ($book->wasChanged(['category_id', 'status', 'is_active', 'title', 'price', 'stock'])) {
            $this->cache->flushCategory((int) ($book->category_id ?? 0));
        }
    }

    public function deleted(Book $book): void
    {
        $this->cache->forgetIsbn($book->isbn);
        $this->cache->flushCategory((int) $book->category_id);
    }
}
