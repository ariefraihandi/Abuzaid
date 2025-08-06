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
use App\Models\User;
use App\Models\Tagihan;
use Jenssegers\Agent\Facades\Agent;

class UserController extends Controller
{

    public function index(Request $request)
    {
        $accessMenus                    = $request->get('accessMenus');
        $id                             = $request->session()->get('user_id');
        $user                           = User::with('details')->find($id); 
        $role                           = Role::where('id', $user->role_id)->first();
        $today                          = now()->toDateString();
        $userActivities                 = UserActivity::where('user_id', $user->id)->get();


        $latestLoginActivity            = UserActivity::where('user_id', $user->id)
                                        ->where('activity', 'Logged in')
                                        ->latest()->first();

        $anotherActivities              = UserActivity::where('user_id', $user->id)
                                        ->whereDate('created_at', today())
                                        ->where('activity', '!=', 'Logged in')
                                        ->where('activity', '!=', 'Request Ambilan')
                                        ->where('activity', '!=', 'Get Bonus')
                                        ->latest()
                                        ->get();

        $additionalData = [
            'title'                     => 'Profile',
            'subtitle'                  => 'Account',
            'sidebar'                   => $accessMenus,  
            'users'                     => $user,
            'role'                      => $role,             
            'userActivities'            => $userActivities,
            'latestLoginActivity'       => $latestLoginActivity,
            'anotherActivities'         => $anotherActivities,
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
    

        $userActivities     = UserActivity::where('user_id', $user->id)->get();
        
        $ambilan            = FinancialTransaction::where('source_receiver', 'Ambilan')
                            ->where('reference_number', 'LIKE', 'ab' . $user->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni])
                            ->sum('transaction_amount');

        $totalBonus         = FinancialTransaction::where('source_receiver', 'Bonus')
                            ->where('reference_number', 'LIKE', 'bs' . $user->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni])
                            ->sum('transaction_amount');

        $riwayatKeuangan    = FinancialTransaction::where(function ($query) use ($user) {
                            $query->where('reference_number', 'LIKE', 'ab' . $user->id . '_%')
                            ->orWhere('reference_number', 'LIKE', 'bs' . $user->id . '_%')
                            ->orWhere('reference_number', 'LIKE', 'BYRGJ%_' . $user->id);
                            })
                            ->orderByDesc('created_at')
                            ->get();
                            

        $additionalData = [
            'title'                     => 'Profile',
            'subtitle'                  => 'Gaji',
            'sidebar'                   => $accessMenus,  
            'users'                     => $user,
            'role'                      => $role,  
            'userActivities'            => $userActivities,
            'ambilan'                   => $ambilan,
            'riwayatKeuangan'           => $riwayatKeuangan,
            'totalBonus'                => $totalBonus,
        ];
    
        return view('Konten/User/payroll', $additionalData);
    }

    public function getAllUser()
    {
        $customers = User::all();

        $formattedCustomers = $customers->map(function ($customer) {
            // Mendapatkan nilai wa dari database
            $wa = $customer->wa;
        
            // Jika nilai wa diawali dengan '08', hapus '0' dan tambahkan '+62'
            if (substr($wa, 0, 2) === '08') {
                $wa = '62' . substr($wa, 1);
            }
        
            // Jika nilai wa belum diawali dengan '+62' dan diawali dengan '8', tambahkan '+62'
            if (substr($wa, 0, 3) === '8') {
                $wa = '62' . $wa;
            }
                       
            $statusBadge = '';
            switch ($customer->status) {
                case 1:
                    $statusBadge = '<span class="badge bg-success">Karyawan Tetap</span>';
                    break;
                case 2:
                    $statusBadge = '<span class="badge bg-primary">Karyawan Harian</span>';
                    break;
                default:
                    $statusBadge = '<span class="badge bg-danger">Inactive</span>';
                    break;
            }
        
            return [
                'id'            => $customer->id,
                'name'          => $customer->name,
                'email'         => $customer->email,
                'username'      => $customer->username,
                'wa'            => $wa,
                'status'        => $statusBadge, // Gunakan badge HTML sesuai dengan nilai status
                'created_at'    => $customer->created_at->format('Y-m-d H:i:s'), 
                'address'       => $customer->address,
                'role'          => $customer->role,
                'image'         => $customer->image,
                'address'       => $customer->address,
                'birth'         => $customer->date_of_birth,
            ];
        });
        

        return response()->json(['data' => $formattedCustomers]);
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

   
   
   
    
    
    

    //Admin
        

        public function showRoleList(Request $request)
        {
            //Check Access
                $requestedUrl = $request->path();      
                $urlParts = explode('/', $requestedUrl);
                $urlPart = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub = MenuSub::where('url', $urlPart)->first();
                
                if ($menuSub) {
                
                    $menuSubId = $menuSub->id;
                    $userRole = session('user_role');
                    $accessSub = AccessSub::where('role_id', $userRole)
                                        ->where('submenu_id', $menuSubId)
                                        ->first();
                    if (!$accessSub) {
                        return redirect()->route('user.profile')->with([
                            'response' => [
                                'success' => false,
                                'title' => 'Eror',
                                'message' => 'Anda Tidak Memiliki Akses!',
                            ],
                        ]);
                    }                  
                } else {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'URL tidak ditemukan!',
                        ],
                    ]);
                }
            //!Check Access
            // Check Subs Child Access
                $requestedUrl = $request->path();       
                $routes = Route::getRoutes();
                $matchedRouteName = null;
                        
                foreach ($routes as $route) {
                    if ($route->uri() == $requestedUrl) {
                        // Jika cocok, simpan nama rute dan keluar dari loop
                        $matchedRouteName = $route->getName();
                        break;
                    }
                }

                if ($matchedRouteName) {
                $url            = $matchedRouteName;
                $menuChildSub   = MenuSubsChild::where('url', $url)->first();         
                $userRole       = session('user_role');
                $accChildSub    = AccessSubChild::where('role_id', $userRole)
                                ->where('childsubmenu_id', $menuChildSub->id)
                                ->first();

                if (!$accChildSub) {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }       
                } else {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
                }
            //! Check Subs Child Access

            $user = Auth::user();
            if (!$user) {
            
                return redirect('/login');
            }       

            $accessMenus        = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus     = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren     = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
        
            $menus              = Menu::whereIn('id', $accessMenus)->get();
            $subMenus           = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus      = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData           = UserRole::where('id', $user->role)->first();
            $allRole            = UserRole::all();
            $allMenu            = Menu::all();
            $allMenuSub         = MenuSub::orderBy('menu_id')->get();
            $allChildSub        = MenuSubsChild::orderBy('id_submenu')->get();

            $additionalData = [
                'title'                     => 'User Admin',
                'subtitle'                  => 'Role Access',
                'user'                      => $user,
                'allRole'                   => $allRole,
                'allMenu'                   => $allMenu,
                'allMenuSub'                => $allMenuSub,
                'allChildSub'               => $allChildSub,
                'role'                      => $roleData,
                'menus'                     => $menus,
                'subMenus'                  => $subMenus,
                'childSubMenus'             => $childSubMenus,            
            ];
            
            return view('Konten/User/adminUsersAccess', $additionalData);
        }
    //!Admin
//!View

    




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
            $user->name = $request->name;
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
