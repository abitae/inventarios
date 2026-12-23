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
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('model')->constrained()->restrictOnDelete();
            $table->decimal('purchase_cost', 12, 2)->nullable()->after('acquired_at');
            $table->string('supplier')->nullable()->after('purchase_cost');
            $table->string('invoice_number')->nullable()->after('supplier');
            $table->date('warranty_expires_at')->nullable()->after('invoice_number');

            $table->index('serial_number');
            $table->index('warranty_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['serial_number']);
            $table->dropIndex(['warranty_expires_at']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['purchase_cost', 'supplier', 'invoice_number', 'warranty_expires_at']);
        });
    }
};
