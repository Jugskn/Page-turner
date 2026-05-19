<?php

namespace App\Jobs;

use App\Models\Category;
use App\Repositories\BookRepository;
use App\Services\BookCacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class WarmBookCacheJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?int $categoryId = null,
    ) {}

    public function handle(BookRepository $books, BookCacheService $cache): void
    {
        $categoryIds = $this->categoryId
            ? [$this->categoryId]
            : Category::query()->pluck('id')->all();

        $cache->warmCategoryList($categoryIds);

        foreach ($categoryIds as $id) {
            $books->byCategory((int) $id, 12);
        }

        $books->catalogCursor(null, 8);
    }
}
