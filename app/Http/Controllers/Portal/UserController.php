<?php

namespace App\Http\Controllers\Portal;

use Carbon\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use App\Models\Role;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\ItemInvoice;
use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\UserActivity; 
use App\Models\Attendance; 
use App\Models\User;
use App\Models\Tagihan;
use Jenssegers\Agent\Facades\Agent;

class UserController extends Controller
{

    public function index(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::with('details')->find($id); 
        $role                   = Role::where('id', $user->role_id)->first();
        $today                  = now()->toDateString();
        
        // Ambil Data Absensi Hari Ini
        $todayAttendances       = Attendance::where('user_id', $user->id)
                                    ->whereDate('date', $today)
                                    ->latest()
                                    ->get();

        $hasCheckedIn  = $todayAttendances->where('type', 'masuk')->isNotEmpty();
        $hasCheckedOut = $todayAttendances->where('type', 'pulang')->isNotEmpty();

        $userActivities         = UserActivity::where('user_id', $user->id)->get();

        $latestLoginActivity    = UserActivity::where('user_id', $user->id)
                                    ->where('activity', 'Logged in')
                                    ->latest()->first();

        $anotherActivities      = UserActivity::where('user_id', $user->id)
                                    ->whereDate('created_at', today())
                                    ->whereNotIn('activity', ['Logged in', 'Request Ambilan', 'Bonus'])
                                    ->latest()
                                    ->get();

        $additionalData = [
            'title'                 => 'Profile',
            'subtitle'              => 'Account',
            'sidebar'               => $accessMenus,  
            'users'                 => $user,
            'role'                  => $role,             
            'userActivities'        => $userActivities,
            'latestLoginActivity'   => $latestLoginActivity,
            'anotherActivities'     => $anotherActivities,
            'hasCheckedIn'          => $hasCheckedIn,
            'hasCheckedOut'         => $hasCheckedOut,
            'todayAttendances'      => $todayAttendances, // Kirim data ke view
        ];

        return view('Konten/User/profile', $additionalData);
    }
    public function showPayroll(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::with('details')->find($id); 
        $role                   = Role::where('id', $user->role_id)->first();
        $bulanIni               = date('Y-m');
        $userOldId              = $user->details->old_id ?? null;

        
        
       $ambilan                 = FinancialTransaction::where('source_receiver', 'Ambilan')
                                ->where(function ($query) use ($user, $userOldId) {
                                    // Mencocokkan reference_number dengan 'ab{user->id}_' atau 'ab{userOldId}_'
                                    $query->whereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['ab' . $user->id])
                                        ->orWhereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['ab' . $userOldId]);
                                })
                                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni]) // Pastikan bulan sesuai
                                ->sum('transaction_amount'); // Menjumlahkan total ambilan

        $totalBonus             = FinancialTransaction::where('source_receiver', 'Bonus')
                                ->where(function ($query) use ($user, $userOldId) {
                                    // Mencocokkan reference_number dengan 'bs{user->id}_' atau 'bs{userOldId}_'
                                    $query->whereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['bs' . $user->id])
                                        ->orWhereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['bs' . $userOldId]);
                                })
                                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni]) // Pastikan bulan sesuai
                                ->sum('transaction_amount'); // Menjumlahkan total bonus
                                

        $riwayatKeuangan        = FinancialTransaction::where(function ($query) use ($user, $userOldId) {
                                // Cek untuk mencocokkan 'BYRGJ' diikuti dengan user id atau old_id
                                if ($userOldId) {
                                    // Mencocokkan reference_number yang mengandung 'BYRGJ' diikuti oleh user id atau old_id
                                    $query->where('reference_number', 'LIKE', 'BYRGJ%' . '_' . $user->id)
                                        ->orWhere('reference_number', 'LIKE', 'BYRGJ%' . '_' . $userOldId);
                                } else {
                                    // Hanya cocokkan dengan user->id jika userOldId tidak ada
                                    $query->where('reference_number', 'LIKE', 'BYRGJ%' . '_' . $user->id);
                                }

                                // Menambahkan ambilan untuk user id atau userOldId
                                $query->orWhere(function ($subQuery) use ($user, $userOldId) {
                                    $subQuery->where('source_receiver', 'Ambilan')
                                            ->where(function ($subSubQuery) use ($user, $userOldId) {
                                                $subSubQuery->whereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['ab' . $user->id])
                                                            ->orWhereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['ab' . $userOldId]);
                                            });
                                })
                                // Menambahkan bonus untuk user id atau userOldId
                                ->orWhere(function ($subQuery) use ($user, $userOldId) {
                                    $subQuery->where('source_receiver', 'Bonus')
                                            ->where(function ($subSubQuery) use ($user, $userOldId) {
                                                $subSubQuery->whereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['bs' . $user->id])
                                                            ->orWhereRaw('SUBSTRING_INDEX(reference_number, "_", 1) = ?', ['bs' . $userOldId]);
                                            });
                                });

                            })
                            ->orderByDesc('created_at')  // Mengurutkan berdasarkan waktu pembuatan transaksi
                            ->get();

        // Menampilkan hasil query

                $additionalData = [
                    'title'                     => 'Profile',
                    'subtitle'                  => 'Gaji',
                    'sidebar'                   => $accessMenus,  
                    'users'                     => $user,
                    'role'                      => $role,              
                    'ambilan'                   => $ambilan,
                    'riwayatKeuangan'           => $riwayatKeuangan,
                    'totalBonus'                => $totalBonus,
                ];
            
                return view('Konten/User/payroll', $additionalData);
            }

            public function showSetting(Request $request)
            {

                $bulanIni           = date('Y-m');
                $accessMenus            = $request->get('accessMenus');
                $id                     = $request->session()->get('user_id');
                $user                   = User::with('details')->find($id); 
                $role                   = Role::where('id', $user->role_id)->first();
                $userActivities     = UserActivity::where('user_id', $user->id)->get();

                $additionalData = [
                    'title'                     => 'User',
                    'subtitle'                  => 'Profile',
                    'sidebar'                   => $accessMenus,  
                    'users'                     => $user,
                    'role'                      => $role,     
                    'userActivities'            => $userActivities,
                ];
            
                return view('Konten/User/setting', $additionalData);
            }

            public function showSecurity(Request $request)
            {     
                $bulanIni               = date('Y-m');
                $accessMenus            = $request->get('accessMenus');
                $id                     = $request->session()->get('user_id');
                $user                   = User::with('details')->find($id); 
                $role                   = Role::where('id', $user->role_id)->first();
                $userActivities         = UserActivity::where('user_id', $user->id)->get();
            
                $additionalData = [
                    'title'                     => 'User',
                    'subtitle'                  => 'Profile',
                    'sidebar'                   => $accessMenus,  
                    'users'                     => $user,
                    'role'                      => $role,     
                    'userActivities'            => $userActivities,
                ];
            
                return view('Konten/User/security', $additionalData);
            }

            public function uploadAvatar(Request $request)
            {
                // Validasi permintaan
                $request->validate([
                    'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:800',
                ]);

                $device = Agent::device();
                $platform = Agent::platform();
                $browser = Agent::browser();

                $avatar = $request->file('avatar');
                $imageName = $avatar->getClientOriginalName(); // Gunakan nama file asli untuk menyimpan

                // Periksa apakah gambar pengguna saat ini adalah gambar default
                $user = auth()->user();

            
                if ($user->image !== 'default.webp') {
                    // Jika bukan gambar default, hapus gambar lama sebelum menyimpan yang baru
                    $oldImagePath = public_path('assets/img/staff') . '/' . $user->image;
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath); // Hapus gambar lama
                    }
                }

                // Simpan file ke direktori yang sesuai (misalnya, public/img/staff)
                $avatar->move(public_path('assets/img/staff'), $imageName);

                $user->image = $imageName;
                $user->save();

                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Edit Avatar',
                    'ip_address' => $request->ip(),
                    'description' => 'Foto profile Diedit',
                    'device_info' => "$device $platform $browser",
                ]);

                // Simpan aktivitas
                $adminActivity->save();

                $successMessage = 'Foto Profil Berhasil Diperbaharui';

                return redirect()->route('user.profile.setting')->with([
                    'response' => [
                        'success' => true,
                        'title' => 'Success',
                        'message' => $successMessage,
                    ],
                ]);
            }

            public function updateDetail(Request $request)
            {
                // Validasi input dari form
                $request->validate([
                    'name'              => 'required|string|max:255',
                    'address'           => 'nullable|string|max:255',
                    'wa'                => 'nullable|string|max:15',
                ]);

                // Temukan user berdasarkan ID yang dikirimkan
                $user                   = User::findOrFail($request->id);
                $device                 = Agent::device();
                $platform               = Agent::platform();
                $browser                = Agent::browser();
                $wa                     = $request->wa;

                if (substr($wa, 0, 1) == '8') {
                    $wa = '0' . substr($wa, 1);  // Menambahkan '0' di awal jika diawali dengan '8'
                } elseif (substr($wa, 0, 2) == '62') {
                    $wa = '0' . substr($wa, 2);  // Mengubah '62' menjadi '08'
                }
                // Update hanya field yang diubah
                $user->fullname         = $request->name;
                $user->address          = $request->address;
                $user->whatsapp         = $request->wa;

                // Simpan perubahan
                $user->save();

                $adminActivity = new UserActivity([
                    'user_id'           => $user->id,
                    'activity'          => 'Edit Detail',
                    'ip_address'        => $request->ip(),
                    'description'       => 'Detail Diedit',
                    'device_info'       => "$device $platform $browser",
                ]);

                $adminActivity->save();


                $response = [
                    'success' => true,
                    'title' => 'Berhasil',
                    'message' => "Data Berhasil Dirubah.",
                ];
                
                return redirect()->back()->with('response', $response);
            }

            public function updateData(Request $request)
            {
                try {
                    // Validasi data
                    $request->validate([
                        'name' => 'required|string|max:255',
                        'status' => 'required',
                        'rekening' => 'required|string|max:255',
                        'masa_kerja' => 'string',
                        'gaji' => 'required',
                    ]);
            
                    // Update data pengguna
                    $user = User::findOrFail($request->id);
                    $user->fullname = $request->name;
                    $user->status = $request->status;
                    $user->rekening = $request->rekening;
                    $user->masa_kerja = $request->masa_kerja;
                    $user->salary = str_replace('.', '', $request->gaji);
                    $user->save();
            
                    $response = [
                        'success' => true,
                        'title' => 'Berhasil',
                        'message' => 'Data '. $request->name . 'Berhasil Diubah', // Mengambil pesan kesalahan
                    ];
            
                    // Redirect dengan pesan kesalahan
                    return redirect()->back()->with('response', $response);
                } catch (\Throwable $e) {
                    // Tangani kesalahan yang terjadi
                    $response = [
                        'success' => false,
                        'title' => 'Error',
                        'message' => $e->getMessage(), // Mengambil pesan kesalahan
                    ];
            
                    // Redirect dengan pesan kesalahan
                    return redirect()->back()->with('response', $response);
                }
            }

            public function changePassword(Request $request)
            {
                // Validate the request data
                $request->validate([
                    'oldPassword'           => 'required',
                    'newPassword'           => 'required|min:6',
                    'confirmPassword'       => 'required|same:newPassword',
                ]);
            
                // Retrieve the authenticated user
                $user                       = Auth::user();
                $device                     = Agent::device();
                $platform                   = Agent::platform();
                $browser                    = Agent::browser();
            
                // Check if the provided old password matches the user's current password
                if (!\Hash::check($request->oldPassword, $user->password)) {           
                    $response = [
                        'success' => false,
                        'title' => 'Gagal',
                        'message' => "Password Lama Tidak Cocok.",
                    ];

                    return redirect()->route('user.profile.security')->with('response', $response);
                }
            
                // Check if the new password and confirm password match
                if ($request->newPassword !== $request->confirmPassword) {
                    $response = [
                        'success' => false,
                        'title' => 'Gagal',
                        'message' => "Password Tidak Cocok.",
                    ];

                    return redirect()->route('user.profile.security')->with('response', $response);
                }
            
                // Update the user's password
                $user->password = \Hash::make($request->newPassword);
                $user->save();
                
                $adminActivity = new UserActivity([
                    'user_id'           => $user->id,
                    'activity'          => 'Ubah Sandi',
                    'ip_address'        => $request->ip(),
                    'description'       => 'Sandi Diubah',
                    'device_info'       => "$device $platform $browser",
                ]);

                $adminActivity->save();

                $response = [
                    'success' => true, // Atau false tergantung dari keberhasilan operasi
                    'title' => 'Success', // Judul pesan SweetAlert
                    'message' => 'Sandi Berhasil Diubah, Harap Login Kembali.', // Pesan yang ingin ditampilkan
                ];
                return redirect()->route('user.profile.security')->with('response', $response);
            }

        //View

   
   
   
    
    
    



    // public function updateDetail(Request $request)
    // {
    //     // Validasi request
    //     $request->validate([
    //         'id' => 'required|numeric',
    //     ]);

    //     // Cari user berdasarkan ID
    //     $user = User::find($request->id);

    //     // Jika user tidak ditemukan, kembalikan response dengan pesan error
    //     if (!$user) {
    //         return redirect()->back()->with('error', 'User not found.');
    //     }

    //     // Update data user
    //     if (!empty($request->name)) {
    //         $user->name = $request->name;
    //     }
    //     if (!empty($request->email)) {
    //         $user->email = $request->email;
    //     }
    //     if (!empty($request->username)) {
    //         $user->username = $request->username;
    //     }
    //     if (!empty($request->wa)) {
    //         $user->wa = $request->wa;
    //     }
    //     if (!empty($request->role)) {
    //         $user->role = $request->role;
    //     }
    //     if (!empty($request->jabatan)) {
    //         $user->jabatan = $request->jabatan;
    //     }
    //     // if (!empty($request->status)) {
    //     //     $user->status = $request->status;
    //     // }
    //     if (!empty($request->rekening)) {
    //         $user->rekening = $request->rekening;
    //     }
    //     if (!empty($request->gaji)) {
    //         $user->salary = $this->cleanNumericInput($request->gaji);
    //     }
    //     if (!empty($request->date_of_birth)) {
    //         $user->date_of_birth = $request->date_of_birth;
    //     }
    //     if (!empty($request->created_at)) {
    //         $user->created_at = $request->created_at;
    //     }
    //     $user->status = $request->status;
    //     $user->save();

    //     $response = [
    //         'success' => true,
    //         'title' => 'Berhasil',
    //         'message' => "Data Berhasil Dirubah.",
    //     ];
        
    //     return redirect()->back()->with('response', $response);
    // }

    public function storeAttendance(Request $request)
    {
        // Validasi input dasar
        $request->validate([
            'latitude' => 'required',
            'longitude' => 'required',
            'type' => 'required|in:masuk,pulang',
        ]);

        $userId = Auth::id();
        $today = now()->toDateString();

        // Cek apakah sudah absen di server-side (Keamanan Berlapis)
        $exists = Attendance::where('user_id', $userId)
                    ->whereDate('date', $today)
                    ->where('type', $request->type)
                    ->exists();

        if ($exists) {
            return response()->json(['message' => 'Anda sudah tercatat absen ' . $request->type . ' hari ini.'], 422);
        }

        try {
            Attendance::create([
                'user_id'    => $userId,
                'date'       => $today,
                'time'       => now()->toTimeString(),
                'type'       => $request->type,
                'latitude'   => $request->latitude,
                'longitude'  => $request->longitude,
                'distance'   => $request->distance,
                'is_ontime'  => true, // Tambahkan logika jam jika perlu
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json(['message' => 'Presensi ' . $request->type . ' berhasil disimpan!']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal menyimpan ke database.'], 500);
        }
    }
    
    public function deleteUser(Request $request)
    {
        try {
            // Retrieve the ID from the query parameters
            $id = $request->input('id');
    
            // Delete the menu with the specified ID
            User::where('id', $id)->delete();
    
            // Delete the associated access menu records          
    
            $successMessage = 'Karyawan Berhasil Dihapus';
    
            return redirect()->route('users')->with([
                'response' => [
                    'success' => true,
                    'title' => 'Success',
                    'message' => $successMessage,
                ],
            ]);
        } catch (\Exception $e) {
            $errorMessage = 'Failed to delete Role records. ' . $e->getMessage();
    
            return redirect()->route('users')->with([
                'response' => [
                    'success' => false,
                    'title' => 'Error',
                    'message' => $errorMessage,
                ],
            ]);
        }
    }

    private function cleanNumericInput($input)
    {
        // Menghapus titik (.) dan koma (,)
        $cleanedInput = str_replace(['.', ','], '', $input);

        // Menghapus dua digit nol di belakang koma
        $cleanedInput = preg_replace('/,00$/', '', $cleanedInput);

        return $cleanedInput;
    }
}
