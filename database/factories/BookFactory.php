<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\IsbnGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    protected static ?array $categoryIds = null;

    protected static int $sequence = 1;

    protected static array $titlePrefixes = [
        'The', 'A', 'Chronicles of', 'Tales from', 'Journey to', 'Secret of', 'Legend of',
    ];

    protected static array $titleSubjects = [
        'Midnight Garden', 'Silent Harbor', 'Forgotten City', 'Crystal Lake', 'Iron Valley',
        'Golden Fields', 'Storm Peak', 'Hidden River', 'Ancient Road', 'Bright Horizon',
    ];

    protected static array $publishers = [
        'Penguin Random House', 'HarperCollins', 'Simon & Schuster', 'Macmillan', 'Hachette',
        'Scholastic', 'Pearson', 'Oxford University Press', 'Anvil Publishing', 'Adarna House',
    ];

    protected static array $formats = ['paperback', 'hardcover', 'ebook', 'audiobook'];

    protected static array $authors = [
        'Juan Dela Cruz', 'Maria Santos', 'Josefa Reyes', 'Andres Ramos',
        'Luzviminda Torres', 'Benigno Alvarez', 'Elena Mendoza', 'Ricardo Villanueva',
    ];

    public static function resetSequence(int $start = 1): void
    {
        static::$sequence = $start;
    }

    public static function categoryIds(): array
    {
        if (static::$categoryIds === null) {
            static::$categoryIds = Category::query()->pluck('id')->all() ?: [1];
        }

        return static::$categoryIds;
    }

    public function definition(): array
    {
        return $this->makeRow(static::$sequence++);
    }

    public function makeRow(int $sequence): array
    {
        $categoryIds = static::categoryIds();
        $categoryId = $categoryIds[$sequence % count($categoryIds)];
        $year = 1990 + ($sequence % 35);
        $stock = ($sequence % 100) + 1;
        $isActive = ($sequence % 10) !== 0;
        $price = round(150 + (($sequence % 50) * 17.5) + (mt_rand(0, 99) / 100), 2);
        $prefix = static::$titlePrefixes[$sequence % count(static::$titlePrefixes)];
        $subject = static::$titleSubjects[($sequence >> 3) % count(static::$titleSubjects)];

        return [
            'isbn' => IsbnGenerator::isbn13($sequence),
            'title' => "{$prefix} {$subject} #{$sequence}",
            'author' => static::$authors[$sequence % count(static::$authors)],
            'publisher' => static::$publishers[$sequence % count(static::$publishers)],
            'format' => static::$formats[$sequence % count(static::$formats)],
            'description' => "A compelling narrative exploring courage, community, and discovery (volume {$sequence}).",
            'price' => $price,
            'stock' => $stock,
            'category_id' => $categoryId,
            'status' => $isActive && $stock > 0 ? 'available' : 'sold',
            'is_active' => $isActive && $stock > 0,
            'published_at' => now()->subDays($sequence % 3650)->toDateTimeString(),
            'publication_year' => $year,
            'is_bestseller' => ($sequence % 25) === 0,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ];
    }

    public function bestseller(): static
    {
        return $this->state(fn () => [
            'is_bestseller' => true,
            'stock' => 100,
            'price' => 499.99,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'status' => 'sold',
            'stock' => 0,
        ]);
    }

    public function format(string $format): static
    {
        return $this->state(fn () => ['format' => $format]);
    }
}
