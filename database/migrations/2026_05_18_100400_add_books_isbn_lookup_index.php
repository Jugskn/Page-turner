<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $indexes = collect($connection->getSchemaBuilder()->getIndexes('books'))
            ->pluck('name');

        if ($indexes->contains('books_isbn_unique') || $indexes->contains('books_isbn_lookup_index')) {
            return;
        }

        Schema::table('books', function (Blueprint $table) {
            $table->index('isbn', 'books_isbn_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex('books_isbn_lookup_index');
        });
    }
};
