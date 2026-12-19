<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una regla de precio para un producto. Se aplica a un cliente (user_id)
        // o a un grupo de clientes (customer_group_id), nunca a los dos.
        Schema::create('special_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 10);                 // fixed | percent
            $table->decimal('value', 12, 2);            // precio fijo o % de descuento
            $table->unsignedInteger('min_quantity')->default(1);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'user_id']);
            $table->index(['product_id', 'customer_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_prices');
    }
};
