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
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('checkout_token')->unique()->nullable()->after('invoice_number');
            $table->unsignedBigInteger('subtotal')->default(0)->after('user_id');
            $table->enum('status', ['completed', 'cancelled'])->default('completed')->after('payment_method');
            $table->timestamp('transaction_date')->nullable()->after('status');
            $table->timestamp('cancelled_at')->nullable()->after('transaction_date');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable()->after('cancelled_by');

            $table->index('status');
            $table->index('transaction_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropIndex(['status']);
            $table->dropIndex(['transaction_date']);
            $table->dropColumn([
                'checkout_token',
                'subtotal',
                'status',
                'transaction_date',
                'cancelled_at',
                'cancelled_by',
                'cancellation_reason',
            ]);
        });
    }
};
