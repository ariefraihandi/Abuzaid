<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DoosmeerCustomer extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Nama tabel eksplisit (Opsional, jika mengikuti standar plural Laravel).
     */
    protected $table = 'doosmeer_customers';

    /**
     * Atribut yang dapat diisi melalui form (Mass Assignment).
     */
    protected $fillable = [
        'name',
        'phone',
        'member_type',
        'gender',
        'address',
        'total_wash_count',
        'loyalty_points',
        'notes',
        'last_visit_at',
    ];

    /**
     * Konversi tipe data otomatis dari database.
     */
    protected $casts = [
        'last_visit_at' => 'datetime',
        'total_wash_count' => 'integer',
        'loyalty_points' => 'integer',
    ];

    /**
     * Relasi ke Invoice (Satu customer bisa punya banyak invoice).
     */
    public function invoices()
    {
        return $this->hasMany(DoosmeerInvoice::class, 'customer_id');
    }
}