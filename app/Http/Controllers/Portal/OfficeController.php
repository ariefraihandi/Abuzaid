<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\DoosmeerCustomer;


use App\Models\DoosmeerService;
use App\Models\Perizinan;
use App\Models\DoosmeerOrder;
use App\Models\FinancialTransaction;
use Illuminate\Support\Str;
use Carbon\Carbon;

class OfficeController extends Controller
{
    public function showCustumer(Request $request)
    {
        // 1. Data Wajib (Wajib ada untuk Sidebar & Profile)
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();

        // 2. Data Konten Utama (Tabel)
        $customers = DoosmeerCustomer::latest()->paginate(10);

        // --- DATA TAMBAHAN UNTUK CARD DASHBOARD ---
        
        // A. Total Semua Pelanggan
        $totalCustomer = DoosmeerCustomer::count();

        // B. Total Member Aktif (Asumsi selain 'REGULER')
        // Sesuaikan string 'REGULER' dengan value yang kamu simpan di database
        $totalMember = DoosmeerCustomer::where('member_type', '!=', 'REGULER')->count();

        // C. Pelanggan Baru (Bulan Ini)
        $newThisMonth = DoosmeerCustomer::whereMonth('created_at', Carbon::now()->month)
                                        ->whereYear('created_at', Carbon::now()->year)
                                        ->count();

        // D. Pelanggan Paling Loyal (Berdasarkan total_wash_count terbanyak)
        $mostLoyal = DoosmeerCustomer::orderBy('total_wash_count', 'desc')->first();

        // 3. Gabungkan Data
        $additionalData = [
            'title'         => 'Doosmeer',
            'subtitle'      => 'Customer',
            'sidebar'       => $accessMenus,
            'users'         => $user,
            'role'          => $role,
            'customers'     => $customers, // Data utama untuk tabel
            
            // Data Card
            'totalCustomer' => $totalCustomer,
            'totalMember'   => $totalMember,
            'newThisMonth'  => $newThisMonth,
            'mostLoyal'     => $mostLoyal,
        ];

        return view('Konten.Office.Dossmeer.custumer', $additionalData);
    }
    
    public function showLayanan(Request $request)
    {
        // 1. Data Wajib untuk Sidebar & Profile
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();

        // 2. Data Konten (Daftar Layanan Doosmeer)
        // Mengurutkan berdasarkan tipe kendaraan lalu nama
        $services = DoosmeerService::orderBy('vehicle_type', 'asc')
                                    ->orderBy('name', 'asc')
                                    ->get();

        // 3. Gabungkan Data
        $additionalData = [
            'title'    => 'Doosmeer',
            'subtitle' => 'Daftar Layanan',
            'sidebar'  => $accessMenus,
            'users'    => $user,
            'role'     => $role,
            'services' => $services, 
        ];

        return view('Konten.Office.Dossmeer.layanan', $additionalData);
    }
    
    public function showOrderan(Request $request)
    {
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();

        $orders    = DoosmeerOrder::with(['service', 'customer', 'operator'])->latest()->get();
        $services  = DoosmeerService::orderBy('name', 'asc')->get();
        $customers = DoosmeerCustomer::orderBy('name', 'asc')->get();
        
        // Asumsi nama kolom di tabel roles adalah 'name' atau 'role_name'
        // Silakan sesuaikan jika nama kolomnya berbeda
        $operatorRoleIds = Role::whereIn('name', ['op_dos', 'sup_dos'])->pluck('id');
        
        $operators = User::whereIn('role_id', $operatorRoleIds)
                        ->orderBy('username', 'asc')
                        ->get();

        $data = [
            'title'     => 'Doosmeer',
            'subtitle'  => 'Orderan / Transaksi',
            'sidebar'   => $accessMenus,
            'users'     => $user,
            'role'      => $role,
            'orders'    => $orders,
            'services'  => $services,
            'customers' => $customers,
            'operators' => $operators
        ];

        return view('Konten.Office.Dossmeer.orderan', $data);
    }

