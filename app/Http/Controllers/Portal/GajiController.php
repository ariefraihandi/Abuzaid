<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;

use App\Models\FinancialTransaction;
use Carbon\Carbon;

class GajiController extends Controller
{
    //View
        public function showKaryawanEditForGaji(Request $request)
        {
            //System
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
                $users              = User::all();
            //!System

            
        $bulanLalu                      = Carbon::now()->subMonth()->format('n');
        $bulanIni                       = date('n');
        $tahunIni                       = date('Y');

            $referenceNumberToCheck         = 'BYRGJ' . sprintf('%02d', $bulanLalu) . $tahunIni;
            $checkGajiBulanLalu             = DB::table('financial_transactions')
                                            ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
                                            ->exists();
    
             $userActive                    = User::where('status', '!=', 0)->get(['id', 'name', 'salary', 'status', 'masa_kerja']);
             $totalGaji                     = 0;

            if (!$checkGajiBulanLalu) {
                $currentMonth               = Carbon::now()->locale('id')->subMonth()->translatedFormat('F, Y');
                $month                      = Carbon::now()->subMonth()->format('Y-m');
                $periode                    = Carbon::now()->subMonth()->format('m');
                $gajiSudahDibayar           = false;
            } else {
                $referenceNumberToCheck     = 'BYRGJ' . sprintf('%02d', $bulanIni) . $tahunIni;
                $checkGajiBulanIni          = DB::table('financial_transactions')
                                            ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
                                            ->exists();
    
                $currentMonth               = Carbon::now()->locale('id')->translatedFormat('F, Y');
                $month                      = Carbon::now()->format('Y-m');
                $periode                    = Carbon::now()->format('m');
    
                if ($checkGajiBulanIni) {
                    $gajiSudahDibayar = true; // Kedua bulan sudah dibayar
                } else {
                    $gajiSudahDibayar = false; // Bulan lalu sudah dibayar, tetapi bulan ini belum dibayar
                }
            }

            $referenceNumberToCheck         = 'BYRGJ' . sprintf('%02d', $bulanLalu) . $tahunIni;
        $checkGajiBulanLalu             = DB::table('financial_transactions')
                                        ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
                                        ->exists();

         $userActive                    = User::where('status', '!=', 0)->get(['id', 'name', 'salary', 'status', 'masa_kerja']);
         $totalGaji                     = 0;


        foreach ($userActive as $u) {
            $totalAmbilan   = FinancialTransaction::where('source_receiver', 'Ambilan')
                            ->where('reference_number', 'LIKE', 'ab' . $u->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$month])
                            ->sum('transaction_amount');

            $totalBonus     = FinancialTransaction::where('source_receiver', 'Bonus')
                            ->where('reference_number', 'LIKE', 'bs' . $u->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$month])
                            ->sum('transaction_amount');

        
            $u->totalAmbilan = $totalAmbilan;
            $u->totalBonus = $totalBonus;

            if ($u->status == 2) {
                $totalGaji += ($u->salary * $u->masa_kerja - $totalAmbilan + $totalBonus);
            } else {
                $totalGaji += ($u->salary - $totalAmbilan + $totalBonus);
            }
        }

            $additionalData = [
                'title'                     => 'Gaji',
                'subtitle'                  => 'Daftar Gaji',
                'user'                      => $user,
                'users'                     => $users,
                'role'                      => $roleData,
                'menus'                     => $menus,
                'subMenus'                  => $subMenus,
                'childSubMenus'             => $childSubMenus,      
                
                'currentMonth'              => $currentMonth,
                'gajiSudahDibayar'              => $gajiSudahDibayar,
                'userActive'              => $userActive,
                'periode'                   => $periode,
                'totalGaji'                   => $totalGaji,
            ];
            
            return view('Konten/Keuangan/editListGaji', $additionalData);
        } 
    //!View
}
