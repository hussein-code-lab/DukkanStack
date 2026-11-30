<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('name');
            $table->unsignedBigInteger('price_amount');
            $table->char('currency', 3)->default('EGP');
            $table->json('attributes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'price_amount']);
            $table->index(['currency', 'price_amount']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
