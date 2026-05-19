<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\ImportLog;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Repositories\BookRepository;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class BookController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected BookRepository $books,
    ) {}

    public function index(Request $request)
    {
        $books = $request->filled('cursor')
            ? $this->books->catalogCursor($request->integer('category_id') ?: null, 8)
            : $this->books->catalogPaginated($request->integer('category_id') ?: null, 8);

        return view('books.index', compact('books'));
    }

    public function show(Book $book)
    {
        $book->load(['reviews.user', 'category']);

        return view('books.show', compact('book'));
    }

    public function adminIndex()
    {
        $this->authorize('create', Book::class);

        $books = Book::with('category')->latest()->paginate(15);
        $recentImports = ImportLog::where('type', 'books')->latest()->limit(5)->get();

        return view('admin.books.index', compact('books', 'recentImports'));
    }

    public function create()
    {
        $this->authorize('create', Book::class);

        $categories = Category::all();

        return view('books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request)
    {
        $this->authorize('create', Book::class);

        $data = $request->validated();
        $data['status'] = ($data['stock'] ?? 0) > 0 ? 'available' : 'sold';
        Book::create($data);

        return redirect()->route('admin.books.index')
            ->with('status', 'Book created successfully.');
    }

    public function edit(Book $book)
    {
        $this->authorize('update', $book);

        $categories = Category::all();

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(UpdateBookRequest $request, Book $book)
    {
        $this->authorize('update', $book);

        $data = $request->validated();
        if (isset($data['stock'])) {
            $data['status'] = $data['stock'] > 0 ? 'available' : 'sold';
            $data['is_active'] = $data['status'] === 'available';
        }
        $book->update($data);

        return redirect()->route('admin.books.index')
            ->with('status', 'Book updated successfully.');
    }

    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()->route('admin.books.index')
            ->with('status', 'Book deleted successfully.');
    }

    public function toggleStatus(Book $book)
    {
        $this->authorize('update', $book);

        $available = $book->status !== 'available';
        $book->update([
            'status' => $available ? 'available' : 'sold',
            'is_active' => $available,
        ]);

        return redirect()->route('admin.books.index')
            ->with('status', "Book marked as {$book->status}.");
    }
}
