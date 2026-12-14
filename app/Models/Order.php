<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const METHOD_COD = 'cod';
    public const METHOD_RAZORPAY = 'razorpay';

    protected $fillable = [
        'order_number', 'user_id', 'total', 'subtotal', 'discount_total', 'shipping_amount',
        'payment_mode', 'status', 'payment_status',
        'customer_name', 'customer_email', 'customer_phone',
        'shipping_address', 'city', 'state', 'postal_code', 'notes',
        'stock_deducted', 'cancelled_at', 'delivered_at',
    ];

    protected $casts = [
        'total' => 'float',
        'subtotal' => 'float',
        'discount_total' => 'float',
        'shipping_amount' => 'float',
        'stock_deducted' => 'boolean',
        'cancelled_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    // ------------------------------------------------------------------- state

    public function allowedNextStatuses(): array
    {
        return config('shop.status_flow')[$this->status] ?? [];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedNextStatuses(), true);
    }

    /** Customers may cancel until the order is shipped. */
    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'processing'], true);
    }

    public function isOnline(): bool
    {
        return $this->payment_mode === self::METHOD_RAZORPAY;
    }

    /** An online order that still needs (another) payment attempt. */
    public function awaitsPayment(): bool
    {
        return $this->isOnline()
            && $this->status === 'pending'
            && in_array($this->payment_status, ['pending', 'failed'], true);
    }

    public function getPaymentLabelAttribute()
    {
        switch (strtolower((string) $this->payment_mode)) {
            case 'cod':
                return 'Cash on Delivery';
            case 'razorpay':
                return 'Online (Razorpay)';
            case 'upi':
                return 'UPI';
            case 'card':
                return 'Card';
            default:
                return (string) $this->payment_mode;
        }
    }

    public function getStatusLabelAttribute()
    {
        return ucfirst($this->status);
    }

    public function getPaymentStatusLabelAttribute()
    {
        return ucwords(str_replace('_', ' ', $this->payment_status));
    }

    /** For legacy rows created by the old code (no snapshot columns). */
    public function getDisplayNameAttribute()
    {
        return $this->customer_name ?: optional($this->user)->name ?: 'Customer';
    }

    public function scopeSearch($query, $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function ($q) use ($like) {
            $q->where('order_number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_email', 'like', $like)
                ->orWhere('customer_phone', 'like', $like);
        });
    }
}
