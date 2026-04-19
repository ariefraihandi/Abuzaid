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

        // 2. Data Konten (Spesifik untuk halaman Doosmeer Customer)
        $customers = DoosmeerCustomer::latest()->paginate(10);

        // 3. Gabungkan Data
        $additionalData = [
            'title'    => 'Doosmeer',
            'subtitle' => 'Customer',
            'sidebar'  => $accessMenus,
            'users'    => $user,
            'role'     => $role,
            'customers' => $customers, // Data utama untuk tabel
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
        // Data Wajib Sidebar & User
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();

        // Data Konten
        $orders    = DoosmeerOrder::with(['service', 'customer', 'operator'])->latest()->get();
        $services  = DoosmeerService::orderBy('name', 'asc')->get();
        $customers = DoosmeerCustomer::orderBy('name', 'asc')->get();
        
        // Ambil user dengan jabatan operator/staff untuk pilihan Operator
        $operators = User::whereIn('role_id', [/* masukkan ID role staff/operator di sini */])
                    ->orWhere('username', '!=', 'admin') // atau sesuaikan filter Anda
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
        $request->validate([
            'service_id'   => 'required|exists:doosmeer_services,id',
            'operator_id'  => 'required|exists:users,id',
            'plate_number' => 'required|string',
            'vehicle_name' => 'required|string',
        ]);

        try {
            $service = DoosmeerService::findOrFail($request->service_id);
            
            // Bersihkan input nominal tambahan jika ada
            $extraCharge = $request->extra_charge ? preg_replace('/[^0-9]/', '', $request->extra_charge) : 0;
            
            DoosmeerOrder::create([
                'id'               => Str::uuid(),
                'service_id'       => $request->service_id,
                'operator_id'      => $request->operator_id,
                'customer_id'      => $request->customer_id, // Boleh null
                'plate_number'     => strtoupper($request->plate_number),
                'vehicle_name'     => $request->vehicle_name,
                'base_price'       => $service->price,
                'extra_charge'     => $extraCharge,
                'total_price'      => $service->price + $extraCharge,
                'status'           => 'waiting',
                'is_paid'          => false,
                'order_created_at' => now(),
                'notes'            => $request->notes,
            ]);

            return redirect()->back()->with([
                'success' => 'Orderan untuk ' . $request->plate_number . ' berhasil dibuat.',
                'title'   => 'Berhasil!'
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with([
                'error' => 'Gagal membuat orderan: ' . $e->getMessage(),
                'title' => 'System Error'
            ]);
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
    //Helper
}