    public function storeOrderan(Request $request)
    {
        // 1. Validasi Dinamis
        $request->validate([
            'order_type'     => 'required|in:kendaraan,lainnya',
            'service_id'     => 'required|exists:doosmeer_services,id',
            'operator_id'    => 'required|exists:users,id',
            'plate_number'   => 'required_if:order_type,kendaraan',
            'vehicle_name'   => 'required|string',
            'extra_services' => 'nullable|array',
            'extra_services.*' => 'exists:doosmeer_services,id'
        ]);

        // Mulai Transaksi Database
        DB::beginTransaction();

        try {
            $mainService = DoosmeerService::findOrFail($request->service_id);
            
            // Hitung total harga layanan tambahan
            $extraCharge = 0;
            if ($request->has('extra_services') && !empty($request->extra_services)) {
                $extraCharge = DoosmeerService::whereIn('id', $request->extra_services)->sum('price');
            }
            
            // 2. Buat Data Order
            $order = DoosmeerOrder::create([
                'id'               => Str::uuid(),
                'service_id'       => $request->service_id,
                'extra_services'   => $request->extra_services, // <-- TAMBAHKAN BARIS INI
                'operator_id'      => $request->operator_id,
                'customer_id'      => $request->customer_id, 
                'plate_number'     => $request->order_type == 'kendaraan' ? strtoupper($request->plate_number) : null,
                'vehicle_name'     => $request->vehicle_name,
                'base_price'       => $mainService->price,
                'extra_charge'     => $extraCharge,
                'total_price'      => $mainService->price + $extraCharge,
                'status'           => 'waiting',
                'is_paid'          => false,
                'order_created_at' => now(),
                'notes'            => $request->notes,
            ]);

            // 3. Update Data Customer (Jika customer_id dipilih)
            if ($request->customer_id) {
                $customer = DoosmeerCustomer::find($request->customer_id);
                if ($customer) {
                    $customer->update([
                        'total_wash_count' => $customer->total_wash_count + 1,
                        'last_visit_at'    => now(),
                    ]);
                }
            }

            // Commit Transaksi jika semua berhasil
            DB::commit();

            return redirect()->back()->with([
                'success' => 'Orderan untuk ' . $request->vehicle_name . ' berhasil dibuat.',
                'title'   => 'Berhasil!'
            ]);

        } catch (\Exception $e) {
            // Batalkan semua perubahan jika ada error
            DB::rollBack();

            return redirect()->back()->withInput()->with([
                'error' => 'Gagal membuat orderan: ' . $e->getMessage(),
                'title' => 'System Error'
            ]);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:waiting,washing,done,paid'
        ]);

