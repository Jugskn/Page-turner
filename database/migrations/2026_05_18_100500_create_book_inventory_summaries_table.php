<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_inventory_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('book_count')->default(0);
            $table->unsignedBigInteger('active_available_count')->default(0);
            $table->unsignedBigInteger('bestseller_count')->default(0);
            $table->unsignedBigInteger('total_stock')->default(0);
            $table->decimal('avg_price', 10, 2)->default(0);
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_inventory_summaries');
    }
};
