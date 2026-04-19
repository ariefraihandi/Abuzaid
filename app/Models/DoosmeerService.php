<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DoosmeerService extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Nama tabel yang didefinisikan di migration.
     *
     * @var string
     */
    protected $table = 'doosmeer_services';

    /**
     * Field yang diizinkan untuk mass assignment.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'vehicle_type',
        'price',
        'estimate_time',
        'description',
    ];

    /**
     * Casting tipe data agar lebih konsisten saat digunakan di aplikasi.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'decimal:2',
        'estimate_time' => 'integer', // Disimpan dalam menit
    ];

    /**
     * Relasi ke Tabel Invoice (Antrean).
     * Satu layanan bisa digunakan di banyak transaksi cucian.
     */
    public function invoices()
    {
        return $this->hasMany(DoosmeerOrder::class, 'service_id');
    }
}