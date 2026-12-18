<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'checkout_token',
        'user_id',
        'subtotal',
        'total_amount',
        'discount',
        'tax',
        'grand_total',
        'paid_amount',
        'change_amount',
        'payment_method',
        'status',
        'transaction_date',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    /**
     * Konversi tipe data atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'total_amount' => 'integer',
            'discount' => 'integer',
            'tax' => 'integer',
            'grand_total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'payment_method' => PaymentMethod::class,
            'status' => TransactionStatus::class,
            'transaction_date' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Kasir/pengguna yang memproses transaksi ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pengguna yang membatalkan transaksi (jika dibatalkan).
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Daftar item detail dalam transaksi ini.
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    /**
     * Pergerakan stok yang terkait dengan transaksi ini.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
