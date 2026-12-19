<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Change the column type (using the OLD column name)
        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('category')->nullable()->change();
        });

        // Step 2: Rename the column
        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->renameColumn('category', 'category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Step 1: Revert the column name
        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->renameColumn('category_id', 'category');
        });

        // Step 2: Revert the column type
        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->string('category')->nullable(false)->change();
        });
    }
};
