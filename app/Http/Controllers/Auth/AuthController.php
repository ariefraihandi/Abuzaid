<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\Instansi;
use App\Models\User;
use App\Models\UserDetail;
use App\Models\UserActivity;
use Jenssegers\Agent\Facades\Agent;


class AuthController extends Controller
{
    public function showLoginPage()
    {
        // Memeriksa apakah pengguna sudah masuk
        if (session()->has('user_id')) {
            // Jika sudah masuk, langsung alihkan ke halaman profil
            return redirect('/user/profile');
        }

        // Simpan URL sebelumnya di dalam sesi
        session()->put('previous_url', url()->previous());

        $data = [
            'title' => "Login",
            'subtitle' => "Portal Atjeh Mediatama Indonesia",
            'previous_url' => session('previous_url'), // Mengirimkan URL sebelumnya ke view
        ];

        return view('Konten.Auth.login', $data);
    }

    // public function login(Request $request)
    // {
    //     // Validate the login request
    //     $request->validate([
    //         'username' => 'required|string',
    //         'password' => 'required|string',
    //     ]);

    //     $credentials = [
    //         'email' => $request->input('username'),
    //         'password' => $request->input('password'),
    //     ];

    //     if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']]) ||
    //         Auth::attempt(['username' => $credentials['email'], 'password' => $credentials['password']])) {

    //         $user = Auth::user();

    //         // Validasi status user
    //         if ($user->status == 0) {
    //             Auth::logout();
    //             $response = [
    //                 'success' => false,
    //                 'title' => 'Gagal',
    //                 'message' => 'Akun Anda tidak aktif.'
    //             ];
    //             return back()->withInput()->withErrors(['username' => 'Akun Anda tidak aktif.'])->with('response', $response);
    //         }

    //         if ($user) {
    //             $device = Agent::device();
    //             $platform = Agent::platform();
    //             $browser = Agent::browser();
                
    //             $userActivity = new UserActivity();
    //             $userActivity->user_id = $user->id;
    //             $userActivity->activity = 'Logged in';
    //             $userActivity->ip_address = $request->ip();
    //             $userActivity->device_info = "$device $platform $browser";
    //             $userActivity->save();
    //             session(['user_id' => $user->id, 'user_role' => $user->role]);

    //             // Mengarahkan pengguna ke URL sebelumnya jika ada
    //             $previousUrl = session()->pull('previous_url', '/user/profile'); // Jika tidak ada URL sebelumnya, arahkan ke halaman utama
    //             return redirect($previousUrl);
    //         } else {
    //             // Kredensial berhasil tetapi status tidak memenuhi syarat
    //             Auth::logout();
    //             $response = [
    //                 'success' => false,
    //                 'title' => 'Gagal',
    //                 'message' => 'Akun Anda belum diverifikasi.'
    //             ];
    //             return back()->withInput()->withErrors(['username' => 'Your account is not verified yet.'])->with('response', $response);
    //         }
    //     } else {
    //         $response = [
    //             'success' => false,
    //             'title' => 'Gagal',
    //             'message' => 'Username atau Password Tidak Ditemukan'
    //         ];
    //         return back()->with('response', $response);
    //     }
    // }

