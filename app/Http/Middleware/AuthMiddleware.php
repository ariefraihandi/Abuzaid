<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {

        // dd('Session Middleware:', session()->all(), session()->getId(), Auth::check(), Auth::user());

        // Periksa apakah pengguna sudah diautentikasi
        if (Auth::check()) {
            $user = Auth::user();
 
            // Set session dengan role pengguna
            $request->session()->put('role_id', $user->role_id);
            $request->session()->put('user_id', $user->id);

            return $next($request);
        }

        

        // Simpan URL tujuan ke sesi jika pengguna belum diautentikasi
        $request->session()->put('url.intended', $request->fullUrl());

        // Respons untuk pengguna yang tidak diautentikasi
        $response = [
            'error' => 'Anda perlu login untuk mengakses halaman ini.',
            'title' => 'Tidak Diizinkan',
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'title' => $response['title'],
                'message' => $response['error'],
            ], 401);
        }

        return redirect()->route('login.view')->with($response);
    }
}
