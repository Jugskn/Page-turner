<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Database\Factories\BookFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LabDatasetSeeder extends Seeder
{
    public function run(): void
    {
        $bookTarget = (int) env('LAB_DATASET_BOOK_COUNT', 10000);
        $customerTarget = (int) env('LAB_DATASET_CUSTOMER_COUNT', 40);
        $ordersPerCustomer = (int) env('LAB_DATASET_ORDERS_PER_CUSTOMER', 8);

        $this->command?->info("Lab dataset: {$bookTarget} books, {$customerTarget} customers.");

        if (Category::count() < 5) {
            foreach (['Fiction', 'Science & Technology', 'History & Politics', 'Self-Help & Motivation', "Children's Literature"] as $name) {
                Category::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                );
            }
        }

        if (Book::count() < $bookTarget) {
            config(['pageturner.seeding.mass_book_count' => $bookTarget - Book::count()]);
            $this->call(MassBookSeeder::class);
        }

        $categoryIds = Category::pluck('id')->all();
        $bookIds = Book::query()
            ->where('is_active', true)
            ->where('status', 'available')
            ->pluck('id')
            ->all();

        if ($bookIds === []) {
            $this->command?->warn('No available books found after mass seed.');

            return;
        }

        $customers = User::factory()
            ->count($customerTarget)
            ->create([
                'role' => 'customer',
                'email_verified_at' => now(),
            ]);

        $testCustomer = User::where('email', 'customer@test.com')->first();
        if ($testCustomer) {
            $customers->prepend($testCustomer);
        }

        $statuses = ['shipped', 'completed', 'completed', 'completed', 'cancelled'];
        $now = now();
        $orderRows = [];
        $itemRows = [];
        $reviewRows = [];
        $orderId = (int) DB::table('orders')->max('id');

        foreach ($customers->unique('id') as $customer) {
            $orderCount = random_int(max(3, $ordersPerCustomer - 3), $ordersPerCustomer + 5);

            for ($o = 0; $o < $orderCount; $o++) {
                $orderId++;
                $status = $statuses[array_rand($statuses)];
                $placedAt = $now->copy()->subDays(random_int(1, 180));
                $itemCount = random_int(1, 4);
                $pickedBooks = collect($bookIds)->random(min($itemCount, count($bookIds)))->values();
                $total = 0;

                foreach ($pickedBooks as $bookId) {
                    $book = Book::query()->select(['id', 'price'])->find($bookId);
                    if (! $book) {
                        continue;
                    }
                    $qty = random_int(1, 2);
                    $unit = (float) $book->price;
                    $line = round($unit * $qty, 2);
                    $total += $line;

                    $itemRows[] = [
                        'order_id' => $orderId,
                        'book_id' => $bookId,
                        'quantity' => $qty,
                        'unit_price' => $unit,
                        'line_total' => $line,
                        'created_at' => $placedAt,
                        'updated_at' => $placedAt,
                    ];
                }

                if ($total <= 0) {
                    continue;
                }

                $orderRows[] = [
                    'id' => $orderId,
                    'user_id' => $customer->id,
                    'status' => $status,
                    'total_amount' => $total,
                    'shipping_address' => fake()->address(),
                    'placed_at' => $placedAt,
                    'created_at' => $placedAt,
                    'updated_at' => $placedAt,
                ];

                if ($status === 'completed' && random_int(0, 100) > 25) {
                    $reviewBook = $pickedBooks->first();
                    $reviewRows[] = [
                        'user_id' => $customer->id,
                        'book_id' => $reviewBook,
                        'rating' => random_int(3, 5),
                        'comment' => fake()->sentence(12),
                        'created_at' => $placedAt->copy()->addDays(2),
                        'updated_at' => $placedAt->copy()->addDays(2),
                    ];
                }
            }
        }

        foreach (array_chunk($orderRows, 500) as $chunk) {
            DB::table('orders')->insert($chunk);
        }

        foreach (array_chunk($itemRows, 1000) as $chunk) {
            DB::table('order_items')->insert($chunk);
        }

        foreach (array_chunk($reviewRows, 500) as $chunk) {
            DB::table('reviews')->insert($chunk);
        }

        $maxOrderId = (int) DB::table('orders')->max('id');
        if ($maxOrderId > 0) {
            DB::statement('ALTER TABLE orders AUTO_INCREMENT = '.($maxOrderId + 1));
        }

        BookFactory::resetSequence(Book::count() + 1);

        $this->command?->info('Lab dataset complete: '.Book::count().' books, '.DB::table('orders')->count().' orders, '.DB::table('reviews')->count().' reviews.');
    }
}
