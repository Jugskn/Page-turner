<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->index(
                ['category_id', 'published_at', 'is_active'],
                'books_category_published_active_index'
            );
            $table->index(
                ['price', 'stock', 'id'],
                'books_price_stock_covering_index'
            );
            $table->index('is_active', 'books_is_active_index');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex('books_category_published_active_index');
            $table->dropIndex('books_price_stock_covering_index');
            $table->dropIndex('books_is_active_index');
        });
    }
};
