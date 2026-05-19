<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BooksExport;
use App\Exports\BooksTemplateExport;
use App\Exports\OrdersExport;
use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Imports\BooksImport;
use App\Imports\UsersImport;
use App\Jobs\ProcessBooksImportJob;
use App\Jobs\ProcessUsersImportJob;
use App\Models\Book;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DataTransferController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected AuditLogger $auditLogger,
    ) {}

    public function booksTemplate(): BinaryFileResponse
    {
        $this->authorizeAdminDataTransfer();

        return Excel::download(new BooksTemplateExport, 'books-import-template.xlsx');
    }

    public function booksImport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store('imports');

        $log = ImportLog::create([
            'user_id' => Auth::id(),
            'type' => 'books',
            'file_name' => $file->getClientOriginalName(),
            'status' => 'pending',
        ]);

        $rowEstimate = $this->estimateRows($file->getRealPath());

        if ($rowEstimate > config('pageturner.import.books_queue_threshold', 500)) {
            ProcessBooksImportJob::dispatch($log->id, $path);

            $this->auditLogger->record('books_import_queued', null, [], ['import_log_id' => $log->id], 'import_export');

            return back()->with('status', 'Book import queued. Check import status on the dashboard.');
        }

        $import = new BooksImport;
        Excel::import($import, Storage::path($path));
        Storage::delete($path);

        $failures = collect($import->failures())->map(fn ($f) => [
            'row' => $f->row(),
            'errors' => $f->errors(),
        ])->values()->all();

        $log->update([
            'status' => 'completed',
            'success_rows' => $import->successCount,
            'failed_rows' => count($failures),
            'failures' => $failures,
            'completed_at' => now(),
            'message' => 'Import completed.',
        ]);

        $this->auditLogger->record('books_import_completed', null, [], [
            'import_log_id' => $log->id,
            'success_rows' => $import->successCount,
        ], 'import_export');

        return back()->with('status', "Imported {$import->successCount} book(s). ".count($failures).' row(s) skipped.');
    }

    public function booksExport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $validated = $request->validate([
            'format' => ['nullable', 'in:xlsx,csv'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['nullable', 'in:available,sold'],
        ]);

        $format = $validated['format'] ?? 'xlsx';
        $count = Book::query()
            ->when($validated['category_id'] ?? null, fn ($q) => $q->where('category_id', $validated['category_id']))
            ->when($validated['status'] ?? null, fn ($q) => $q->where('status', $validated['status']))
            ->count();

        ExportLog::create([
            'user_id' => Auth::id(),
            'type' => 'books',
            'format' => $format,
            'status' => 'completed',
            'record_count' => $count,
            'filters' => $validated,
            'completed_at' => now(),
            'message' => 'Books export generated.',
        ]);

        $export = new BooksExport(
            $validated['category_id'] ?? null,
            $validated['status'] ?? null,
        );

        $writer = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        $this->auditLogger->record('books_export', null, [], ['format' => $format, 'count' => $count], 'import_export');

        return Excel::download($export, 'books-export.'.$format, $writer);
    }

    public function ordersExport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $validated = $request->validate([
            'format' => ['nullable', 'in:xlsx,csv'],
            'status' => ['nullable', 'string'],
            'user_id' => ['nullable', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $format = $validated['format'] ?? 'xlsx';
        $export = new OrdersExport(
            $validated['user_id'] ?? null,
            $validated['status'] ?? null,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
        );

        ExportLog::create([
            'user_id' => Auth::id(),
            'type' => 'orders',
            'format' => $format,
            'status' => 'completed',
            'filters' => $validated,
            'completed_at' => now(),
            'message' => 'Orders export generated.',
        ]);

        $writer = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        $this->auditLogger->record('orders_export', null, [], ['format' => $format, 'filters' => $validated], 'import_export');

        return Excel::download($export, 'orders-export.'.$format, $writer);
    }

    public function orderInvoice(Order $order)
    {
        $this->authorizeAdminDataTransfer();
        $this->authorize('updateStatus', $order);

        return $this->downloadInvoice($order);
    }

    public function customerOrderInvoice(Order $order)
    {
        $this->authorize('view', $order);

        return $this->downloadInvoice($order);
    }

    public function dailySalesReport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $date = $request->input('date', now()->toDateString());

        $orders = Order::with('user')
            ->whereDate('placed_at', $date)
            ->where('status', '!=', 'cancelled')
            ->get();

        $export = new OrdersExport(null, null, $date, $date);

        ExportLog::create([
            'user_id' => Auth::id(),
            'type' => 'daily_sales',
            'format' => 'xlsx',
            'status' => 'completed',
            'record_count' => $orders->count(),
            'filters' => ['date' => $date],
            'completed_at' => now(),
        ]);

        return Excel::download($export, 'daily-sales-'.$date.'.xlsx');
    }

    public function usersImport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $file = $request->file('file');
        $path = $file->store('imports');

        $log = ImportLog::create([
            'user_id' => Auth::id(),
            'type' => 'users',
            'file_name' => $file->getClientOriginalName(),
            'status' => 'pending',
        ]);

        $rowEstimate = $this->estimateRows($file->getRealPath());
        $queueThreshold = (int) config('pageturner.import.users_queue_threshold', 20);

        if ($rowEstimate > $queueThreshold) {
            ProcessUsersImportJob::dispatch($log->id, $path);

            $this->auditLogger->record('users_import_queued', null, [], [
                'import_log_id' => $log->id,
                'estimated_rows' => $rowEstimate,
            ], 'import_export');

            return back()->with('status', 'User import queued ('.$rowEstimate.' rows). Check Import / Export activity on the dashboard. Run `php artisan queue:work` if using the database queue.');
        }

        set_time_limit(0);

        $import = new UsersImport;
        Excel::import($import, Storage::path($path));
        Storage::delete($path);

        $failures = collect($import->failures())->map(fn ($f) => [
            'row' => $f->row(),
            'errors' => $f->errors(),
        ])->values()->all();

        $log->update([
            'status' => 'completed',
            'success_rows' => $import->successCount,
            'failed_rows' => count($failures),
            'failures' => $failures,
            'completed_at' => now(),
            'message' => 'Import completed.',
        ]);

        $this->auditLogger->record('users_import_completed', null, [], [
            'import_log_id' => $log->id,
            'success_rows' => $import->successCount,
        ], 'import_export');

        return back()->with('status', "Imported {$import->successCount} user(s). ".count($failures).' row(s) skipped.');
    }

    public function usersExport(Request $request)
    {
        $this->authorizeAdminDataTransfer();

        $redact = $request->boolean('redact_pii');

        ExportLog::create([
            'user_id' => Auth::id(),
            'type' => 'users',
            'format' => 'xlsx',
            'status' => 'completed',
            'filters' => ['redact_pii' => $redact],
            'completed_at' => now(),
        ]);

        $this->auditLogger->record('users_export', null, [], ['redact_pii' => $redact], 'import_export');

        return Excel::download(new UsersExport($redact), 'users-export.xlsx');
    }

    public function customerDataExport()
    {
        $user = Auth::user();

        abort_if($user->isAdmin(), 403, 'Use the admin user export for store-wide data.');

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => $user->only(['id', 'name', 'email', 'role', 'email_verified_at', 'created_at']),
            'orders' => $user->orders()->with(['items.book:id,title,isbn'])->get(),
            'reviews' => $user->reviews()->with('book:id,title')->get(),
        ];

        ExportLog::create([
            'user_id' => $user->id,
            'type' => 'gdpr_json',
            'format' => 'json',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->streamDownload(
            fn () => print(json_encode($payload, JSON_PRETTY_PRINT)),
            'my-data-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function customerReadingExport()
    {
        $user = Auth::user();

        abort_if($user->isAdmin(), 403);

        $books = Book::query()
            ->select('books.id', 'books.title', 'books.author', 'books.isbn')
            ->join('order_items', 'order_items.book_id', '=', 'books.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $user->id)
            ->distinct()
            ->orderBy('books.title')
            ->get();

        ExportLog::create([
            'user_id' => $user->id,
            'type' => 'reading_history',
            'format' => 'csv',
            'status' => 'completed',
            'record_count' => $books->count(),
            'completed_at' => now(),
        ]);

        return response()->streamDownload(function () use ($books) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Title', 'Author', 'ISBN']);
            foreach ($books as $book) {
                fputcsv($handle, [$book->title, $book->author, $book->isbn]);
            }
            fclose($handle);
        }, 'my-reading-history.csv', ['Content-Type' => 'text/csv']);
    }

    public function customerOrdersExport(Request $request)
    {
        $user = Auth::user();

        abort_if($user->isAdmin(), 403, 'Use the admin orders export for store-wide reports.');

        $export = new OrdersExport($user->id);

        ExportLog::create([
            'user_id' => $user->id,
            'type' => 'my_orders',
            'format' => 'xlsx',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return Excel::download($export, 'my-orders.xlsx');
    }

    protected function authorizeAdminDataTransfer(): void
    {
        $this->authorize('manageDataTransfer', User::class);
    }

    protected function downloadInvoice(Order $order)
    {
        $order->load(['user', 'items.book']);

        $pdf = Pdf::loadView('pdf.order-invoice', compact('order'));

        return $pdf->download('order-'.$order->id.'-invoice.pdf');
    }

    protected function estimateRows(string $path): int
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
                $info = $reader->listWorksheetInfo($path);

                return max(0, (int) ($info[0]['totalRows'] ?? 0) - 1);
            } catch (\Throwable) {
                return 100;
            }
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return 0;
        }

        $count = 0;
        while (! feof($handle) && $count < 10001) {
            fgets($handle);
            $count++;
        }
        fclose($handle);

        return max(0, $count - 1);
    }
}
