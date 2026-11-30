<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('cart_id')
                ->constrained('carts')
                ->cascadeOnDelete();
            $table->string('sku', 100);
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
