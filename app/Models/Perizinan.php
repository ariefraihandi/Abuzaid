<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Perizinan extends Model
{
    use HasFactory, HasUuids;

    /**
     * Nama tabel jika berbeda dari jamak model (optional)
     * protected $table = 'perizinans';
     */

    protected $fillable = [
        'user_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'attachment',
        'status',
        'created_by',
    ];

    /**
     * Casting tipe data kolom
     */
    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    /**
     * Mengatur agar Primary Key adalah String (UUID)
     */
    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * Boot function untuk menangani pembuatan UUID secara otomatis
     * (Mengikuti pola manual Str::uuid seperti pada model User kamu)
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    /**
     * Relasi ke User (Pemilik perizinan)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke User (Admin yang menginput/membuat data ini)
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope untuk mempermudah pengecekan izin pada tanggal tertentu
     * Digunakan saat integrasi dengan laporan Absensi
     */
    public function scopeActiveAt($query, $date)
    {
        return $query->where('status', 'Approved')
                     ->whereDate('start_date', '<=', $date)
                     ->whereDate('end_date', '>=', $date);
    }
}