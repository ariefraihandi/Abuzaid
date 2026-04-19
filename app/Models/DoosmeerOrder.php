<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DoosmeerOrder extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'doosmeer_orders';

    protected $fillable = [
        'service_id',
        'operator_id',
        'customer_id',
        'plate_number',
        'vehicle_name',
        'base_price',
        'extra_charge',
        'total_price',
        'payment_method',
        'status',
        'is_paid',
        'order_created_at',
        'washing_started_at',
        'order_completed_at',
        'paid_at',
        'picked_up_by',
        'picked_up_at',
        'notes',
    ];

    protected $casts = [
        'base_price'   => 'decimal:2',
        'extra_charge' => 'decimal:2',
        'total_price'  => 'decimal:2',
        'is_paid'      => 'boolean',
        'order_created_at'   => 'datetime',
        'washing_started_at' => 'datetime',
        'order_completed_at' => 'datetime',
        'paid_at'            => 'datetime',
        'picked_up_at'       => 'datetime',
    ];

    // --- RELASI ---

    public function service()
    {
        return $this->belongsTo(DoosmeerService::class, 'service_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function customer()
    {
        return $this->belongsTo(DoosmeerCustomer::class, 'customer_id');
    }
}