<?php

use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\CategoryApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.rate', 'api.etag', 'api.fields', 'transform.json'])->group(function () {
    Route::get('/books', [BookApiController::class, 'index']);
    Route::get('/books/isbn/{isbn}', [BookApiController::class, 'lookupByIsbn']);
    Route::get('/books/{book}', [BookApiController::class, 'show']);
    Route::get('/categories', [CategoryApiController::class, 'index']);
});