        try {
            $order = DoosmeerOrder::findOrFail($id);
            $order->update(['status' => $request->status]);

            return redirect()->back()->with([
                'success' => 'Status orderan berhasil diperbarui menjadi ' . strtoupper($request->status),
                'title' => 'Berhasil'
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    //Action
        public function addcustDossmear(Request $request)
        {
            // 1. Validasi Input
            $request->validate([
                'name'        => 'required|string|max:255',
                'phone'       => 'nullable|numeric',
                'member_type' => 'nullable|in:reguler,member,vip',
                'gender'      => 'nullable|in:L,P',
                'address'     => 'nullable|string',
            ], [
                // Custom Message Error (Opsional)
                'name.required' => 'Nama customer wajib diisi!',
                'phone.numeric' => 'Nomor WhatsApp harus berupa angka.',
            ]);

            try {
                DB::beginTransaction();

                // 2. Simpan ke Database
                $customer = DoosmeerCustomer::create([
                    'name'        => $request->name,
                    'phone'       => $request->phone,
                    'member_type' => $request->member_type ?? 'reguler',
                    'gender'      => $request->gender,
                    'address'     => $request->address,
                    'notes'       => $request->notes,
                ]);

                DB::commit();

                // 3. Return dengan Session Success (Untuk trigger SweetAlert success Anda)
                return redirect()->back()->with([
                    'title'   => 'Berhasil!',
                    'success' => 'Customer ' . $customer->name . ' berhasil ditambahkan ke sistem.',
                    // Jika Anda juga memakai format 'response' JSON:
                    'response' => [
                        'status'  => 'success',
                        'message' => 'Data berhasil disimpan.'
                    ]
                ]);

            } catch (Exception $e) {
                DB::rollBack();

                // 4. Return dengan Session Error (Untuk trigger SweetAlert error Anda)
                return redirect()->back()->with([
                    'title' => 'Gagal Simpan!',
                    'error' => 'Terjadi kesalahan: ' . $e->getMessage(),
                    'response' => [
                        'status'  => 'error',
                        'message' => 'Gagal menyimpan data.'
                    ]
                ])->withInput(); // Agar input tidak hilang saat error
            }
        }

        public function updateCustumer(Request $request, $id)
        {
            $request->validate([
                'name'        => 'required|string|max:255',
                'phone'       => 'nullable|numeric',
                'member_type' => 'nullable|in:reguler,member,vip',
                'gender'      => 'nullable|in:L,P',
                'address'     => 'nullable|string',
            ]);

            try {
                $customer = DoosmeerCustomer::findOrFail($id);
                $customer->update([
                    'name'        => $request->name,
                    'phone'       => $request->phone,
                    'member_type' => $request->member_type,
                    'gender'      => $request->gender,
                    'address'     => $request->address,
                ]);

                return redirect()->back()->with('success', 'Data customer berhasil diperbarui.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal memperbarui data: ' . $e->getMessage());
            }
        }

        public function updateNoteCustumer(Request $request, $id)
        {
            try {
                $customer = DoosmeerCustomer::findOrFail($id);
                $customer->update([
                    'notes' => $request->notes,
                ]);

                return redirect()->back()->with('success', 'Catatan customer berhasil disimpan.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal menyimpan catatan.');
            }
        }
        
        public function deleteCustumer($id)
        {
            try {
                $customer = DoosmeerCustomer::findOrFail($id);
                $customer->delete(); // Menggunakan SoftDeletes

                return redirect()->back()->with('success', 'Data customer berhasil dihapus.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal menghapus data.');
            }
        }

        public function storeLayanan(Request $request)
        {
            $request->validate([
                'name'          => 'required|string|max:255',
                'vehicle_type'  => 'required|in:motor,mobil,karpet,lainnya',
                'price'         => 'required', // Akan dibersihkan di bawah
                'estimate_time' => 'nullable|integer',
            ]);

            try {
                $data = $request->all();
                // Bersihkan format Rp atau titik dari input harga
                $data['price'] = $this->cleanNumericInput($request->price);

                DoosmeerService::create($data);

                return redirect()->back()->with([
                    'success' => 'Layanan ' . $request->name . ' berhasil ditambahkan.',
                    'title'   => 'Berhasil!'
                ]);
            } catch (\Exception $e) {
                return redirect()->back()->withInput()->with([
                    'error' => 'Gagal menambah layanan: ' . $e->getMessage(),
                    'title' => 'System Error'
                ]);
            }
        }
    
        public function updateLayanan(Request $request, $id)
        {
            $request->validate([
                'name'          => 'required|string|max:255',
                'vehicle_type'  => 'required|in:motor,mobil,karpet,lainnya',
                'price'         => 'required',
                'estimate_time' => 'nullable|integer',
            ]);

            try {
                $service = DoosmeerService::findOrFail($id);
                $data = $request->all();
                $data['price'] = $this->cleanNumericInput($request->price);

                $service->update($data);

                return redirect()->back()->with([
                    'success' => 'Layanan berhasil diperbarui.',
                    'title'   => 'Update Berhasil'
                ]);
            } catch (\Exception $e) {
                return redirect()->back()->with([
                    'error' => 'Gagal memperbarui layanan.',
                    'title' => 'Error'
                ]);
            }
        }

        public function deleteLayanan($id)
        {
            try {
                $service = DoosmeerService::findOrFail($id);
                $service->delete();

                return redirect()->back()->with([
                    'success' => 'Layanan berhasil dihapus.',
                    'title'   => 'Dihapus'
                ]);
            } catch (\Exception $e) {
                return redirect()->back()->with([
                    'error' => 'Gagal menghapus data.',
                    'title' => 'Error'
                ]);
            }
        }
    //Action
    

    


    

    //Helper
        private function cleanNumericInput($input)
        {
            // Menghapus titik (.) dan koma (,)
            $cleanedInput = str_replace(['.', ','], '', $input);

            // Menghapus dua digit nol di belakang koma
            $cleanedInput = preg_replace('/,00$/', '', $cleanedInput);

            return $cleanedInput;
        }

        public function getWaFormatAttribute()
        {
            $phone = preg_replace('/[^0-9]/', '', $this->phone); // Bersihkan karakter non-angka
            
            if (empty($phone)) return null;

            if (str_starts_with($phone, '0')) {
                return '62' . substr($phone, 1);
            } elseif (str_starts_with($phone, '8')) {
                return '62' . $phone;
            } elseif (str_starts_with($phone, '62')) {
                return $phone;
            }
            
            return $phone;
        }
    //Helper
}
