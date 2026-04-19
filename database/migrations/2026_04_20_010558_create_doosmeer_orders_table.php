<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doosmeer_orders', function (Blueprint $table) {
            $table->uuid('id')->primary(); // UUID Orderan
            
            // --- RELASI ---
            // UUID Layanan (Cuci Mobil, Cuci Motor, dll)
            $table->foreignUuid('service_id')->constrained('doosmeer_services'); 
            
            // UUID Operator/Kasir yang membuat orderan
            $table->foreignUuid('operator_id')->constrained('users'); 
            
            // UUID Customer (Opsional, jika pelanggan tidak terdaftar/anonim)
            $table->foreignUuid('customer_id')->nullable()->constrained('doosmeer_customers'); 

            // --- DATA KENDARAAN (Penting untuk Kasir) ---
            $table->string('plate_number'); // Plat Nomor (Wajib agar tidak tertukar)
            $table->string('vehicle_name')->nullable(); // Misal: Avanza Hitam, Nmax Merah

            // --- HARGA & PEMBAYARAN ---
            $table->decimal('base_price', 12, 2); // Harga dasar dari layanan saat order dibuat (mencegah perubahan harga master memengaruhi riwayat)
            $table->decimal('extra_charge', 12, 2)->default(0); // Biaya tambahan (misal: tambah poles wax)
            $table->decimal('total_price', 12, 2); 
            $table->string('payment_method')->nullable(); // Cash, Transfer BSI, QRIS

            // --- STATUS & ALUR KERJA ---
            // Status Operasional: antre -> dicuci -> selesai -> lunas (bisa disesuaikan)
            $table->enum('status', ['waiting', 'washing', 'done', 'paid', 'cancelled'])->default('waiting'); 
            
            // Status Pembayaran terpisah agar lebih jelas (Lunas / Belum Lunas)
            $table->boolean('is_paid')->default(false); 

            // --- TIMESTAMPS SPESIFIK ---
            $table->timestamp('order_created_at')->useCurrent(); // Jam order dibuat
            $table->timestamp('washing_started_at')->nullable(); // Jam mulai dicuci (membantu mengukur performa operator)
            $table->timestamp('order_completed_at')->nullable(); // Jam cucian selesai
            $table->timestamp('paid_at')->nullable(); // Jam pembayaran

            // --- PENGAMBILAN KENDARAAN ---
            $table->string('picked_up_by')->nullable(); // Siapa yang ambil (Sendiri, Diwakilkan Budi, dll)
            $table->timestamp('picked_up_at')->nullable(); // Jam kendaraan diambil

            // --- LAIN-LAIN ---
            $table->text('notes')->nullable(); // Catatan (misal: "Kaca depan lecet dari awal")
            
            $table->timestamps(); // created_at, updated_at standar Laravel
            $table->softDeletes(); // Agar data transaksi tidak benar-benar hilang jika dihapus
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doosmeer_orders');
    }
};