    public function login(Request $request)
    {
        // Ambil hanya field email-username dan password
        $credentials = $request->only('email-username', 'password');

        // Tentukan apakah login menggunakan email atau username
        $loginField = filter_var($credentials['email-username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Cari pengguna berdasarkan email atau username
        $user = User::where($loginField, $credentials['email-username'])->first();
              
        // Jika pengguna tidak ditemukan
        if ($user) {
                $device = Agent::device();
                $platform = Agent::platform();
                $browser = Agent::browser();
                
                $userActivity = new UserActivity();
                $userActivity->user_id = $user->id;
                $userActivity->activity = 'Logged in';
                $userActivity->ip_address = $request->ip();
                $userActivity->device_info = "$device $platform $browser";
                $userActivity->save();
        } else {
            return redirect()->back()->with([
                'title' => 'Login Gagal!',
                'error' => 'Username atau email tidak ditemukan.',
            ]);
        }

        // Jika email belum diverifikasi
        // if (!$user->email_verified_at) {
        //     return redirect()->back()->with([
        //         'title' => 'Verifikasi Diperlukan',
        //         'error' => 'Email Anda belum diverifikasi.',
        //     ]);
        // }   

        // Auth attempt untuk login
        if (!Auth::attempt([$loginField => $credentials['email-username'], 'password' => $credentials['password']])) {
            return redirect()->back()->with([
                'title' => 'Login Gagal!',
                'error' => 'Kredensial salah.',
            ]);
        }
        // dd('Login berhasil dengan Auth::login', session()->all(), Auth::user());
        // Ambil URL tujuan awal atau default
        $intendedUrl = session('url.intended', route('user.profile.account'));

        // Redirect ke URL tujuan
        return redirect($intendedUrl)->with([
            'title' => 'Sukses!',
            'success' => 'Login berhasil!',
        ]);
    }



    public function showRegisForm()
    {                
        $data = [
            'title' => 'Register', // Judul halaman
            'subtitle' => 'Portal Atjeh Mediatama Indonesia', // Judul halaman            
        ];

        return view('Konten.Auth.register', $data);
    }

    // public function register(Request $request)
    // {
    //     try {
    //         // Validasi input
    //         $request->validate([
    //             'username' => 'required|string|max:255',
    //             'email' => 'required|string|email|max:255|unique:users',
    //             'password' => 'required|string|min:6',
    //             'token' => 'required|string',
    //             'terms' => 'accepted',
    //         ]);

    //         // Lakukan pengecekan user_key menggunakan HTTP Client Laravel
    //         $response = Http::post('https://ariefraihandi.biz.id/api/check-user-key', [
    //             'user_key' => $request->input('token'),
    //         ]);
    //         $responseData = $response->json();

    //         // Periksa apakah request ke API berhasil
    //         if ($response->successful() && $responseData['message'] === 'User key is valid') {
        
    //             $existingInstansi = Instansi::where('token', $request->input('token'))->first();
    
    //             if ($existingInstansi) {
    //                 // Token already exists, display an error message
    //                 $response = [
    //                     'success' => false,
    //                     'title' => 'Gagal',
    //                     'message' => 'Token is already registered. Contact Developer.',
    //                 ];
    //                 return back()->with('response', $response);
    //             }
                
    //             $instansi = new Instansi();
    //             $instansi->name = 'default';
    //             $instansi->short_name = 'default';
    //             $instansi->long_name = 'default';
    //             $instansi->alamat = 'default';
    //             $instansi->email = 'default';
    //             $instansi->wa = 'default';
    //             $instansi->logo = 'default.webp';
    //             $instansi->kop_surat = 'default.webp';
    //             $instansi->token = $request->input('token');
    //             $instansi->zip_code = 'default';
    //             $instansi->country = 'default';
    //             $instansi->phone_number = 'default';
    //             $instansi->website = 'default';
    //             $instansi->description = 'default';
    //             $instansi->save();

    //             $admin = new User();
    //             $admin->name = 'Administrator';
    //             $admin->username = $request->input('username');
    //             $admin->email = $request->input('email');
    //             $admin->role = 1;
    //             $admin->wa = 'default';
    //             $admin->token = $request->input('token');
    //             $admin->image = 'default.webp';
    //             $admin->password = bcrypt($request->input('password'));
    //             $admin->save();

    //             $response = [
    //                 'success' => true,
    //                 'title' => 'Berhasil',
    //                 'message' => 'Pendaftaran berhasil. Silakan login.',
    //             ];
    
    //             // Redirect to the login page with SweetAlert response
    //             return redirect()->route('login')->with('response', $response);
    //         } else {
    //             // Set error message
    //             $response = [
    //                 'success' => false,
    //                 'title' => 'Gagal',
    //                 'message' => 'Invalid Token. Registration failed. Hubungi Developer',
    //             ];
    
    //             // Redirect back to the registration page with SweetAlert response
    //             return back()->with('response', $response);
    //         }
    //     } catch (\Exception $e) {
    //         // Log the error
    //         \Log::error($e->getMessage());
    
    //         // Set error message
    //         $response = [
    //             'success' => false,
    //             'title' => 'Gagal',
    //             'message' => 'Terjadi kesalahan. Hubungi Developer',
    //         ];
    
    //         // Redirect back to the registration page with SweetAlert response
    //         return back()->with('response', $response);
    //     }
    // }

    public function register(Request $request)
    {
        // Validasi form
        $request->validate([
            'username' => 'required|unique:users,username|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'terms' => 'required|accepted',
        ]);

        // Memulai transaksi
        DB::beginTransaction();

        try {
            // Menyimpan user ke tabel users
            $user = User::create([
                'username' => $request->input('username'),
                'email' => $request->input('email'),
                'password' => Hash::make($request->input('password')),
                'whatsapp' => $request->input('whatsapp', 'Not Provided'),
                'role_id' => $request->input('role_id', 2), // Default role_id 2            
                'status' => $request->input('status', 'active'), // Default status
                'jabatan' => $request->input('jabatan', 'Staff'), // Default jabatan
                'rekening' => $request->input('rekening', 'Not Provided'),
                'masa_kerja' => $request->input('masa_kerja', 0),
                'address' => $request->input('address', 'Not Provided'),
                'salary' => $request->input('salary', 0),
                'date_of_birth' => $request->input('date_of_birth', '1990-01-01'),
            ]);

            // Menyimpan detail user ke tabel user_details
            UserDetail::create([
                'user_id' => $user->id,
                'birthdate' => $request->input('birthdate', '1990-01-01'), // Default birthdate
                'address' => $request->input('address', 'Not Provided'),
                'gender' => $request->input('gender', 'male'),
                'highest_education' => $request->input('highest_education', 'Not Provided'),
                'selected_fields' => $request->input('selected_fields', 'Not Provided'),
                'image' => $request->input('image', 'default.jpg'), // Default image
            ]);

            // Commit transaksi jika berhasil
            DB::commit();

            // Response untuk SweetAlert
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Pendaftaran berhasil. Silakan login.',
            ];

            // Redirect ke halaman login dengan response SweetAlert
            return redirect()->route('login')->with('response', $response);

        } catch (\Exception $e) {
            // Rollback transaksi jika terjadi error
            DB::rollBack();

            // Tangkap pesan error yang lebih spesifik
            $errorMessage = $e->getMessage();  // Dapatkan pesan error yang lebih spesifik dari exception

            // Response untuk SweetAlert (gagal)
            $response = [
                'success' => false,
                'title' => 'Gagal',
                'message' => 'Pendaftaran gagal. Penyebab: ' . $errorMessage,
            ];

            // Redirect kembali ke form dengan response error
            return redirect()->back()->with('response', $response);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Clear the session data
        $request->session()->flush();
        $request->session()->regenerate();

        // Sweet Alert dengan pesan logout sukses
        $response = [
            'success' => true,
            'title' => 'Berhasil Logout',
            'message' => 'Anda telah berhasil logout. Sampai jumpa lagi!',
        ];
        return redirect()->route('login')->with('response', $response);       
    }

}
