<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained();

            $table->enum('type', ['in', 'out']); // 'in' = sale/deposit, 'out' = expense/refund
            $table->string('category'); // e.g., 'sale', 'refund', 'petty_cash', 'safe_drop'
            $table->decimal('amount', 12, 2);
            $table->string('reference_id')->nullable(); // Optional Order ID or Receipt #
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
