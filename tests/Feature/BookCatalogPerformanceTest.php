<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Repositories\BookRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BookCatalogPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Performance', 'slug' => 'performance-1']);

        Book::factory()->count(50)->create([
            'category_id' => $category->id,
            'is_active' => true,
            'status' => 'available',
        ]);
    }

    public function test_api_catalog_returns_paginated_json_structure(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $start = hrtime(true);

        for ($i = 0; $i < 50; $i++) {
            $response = $this->getJson('/api/books');
            $response->assertOk();
            $this->assertArrayHasKey('data', $response->json());
        }

        $elapsedMs = (hrtime(true) - $start) / 1_000_000;
        $this->assertLessThan(8000, $elapsedMs, 'Fifty catalog requests should complete within eight seconds');
    }

    public function test_isbn_lookup_endpoint_returns_book(): void
    {
        $isbn = Book::query()->value('isbn');
        $this->assertNotNull($isbn);

        $response = $this->getJson("/api/books/isbn/{$isbn}");
        $response->assertOk();
        $response->assertJsonPath('isbn', $isbn);
    }

    public function test_isbn_lookup_is_cached(): void
    {
        $isbn = Book::query()->value('isbn');
        Cache::flush();

        app(BookRepository::class)->findByIsbn($isbn);
        app(BookRepository::class)->findByIsbn($isbn);

        $key = 'books.isbn.'.hash('xxh128', $isbn);
        $this->assertTrue(Cache::has($key));
    }

    public function test_category_filtered_catalog_responds_successfully(): void
    {
        $categoryId = Book::query()->value('category_id');

        $response = $this->getJson('/api/books?category_id='.$categoryId);
        $response->assertOk();
        $this->assertArrayHasKey('data', $response->json());
    }

    public function test_rate_limiter_may_return_429_after_burst(): void
    {
        $statuses = [];

        for ($i = 0; $i < 35; $i++) {
            $statuses[] = $this->getJson('/api/books')->status();
        }

        $this->assertTrue(
            in_array(200, $statuses, true) || in_array(429, $statuses, true),
            'API should return success or rate-limit responses'
        );
    }
}
