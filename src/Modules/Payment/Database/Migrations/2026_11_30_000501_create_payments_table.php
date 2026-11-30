<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->index();
            $table->string('order_number', 50)->index();
            $table->string('gateway', 50);
            $table->string('status', 30)->index();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('EGP');
            $table->string('provider_reference', 150)->nullable()->unique();
            $table->string('idempotency_key', 150)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
