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
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->unique()->nullable()->after('category_id');
            $table->text('description')->nullable()->after('name');
            $table->integer('minimum_stock')->default(5)->after('stock');
            $table->string('unit', 30)->default('pcs')->after('minimum_stock');
            $table->boolean('is_active')->default(true)->after('image');
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['is_active']);
            $table->dropSoftDeletes();
            $table->dropColumn(['sku', 'description', 'minimum_stock', 'unit', 'is_active']);
        });
    }
};
