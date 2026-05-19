<?php

return [

    'cache' => [
        'store' => env('BOOK_CACHE_STORE', env('CACHE_STORE', 'database')),
        'catalog_ttl' => (int) env('BOOK_CACHE_CATALOG_TTL', 300),
        'isbn_ttl' => (int) env('BOOK_CACHE_ISBN_TTL', 600),
    ],

    'seeding' => [
        'mass_book_count' => (int) env('MASS_BOOK_SEED_COUNT', 1_000_000),
        'chunk_size' => (int) env('MASS_BOOK_CHUNK_SIZE', 5000),
        'checkpoint_path' => storage_path('app/mass_book_seed.checkpoint'),
    ],

    'export' => [
        'chunk_size' => (int) env('BOOK_EXPORT_CHUNK_SIZE', 2000),
    ],

    'import' => [
        'books_queue_threshold' => (int) env('BOOK_IMPORT_QUEUE_THRESHOLD', 500),
        'users_queue_threshold' => (int) env('USER_IMPORT_QUEUE_THRESHOLD', 20),
        'users_chunk_size' => (int) env('USER_IMPORT_CHUNK_SIZE', 50),
    ],

];
