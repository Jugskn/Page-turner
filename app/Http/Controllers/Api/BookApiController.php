<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Repositories\BookRepository;
use Illuminate\Http\Request;

class BookApiController extends Controller
{
    public function __construct(
        protected BookRepository $books,
    ) {}

    public function index(Request $request)
    {
        if ($request->filled('q')) {
            return $this->books->search($request->string('q')->toString(), 12);
        }

        if ($request->filled('category_id')) {
            return $this->books->byCategory($request->integer('category_id'), 12);
        }

        return $this->books->catalogCursor(null, 12);
    }

    public function show(Request $request, Book $book)
    {
        if ($request->filled('isbn')) {
            $found = $this->books->findByIsbn($request->string('isbn')->toString());

            if ($found) {
                return $found;
            }
        }

        $book->load(['category:id,name,slug', 'reviews' => fn ($q) => $q->latest()->limit(10)]);

        return $book;
    }

    public function lookupByIsbn(string $isbn)
    {
        $book = $this->books->findByIsbn($isbn);

        if (! $book) {
            abort(404, 'Book not found.');
        }

        return $book;
    }
}
