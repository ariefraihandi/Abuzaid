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
