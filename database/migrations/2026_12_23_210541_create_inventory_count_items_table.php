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
        Schema::create('inventory_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_count_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->boolean('is_expected');
            $table->foreignId('expected_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('expected_area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignId('found_area_id')->nullable()->constrained('areas')->restrictOnDelete();
            $table->string('result');
            $table->foreignId('marked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();

            $table->unique(['inventory_count_id', 'asset_id']);
            $table->index(['inventory_count_id', 'result']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_count_items');
    }
};
