<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->after('price');
            $table->boolean('is_active')->default(true)->after('status');
            $table->string('publisher', 120)->nullable()->after('author');
            $table->string('format', 32)->default('paperback')->after('publisher');
            $table->unsignedSmallInteger('publication_year')->nullable()->after('published_at');
            $table->boolean('is_bestseller')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn([
                'published_at',
                'is_active',
                'publisher',
                'format',
                'publication_year',
                'is_bestseller',
            ]);
        });
    }
};
