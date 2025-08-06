<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\MenuSub;
use App\Models\MenuSubChild;

class SidebarMiddleware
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
        // Periksa apakah sesi memiliki role_id
        if ($request->session()->has('role_id')) {
            $role = $request->session()->get('role_id');

            // Tambahkan userRole ke request
            $request->merge(['userRole' => $role]);

            // Ambil akses menu berdasarkan role
            $accessMenus = AccessMenu::where('role_id', $role)
                ->with(['menu', 'accessSubs.accessSubChildren'])
                ->get();

            $request->attributes->set('accessMenus', $accessMenus);

            // Dapatkan route saat ini
            $currentRouteName = $request->route()->getName();

            // Cari child submenu berdasarkan URL route
            $childMenuSub = MenuSubChild::where('url', $currentRouteName)->first();

            if ($childMenuSub) {
                // Periksa akses langsung ke child submenu untuk role pengguna
                $accessSubChild = AccessSubChild::where('role_id', $role)
                    ->where('childsubmenu_id', $childMenuSub->id)
                    ->first();

                if ($accessSubChild) {
                    $request->attributes->set('authorized', true);
                    return $next($request);
                }
            } else {
                // Jika tidak ada child submenu, periksa akses di MenuSub
                $menuSub = MenuSub::where('url', $currentRouteName)->first();

                if ($menuSub) {
                    $accessSub = AccessSub::where('role_id', $role)
                        ->where('submenu_id', $menuSub->id)
                        ->first();

                    if ($accessSub) {
                        $request->attributes->set('authorized', true);
                        return $next($request);
                    }
                }
            }
        } else {
            return redirect()->route('login.view');
        }

        // Respon jika tidak memiliki akses
        $response = [
            'success' => false,
            'title' => 'Not Authorized',
            'message' => 'Anda tidak memiliki akses ke halaman ini',
        ];

        // return redirect()->route('user.profile.account')->with([
        return redirect()->route('user.profile.account')->with([
            'success' => $response['message'], // Pesan sukses untuk SweetAlert
            'title' => $response['title'],    // Judul untuk SweetAlert
        ]);
    }
}
