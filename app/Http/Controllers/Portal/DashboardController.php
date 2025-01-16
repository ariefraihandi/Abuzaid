<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Models\Invoice;
use App\Models\FinancialTransaction;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\Dashboard;
use Carbon\Carbon;


class DashboardController extends Controller
{
    public function showPortalPage(Request $request)
    {
        //Syistem
            //Check Access
                $requestedUrl   = $request->path();      
                $urlParts       = explode('/', $requestedUrl);
                $urlPart        = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub        = MenuSub::where('url', $urlPart)->first();
                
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
        
            $accessMenus    = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');

            $menus              = Menu::whereIn('id', $accessMenus)->get();
            $subMenus           = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus      = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData           = UserRole::where('id', $user->role)->first();

            $starting           = Carbon::createFromDate(2023, 12, 1);
            $bulan              = Carbon::now()->locale('id')->monthName;        
            $bulanLalu          = Carbon::now()->subMonth()->locale('id')->monthName;
            $duaBulanLalu       = Carbon::now()->subMonths(2)->locale('id')->monthName;
            $startingYear       = Carbon::now()->startOfYear();
            $startingLastYear   = Carbon::now()->subYear()->startOfYear();
            $endingLastYear     = Carbon::now()->subYear()->endOfYear();
            $endingYear         = Carbon::now()->endOfYear();
            $startingLastYear   = Carbon::now()->startOfYear()->subYear();
            $endingLastYear     = Carbon::now()->endOfYear()->subYear();
            $startingMonth      = Carbon::now()->startOfMonth();
            $endMonth           = Carbon::now()->endOfMonth();
            $startPastMonth     = $startingMonth->copy()->subMonth()->startOfMonth();
            $endPastMonth       = $startPastMonth->copy()->endOfMonth();      
            $startTwoMonth      = $startingMonth->copy()->subMonths(2)->startOfMonth();
            $endTwoMonth        = $startTwoMonth->copy()->endOfMonth();           
            $currentYear        = Carbon::now()->year;
            $lastYear           = Carbon::now()->subYear()->year;
            
            $startWeek1         = $startingMonth->copy()->startOfWeek();
            $endWeek1           = $startingMonth->copy()->startOfWeek()->addDays(6);    
            $startWeek2         = $startWeek1->copy()->addWeek();
            $endWeek2           = $startWeek2->copy()->addDays(6);
            $startWeek3         = $startWeek2->copy()->addWeek();
            $endWeek3           = $startWeek3->copy()->addDays(6);
            $startWeek4         = $startWeek3->copy()->addWeek();
            $endWeek4           = $startWeek4->copy()->addDays(6);            
            
            $startPaWeek1       = $startPastMonth->copy()->startOfWeek();
            $endPaWeek1         = $startPastMonth->copy()->startOfWeek()->addDays(6);    
            $startPaWeek2       = $startPaWeek1->copy()->addWeek();
            $endPaWeek2         = $startPaWeek2->copy()->addDays(6);
            $startPaWeek3       = $startPaWeek2->copy()->addWeek();
            $endPaWeek3         = $startPaWeek3->copy()->addDays(6);
            $startPaWeek4       = $startPaWeek3->copy()->addWeek();
            $endPaWeek4         = $startPaWeek4->copy()->addDays(6);   
            
            
            //Date Configuration
                $yearStart          = $startingYear->toDateString();
                $today              = Carbon::now();
                $yesterday          = $today->copy()->subDay();
                
                //Mingguan
                    $seninDate      = $today->copy()->startOfWeek();
                    $selasaDate     = $seninDate->copy()->addDay();
                    $rabuDate       = $seninDate->copy()->addDays(2);
                    $kamisDate      = $seninDate->copy()->addDays(3);
                    $jumatDate      = $seninDate->copy()->addDays(4);
                    $sabtuDate      = $seninDate->copy()->addDays(5);
                    $startLast      = $seninDate->copy()->subWeek();
                    $endLast        = $sabtuDate->copy()->subWeek();
                //!Mingguan
    
                // Bulanan
                    $janStartDateYear       = Carbon::create($currentYear, 1, 1)->toDateString();
                    $janEndDateYear         = Carbon::create($currentYear, 1, 1)->endOfMonth()->toDateString();
    
                    $janStartDateLastYear   = Carbon::create($lastYear, 1, 1)->toDateString();
                    $janEndDateLastYear     = Carbon::create($lastYear, 1, 1)->endOfMonth()->toDateString();
                
                    $febStartDateYear       = Carbon::create($currentYear, 2, 1)->toDateString();
                    $febEndDateYear         = Carbon::create($currentYear, 2, 1)->endOfMonth()->toDateString();
    
                    $febStartDateLastYear   = Carbon::create($lastYear, 2, 1)->toDateString();
                    $febEndDateLastYear     = Carbon::create($lastYear, 2, 1)->endOfMonth()->toDateString();
    
                    $marStartDateYear       = Carbon::create($currentYear, 3, 1)->toDateString();
                    $marEndDateYear         = Carbon::create($currentYear, 3, 1)->endOfMonth()->toDateString();
    
                    $marStartDateLastYear   = Carbon::create($lastYear, 3, 1)->toDateString();
                    $marEndDateLastYear     = Carbon::create($lastYear, 3, 1)->endOfMonth()->toDateString();
    
                    $aprStartDateYear       = Carbon::create($currentYear, 4, 1)->toDateString();
                    $aprEndDateYear         = Carbon::create($currentYear, 4, 1)->endOfMonth()->toDateString();
    
                    $aprStartDateLastYear   = Carbon::create($lastYear, 4, 1)->toDateString();
                    $aprEndDateLastYear     = Carbon::create($lastYear, 4, 1)->endOfMonth()->toDateString();
    
                    $mayStartDateYear       = Carbon::create($currentYear, 5, 1)->toDateString();
                    $mayEndDateYear         = Carbon::create($currentYear, 5, 1)->endOfMonth()->toDateString();
    
                    $mayStartDateLastYear   = Carbon::create($lastYear, 5, 1)->toDateString();
                    $mayEndDateLastYear     = Carbon::create($lastYear, 5, 1)->endOfMonth()->toDateString();
    
                    $junStartDateYear       = Carbon::create($currentYear, 6, 1)->toDateString();
                    $junEndDateYear         = Carbon::create($currentYear, 6, 1)->endOfMonth()->toDateString();
    
                    $junStartDateLastYear   = Carbon::create($lastYear, 6, 1)->toDateString();
                    $junEndDateLastYear     = Carbon::create($lastYear, 6, 1)->endOfMonth()->toDateString();
    
                    $julStartDateYear       = Carbon::create($currentYear, 7, 1)->toDateString();
                    $julEndDateYear         = Carbon::create($currentYear, 7, 1)->endOfMonth()->toDateString();
    
                    $julStartDateLastYear   = Carbon::create($lastYear, 7, 1)->toDateString();
                    $julEndDateLastYear     = Carbon::create($lastYear, 7, 1)->endOfMonth()->toDateString();
    
                    $augStartDateYear       = Carbon::create($currentYear, 8, 1)->toDateString();
                    $augEndDateYear         = Carbon::create($currentYear, 8, 1)->endOfMonth()->toDateString();
    
                    $augStartDateLastYear   = Carbon::create($lastYear, 8, 1)->toDateString();
                    $augEndDateLastYear     = Carbon::create($lastYear, 8, 1)->endOfMonth()->toDateString();
    
                    $sepStartDateYear       = Carbon::create($currentYear, 9, 1)->toDateString();
                    $sepEndDateYear         = Carbon::create($currentYear, 9, 1)->endOfMonth()->toDateString();
    
                    $sepStartDateLastYear   = Carbon::create($lastYear, 9, 1)->toDateString();
                    $sepEndDateLastYear     = Carbon::create($lastYear, 9, 1)->endOfMonth()->toDateString();
    
                    $octStartDateYear       = Carbon::create($currentYear, 10, 1)->toDateString();
                    $octEndDateYear         = Carbon::create($currentYear, 10, 1)->endOfMonth()->toDateString();
    
                    $octStartDateLastYear   = Carbon::create($lastYear, 10, 1)->toDateString();
                    $octEndDateLastYear     = Carbon::create($lastYear, 10, 1)->endOfMonth()->toDateString();
    
                    $novStartDateYear       = Carbon::create($currentYear, 11, 1)->toDateString();
                    $novEndDateYear         = Carbon::create($currentYear, 11, 1)->endOfMonth()->toDateString();
    
                    $novStartDateLastYear   = Carbon::create($lastYear, 11, 1)->toDateString();
                    $novEndDateLastYear     = Carbon::create($lastYear, 11, 1)->endOfMonth()->toDateString();
    
                    $decStartDateYear       = Carbon::create($currentYear, 12, 1)->toDateString();
                    $decEndDateYear         = Carbon::create($currentYear, 12, 1)->endOfMonth()->toDateString();
    
                    $decStartDateLastYear   = Carbon::create($lastYear, 12, 1)->toDateString();
                    $decEndDateLastYear     = Carbon::create($lastYear, 12, 1)->endOfMonth()->toDateString();

                    $janStartDateLastYear = Carbon::create($currentYear - 1, 1, 1)->toDateString();
                    $janEndDateLastYear = Carbon::create($currentYear - 1, 1, 1)->endOfMonth()->toDateString();

                    $febStartDateLastYear = Carbon::create($currentYear - 1, 2, 1)->toDateString();
                    $febEndDateLastYear = Carbon::create($currentYear - 1, 2, 1)->endOfMonth()->toDateString();

                    $marStartDateLastYear = Carbon::create($currentYear - 1, 3, 1)->toDateString();
                    $marEndDateLastYear = Carbon::create($currentYear - 1, 3, 1)->endOfMonth()->toDateString();

                    $aprStartDateLastYear = Carbon::create($currentYear - 1, 4, 1)->toDateString();
                    $aprEndDateLastYear = Carbon::create($currentYear - 1, 4, 1)->endOfMonth()->toDateString();

                    $mayStartDateLastYear = Carbon::create($currentYear - 1, 5, 1)->toDateString();
                    $mayEndDateLastYear = Carbon::create($currentYear - 1, 5, 1)->endOfMonth()->toDateString();

                    $junStartDateLastYear = Carbon::create($currentYear - 1, 6, 1)->toDateString();
                    $junEndDateLastYear = Carbon::create($currentYear - 1, 6, 1)->endOfMonth()->toDateString();

                    $julStartDateLastYear = Carbon::create($currentYear - 1, 7, 1)->toDateString();
                    $julEndDateLastYear = Carbon::create($currentYear - 1, 7, 1)->endOfMonth()->toDateString();

                    $augStartDateLastYear = Carbon::create($currentYear - 1, 8, 1)->toDateString();
                    $augEndDateLastYear = Carbon::create($currentYear - 1, 8, 1)->endOfMonth()->toDateString();

                    $sepStartDateLastYear = Carbon::create($currentYear - 1, 9, 1)->toDateString();
                    $sepEndDateLastYear = Carbon::create($currentYear - 1, 9, 1)->endOfMonth()->toDateString();

                    $octStartDateLastYear = Carbon::create($currentYear - 1, 10, 1)->toDateString();
                    $octEndDateLastYear = Carbon::create($currentYear - 1, 10, 1)->endOfMonth()->toDateString();

                    $novStartDateLastYear = Carbon::create($currentYear - 1, 11, 1)->toDateString();
                    $novEndDateLastYear = Carbon::create($currentYear - 1, 11, 1)->endOfMonth()->toDateString();

                    $decStartDateLastYear = Carbon::create($currentYear - 1, 12, 1)->toDateString();
                    $decEndDateLastYear = Carbon::create($currentYear - 1, 12, 1)->endOfMonth()->toDateString();
                //!Bulanan
            //!Date Configuration           
        //!Syistem        
        
        //Mingguan
            //Income
                $incomeWeek1    = FinancialTransaction::getIncomeRangeAmount($startWeek1, $endWeek1);
                $incomeWeek2    = FinancialTransaction::getIncomeRangeAmount($startWeek2, $endWeek2);
                $incomeWeek3    = FinancialTransaction::getIncomeRangeAmount($startWeek3, $endWeek3);
                $incomeWeek4    = FinancialTransaction::getIncomeRangeAmount($startWeek4, $endWeek4);
                
                $incomeWeekly   = FinancialTransaction::getIncomeRangeAmount($seninDate, $sabtuDate);
                $incomelastWeek = FinancialTransaction::getIncomeRangeAmount($startLast, $endLast);
                
                $incPastWeek1   = FinancialTransaction::getIncomeRangeAmount($startPaWeek1, $endPaWeek1);
                $incPastWeek2   = FinancialTransaction::getIncomeRangeAmount($startPaWeek2, $endPaWeek2);
                $incPastWeek3   = FinancialTransaction::getIncomeRangeAmount($startPaWeek3, $endPaWeek3);
                $incPastWeek4   = FinancialTransaction::getIncomeRangeAmount($startPaWeek4, $endPaWeek4);
            //!Income
            //Outcome
                $outcomeWeek1   = FinancialTransaction::getOutTransAmountByRange($startWeek1, $endWeek1);  
                $outcomeWeek2   = FinancialTransaction::getOutTransAmountByRange($startWeek2, $endWeek2);  
                $outcomeWeek3   = FinancialTransaction::getOutTransAmountByRange($startWeek3, $endWeek3);  
                $outcomeWeek4   = FinancialTransaction::getOutTransAmountByRange($startWeek4, $endWeek4);  
                
                $outPastWeek1   = FinancialTransaction::getOutTransAmountByRange($startPaWeek1, $endPaWeek1);  
                $outPastWeek2   = FinancialTransaction::getOutTransAmountByRange($startPaWeek2, $endPaWeek2);  
                $outPastWeek3   = FinancialTransaction::getOutTransAmountByRange($startPaWeek3, $endPaWeek3);  
                $outPastWeek4   = FinancialTransaction::getOutTransAmountByRange($startPaWeek4, $endPaWeek4);  
            //!Outcome
            //Margin
                $marginWeek1    = $incomeWeek1-$outcomeWeek1;
                $marginWeek2    = $incomeWeek2-$outcomeWeek2;
                $marginWeek3    = $incomeWeek3-$outcomeWeek3;
                $marginWeek4    = $incomeWeek4-$outcomeWeek4;
                
                $margPastWeek1  = $incPastWeek1-$outPastWeek1;
                $margPastWeek2  = $incPastWeek2-$outPastWeek2;
                $margPastWeek3  = $incPastWeek3-$outPastWeek3;
                $margPastWeek4  = $incPastWeek4-$outPastWeek4;
            //!Margin
            $incomeTotal        = FinancialTransaction::getTransactionAmount($today);
            $incomeTotalYes     = FinancialTransaction::getTransactionAmount($yesterday);
            $totIncomeSen       = FinancialTransaction::getTransactionAmount($seninDate);
            $totIncomeSel       = FinancialTransaction::getTransactionAmount($selasaDate);
            $totIncomeRab       = FinancialTransaction::getTransactionAmount($rabuDate);
            $totIncomeKam       = FinancialTransaction::getTransactionAmount($kamisDate);
            $totIncomeJum       = FinancialTransaction::getTransactionAmount($jumatDate);
            $totIncomeSab       = FinancialTransaction::getTransactionAmount($sabtuDate);

            $outcomeTotal       = FinancialTransaction::getOutTransactionAmount($today);
            $outcomeTotalYes    = FinancialTransaction::getOutTransactionAmount($yesterday);
            $totOutcomeSen      = FinancialTransaction::getOutTransactionAmount($seninDate);
            $totOutcomeSel      = FinancialTransaction::getOutTransactionAmount($selasaDate);
            $totOutcomeRab      = FinancialTransaction::getOutTransactionAmount($rabuDate);
            $totOutcomeKam      = FinancialTransaction::getOutTransactionAmount($kamisDate);
            $totOutcomeJum      = FinancialTransaction::getOutTransactionAmount($jumatDate);
            $totOutcomeSab      = FinancialTransaction::getOutTransactionAmount($sabtuDate);
            $outcomeWeekly      = FinancialTransaction::getOutTransAmountByRange($seninDate, $sabtuDate);
            $outcomelastWeek    = FinancialTransaction::getOutTransAmountByRange($startLast, $endLast);        
        //!Mingguan
        
        //Bulanan
            //Money
                $incomeThisMonth    = FinancialTransaction::getIncomeRangeAmount($startingMonth, $today);
                $incomeLastMonth    = FinancialTransaction::getIncomeRangeAmount($startPastMonth, $endPastMonth);
                $incomeTwoMonth     = FinancialTransaction::getIncomeRangeAmount($startTwoMonth, $endTwoMonth);
                $totalInvPaid       = Invoice::getInvPaid($startingMonth, $today);               
                $totalInvMouthly    = Invoice::getInv($startingMonth, $today)->sum('total_amount');
                $totalInvLastMouth  = Invoice::getInv($startPastMonth, $endPastMonth)->sum('total_amount');
                $totalBonMonthly    = Invoice::getBon($startingMonth, $today);
                $setorKasMonthly    = FinancialTransaction::getSetorKasAmountByRange($startingMonth, $today);        
                $setorKasLastMonth  = FinancialTransaction::getSetorKasAmountByRange($startPastMonth, $endPastMonth);     
                $topUpMonthly       = FinancialTransaction::getTopUpAmountByRange($startingMonth, $today);           
                $topUpLastMonth     = FinancialTransaction::getTopUpAmountByRange($startPastMonth, $endPastMonth);  
                
                $outcomeMountly     = FinancialTransaction::getOutTransAmountByRange($startingMonth, $today);  
                $outcomeLastMount   = FinancialTransaction::getOutTransAmountByRange($startPastMonth, $endPastMonth);  
                $marginMonthly      = $incomeThisMonth-$outcomeMountly;
                $marginLastMonth    = $incomeLastMonth-$outcomeLastMount;
                $operationalThisMo  = $outcomeMountly-$topUpMonthly;
                $operationalLastMo  = $outcomeLastMount-$topUpLastMonth;
            //!Money
            //Count
                $countInvJan = Invoice::getInv($janStartDateYear, $janEndDateYear)->count();
                $countInvFeb = Invoice::getInv($febStartDateYear, $febEndDateYear)->count();
                $countInvMar = Invoice::getInv($marStartDateYear, $marEndDateYear)->count();
                $countInvApr = Invoice::getInv($aprStartDateYear, $aprEndDateYear)->count();
                $countInvMay = Invoice::getInv($mayStartDateYear, $mayEndDateYear)->count();
                $countInvJun = Invoice::getInv($junStartDateYear, $junEndDateYear)->count();
                $countInvJul = Invoice::getInv($julStartDateYear, $julEndDateYear)->count();
                $countInvAug = Invoice::getInv($augStartDateYear, $augEndDateYear)->count();
                $countInvSep = Invoice::getInv($sepStartDateYear, $sepEndDateYear)->count();
                $countInvOct = Invoice::getInv($octStartDateYear, $octEndDateYear)->count();
                $countInvNov = Invoice::getInv($novStartDateYear, $novEndDateYear)->count();
                $countInvDec = Invoice::getInv($decStartDateYear, $decEndDateYear)->count();  
                
                $countInvLastJan = Invoice::getInv($janStartDateLastYear, $janEndDateLastYear)->count();
                $countInvLastFeb = Invoice::getInv($febStartDateLastYear, $febEndDateLastYear)->count();
                $countInvLastMar = Invoice::getInv($marStartDateLastYear, $marEndDateLastYear)->count();
                $countInvLastApr = Invoice::getInv($aprStartDateLastYear, $aprEndDateLastYear)->count();
                $countInvLastMay = Invoice::getInv($mayStartDateLastYear, $mayEndDateLastYear)->count();
                $countInvLastJun = Invoice::getInv($junStartDateLastYear, $junEndDateLastYear)->count();
                $countInvLastJul = Invoice::getInv($julStartDateLastYear, $julEndDateLastYear)->count();
                $countInvLastAug = Invoice::getInv($augStartDateLastYear, $augEndDateLastYear)->count();
                $countInvLastSep = Invoice::getInv($sepStartDateLastYear, $sepEndDateLastYear)->count();
                $countInvLastOct = Invoice::getInv($octStartDateLastYear, $octEndDateLastYear)->count();
                $countInvLastNov = Invoice::getInv($novStartDateLastYear, $novEndDateLastYear)->count();
                $countInvLastDec = Invoice::getInv($decStartDateLastYear, $decEndDateLastYear)->count();
            //!Count
            //Monthly Income
                $incomeJanYear      = FinancialTransaction::getMarginByRange($janStartDateYear, $janEndDateYear);
                $incomeJanLastYear  = FinancialTransaction::getMarginByRange($janStartDateLastYear, $janEndDateLastYear);
                $incomeFebYear      = FinancialTransaction::getMarginByRange($febStartDateYear, $febEndDateYear);
                $incomeFebLastYear  = FinancialTransaction::getMarginByRange($febStartDateLastYear, $febEndDateLastYear);
                $incomeMarYear      = FinancialTransaction::getMarginByRange($marStartDateYear, $marEndDateYear);
                $incomeMarLastYear  = FinancialTransaction::getMarginByRange($marStartDateLastYear, $marEndDateLastYear);
                $incomeAprYear      = FinancialTransaction::getMarginByRange($aprStartDateYear, $aprEndDateYear);
                $incomeAprLastYear  = FinancialTransaction::getMarginByRange($aprStartDateLastYear, $aprEndDateLastYear);
                $incomeMayYear      = FinancialTransaction::getMarginByRange($mayStartDateYear, $mayEndDateYear);
                $incomeMayLastYear  = FinancialTransaction::getMarginByRange($mayStartDateLastYear, $mayEndDateLastYear);
                $incomeJunYear      = FinancialTransaction::getMarginByRange($junStartDateYear, $junEndDateYear);
                $incomeJunLastYear  = FinancialTransaction::getMarginByRange($junStartDateLastYear, $junEndDateLastYear);
                $incomeJulYear      = FinancialTransaction::getMarginByRange($julStartDateYear, $julEndDateYear);
                $incomeJulLastYear  = FinancialTransaction::getMarginByRange($julStartDateLastYear, $julEndDateLastYear);
                $incomeAugYear      = FinancialTransaction::getMarginByRange($augStartDateYear, $augEndDateYear);
                $incomeAugLastYear  = FinancialTransaction::getMarginByRange($augStartDateLastYear, $augEndDateLastYear);
                $incomeSepYear      = FinancialTransaction::getMarginByRange($sepStartDateYear, $sepEndDateYear);
                $incomeSepLastYear  = FinancialTransaction::getMarginByRange($sepStartDateLastYear, $sepEndDateLastYear);
                $incomeOctYear      = FinancialTransaction::getMarginByRange($octStartDateYear, $octEndDateYear);
                $incomeOctLastYear  = FinancialTransaction::getMarginByRange($octStartDateLastYear, $octEndDateLastYear);
                $incomeNovYear      = FinancialTransaction::getMarginByRange($novStartDateYear, $novEndDateYear);
                $incomeNovLastYear  = FinancialTransaction::getMarginByRange($novStartDateLastYear, $novEndDateLastYear);
                $incomeDecYear      = FinancialTransaction::getMarginByRange($decStartDateYear, $decEndDateYear);
                $incomeDecLastYear  = FinancialTransaction::getMarginByRange($decStartDateLastYear, $decEndDateLastYear);
            //!Monthly Income
            //Average
                $totalIncomeYear = $incomeJanYear +
                $incomeFebYear +
                $incomeMarYear +
                $incomeAprYear +
                $incomeMayYear +
                $incomeJunYear +
                $incomeJulYear +
                $incomeAugYear +
                $incomeSepYear +
                $incomeOctYear +
                $incomeNovYear +
                $incomeDecYear;

                // Hitung total pendapatan dari Januari hingga bulan sekarang
                $totalIncomeTillNow = 0;
                $currentMonth = Carbon::now()->month;
                switch ($currentMonth) {
                case 1:
                $totalIncomeTillNow = $incomeJanYear;
                break;
                case 2:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear;
                break;
                case 3:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear;
                break;
                case 4:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear;
                break;
                case 5:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear;
                break;
                case 6:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear;
                break;
                case 7:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear;
                break;
                case 8:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear + $incomeAugYear;
                break;
                case 9:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear + $incomeAugYear + $incomeSepYear;
                break;
                case 10:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear + $incomeAugYear + $incomeSepYear + $incomeOctYear;
                break;
                case 11:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear + $incomeAugYear + $incomeSepYear + $incomeOctYear + $incomeNovYear;
                break;
                case 12:
                $totalIncomeTillNow = $incomeJanYear + $incomeFebYear + $incomeMarYear + $incomeAprYear + $incomeMayYear + $incomeJunYear + $incomeJulYear + $incomeAugYear + $incomeSepYear + $incomeOctYear + $incomeNovYear + $incomeDecYear;
                break;
                }

                // Hitung rata-rata pendapatan sampai sekarang
                $averageIncomeTillNow = $totalIncomeTillNow / $currentMonth;

              
                $totalIncomeLastYear = 
                $incomeJanLastYear +
                $incomeFebLastYear +
                $incomeMarLastYear +
                $incomeAprLastYear +
                $incomeMayLastYear +
                $incomeJunLastYear +
                $incomeJulLastYear +
                $incomeAugLastYear +
                $incomeSepLastYear +
                $incomeOctLastYear +
                $incomeNovLastYear +
                $incomeDecLastYear;

            // Hitung rata-rata pendapatan untuk tahun lalu
            $averageIncomeLastYear = $totalIncomeLastYear / 12;
                           
            //Average
        //!Bulanan

        //Tahunan
            $incomeThisYear         = FinancialTransaction::getIncomeRangeAmount($startingYear, $today);
            $incomeLastYear         = FinancialTransaction::getIncomeRangeAmount($startingLastYear, $endingLastYear); 
            $outcomeYear            = FinancialTransaction::getOutTransAmountByRange($startingYear, $today);  
            $outcomeLastYear        = FinancialTransaction::getOutTransAmountByRange($startingLastYear, $endingLastYear);  
            $totalInvPaidYear       = Invoice::getInvPaid($startingYear, $today);   
            $totalInvPaidLastYear   = Invoice::getInvPaid($startingLastYear, $endingLastYear);   
            $totalBonYearly         = Invoice::getBon($startingYear, $today);
            $totalBonLastYear       = Invoice::getBon($startingLastYear, $endingLastYear);
            $marginYear             = FinancialTransaction::getMarginByRange($startingYear, $today);
            $marginLastYear         = FinancialTransaction::getMarginByRange($startingLastYear, $endingLastYear);
            $invLunYear             = Invoice::getCountInvLun($startingYear, $today);
            $invPanYear             = Invoice::getCountInvPan($startingYear, $today);
            $invBonYear             = Invoice::getCountInvBon($startingYear, $today);
            $invYear                = $invLunYear+$invPanYear+$invBonYear;
            
            $invLunLastLastYear     = Invoice::getCountInvLun($startingLastYear, $endingLastYear);
            $invPanLastYear         = Invoice::getCountInvPan($startingLastYear, $endingLastYear);
            $invBonLastYear         = Invoice::getCountInvBon($startingLastYear, $endingLastYear);
            $invLastYear            = $invLunLastLastYear+$invPanLastYear+$invBonLastYear;
        //!Tahunan

        //Geting Saldo Sisa This Month
          $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $today);
          $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $today);
          $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $today);
          $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $today);
          $sisaSaldo          = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
        //!Geting Saldo Sisa This Month
        
        //Geting Saldo Sisa This Month
          $incomeForSisaPast  = FinancialTransaction::getIncomeRangeAmount($starting, $endPastMonth);
          $outcomeForSisaPast = FinancialTransaction::getOutTransAmountByRange($starting, $endPastMonth);
          $topupForSisaPast   = FinancialTransaction::getTopUpAmountByRange($starting, $endPastMonth);
          $setorKasForPast    = FinancialTransaction::getSetorKasAmountByRange($starting, $endPastMonth);
          $sisaSaldoPast      = $incomeForSisaPast+$topupForSisaPast-$outcomeForSisaPast-$setorKasForPast;          
        //!Geting Saldo Sisa This Month
       
        //GetInvoice
            $invoiceData         = Invoice::getInvPanBon($starting, $today);
        //!GetInvoice
        $data = [
        //Sistem
            'title'             => 'Dashboard',
            'subtitle'          => 'Analytics',
            'user'              => $user,
            'role'              => $roleData,
            'menus'             => $menus,
            'subMenus'          => $subMenus,
            'childSubMenus'     => $childSubMenus,
            'stardateWeek'      => $seninDate,
            'enddateWeek'       => $sabtuDate,
            'startingMonth'     => $startingMonth,
            'endMonth'          => $endMonth,
        //!Sistem

        // Income
            'income'            => $incomeTotal,
            'incomeTotalYes'    => $incomeTotalYes,
            'totIncomeSen'      => $totIncomeSen,
            'totIncomeSel'      => $totIncomeSel,
            'totIncomeRab'      => $totIncomeRab,
            'totIncomeKam'      => $totIncomeKam,
            'totIncomeJum'      => $totIncomeJum,
            'totIncomeSab'      => $totIncomeSab,
        //!Income    
        
        // Outcome            
           'outcomeTotal'      => $outcomeTotal,
           'outcomeTotalYes'   => $outcomeTotalYes,
           'totOutcomeSen'     => $totOutcomeSen,
           'totOutcomeSel'     => $totOutcomeSel,
           'totOutcomeRab'     => $totOutcomeRab,
           'totOutcomeKam'     => $totOutcomeKam,
           'totOutcomeJum'     => $totOutcomeJum,
           'totOutcomeSab'     => $totOutcomeSab,
           'outcomeWeekly'     => $outcomeWeekly,
           'outcomelastWeek'   => $outcomelastWeek,
        //!Outcome    
          
        //Data Mingguan
            'incomeWeekly'   => $incomeWeekly,
            'incomeLastWeek' => $incomelastWeek,            
            'incomeWeek1'    => $incomeWeek1,
            'incomeWeek2'    => $incomeWeek2,
            'incomeWeek3'    => $incomeWeek3,
            'incomeWeek4'    => $incomeWeek4,
            
            'incPastWeek1'   => $incPastWeek1,
            'incPastWeek2'   => $incPastWeek2,
            'incPastWeek3'   => $incPastWeek3,
            'incPastWeek4'   => $incPastWeek4,
            
            'marginWeek1'    => $marginWeek1,
            'marginWeek2'    => $marginWeek2,
            'marginWeek3'    => $marginWeek3,
            'marginWeek4'    => $marginWeek4,
            
            'margPastWeek1'  => $margPastWeek1,
            'margPastWeek2'  => $margPastWeek2,
            'margPastWeek3'  => $margPastWeek3,
            'margPastWeek4'  => $margPastWeek4,

            
        //!Data Mingguan
        
        // Data Bulanan
            'bulan'             => $bulan,
            'bulanLalu'         => $bulanLalu,
            'duaBulanLalu'      => $duaBulanLalu,
            'totalInvMouthly'   => $totalInvMouthly,
            'totalInvLastMouth' => $totalInvLastMouth,
            'invoiceData'       => $invoiceData,
            'rataIncome'        => $averageIncomeTillNow,
            'rataIncomeLast'    => $averageIncomeLastYear,
            
            'sisaSaldo'         => $sisaSaldo,
            'sisaSaldoPast'     => $sisaSaldoPast,

            'incomeThisMonth'   => $incomeThisMonth,
            'incomeLastMonth'   => $incomeLastMonth,
            'incomweToMonth'    => $incomeTwoMonth,
            
            'operationalThisMo' => $operationalThisMo,
            'operationalLastMo' => $operationalLastMo,

            'totalInvPaid'      => $totalInvPaid,
            'totalBonMonthly'   => $totalBonMonthly,

            'setorKasMonthly'   => $setorKasMonthly,
            'setorKasLastMonth' => $setorKasLastMonth,

            'topUpMonthly'      => $topUpMonthly,
            'topUpLastMonth'    => $topUpLastMonth,
            
            'outcomeMountly'    => $outcomeMountly,
            'outcomeLastMount'  => $outcomeLastMount,

            'marginMonthly'     => $marginMonthly,
            'marginLastMonth'   => $marginLastMonth,
            
            //Count Inv
                'countInvJan'       => $countInvJan,
                'countInvFeb'       => $countInvFeb,
                'countInvMar'       => $countInvMar,
                'countInvApr'       => $countInvApr,
                'countInvMay'       => $countInvMay,
                'countInvJun'       => $countInvJun,
                'countInvJul'       => $countInvJul,
                'countInvAug'       => $countInvAug,
                'countInvSep'       => $countInvSep,
                'countInvOct'       => $countInvOct,
                'countInvNov'       => $countInvNov,
                'countInvDec'       => $countInvDec,

                'countInvLastJan'   => $countInvLastJan,
                'countInvLastFeb'   => $countInvLastFeb,
                'countInvLastMar'   => $countInvLastMar,
                'countInvLastApr'   => $countInvLastApr,
                'countInvLastMay'   => $countInvLastMay,
                'countInvLastJun'   => $countInvLastJun,
                'countInvLastJul'   => $countInvLastJul,
                'countInvLastAug'   => $countInvLastAug,
                'countInvLastSep'   => $countInvLastSep,
                'countInvLastOct'   => $countInvLastOct,
                'countInvLastNov'   => $countInvLastNov,
                'countInvLastDec'   => $countInvLastDec,
            //!Count Inv
            
            //icomeMonthlyYear
                'incomeJanYear'         => $incomeJanYear, 
                'incomeFebYear'         => $incomeFebYear, 
                'incomeMarYear'         => $incomeMarYear, 
                'incomeAprYear'         => $incomeAprYear, 
                'incomeMayYear'         => $incomeMayYear, 
                'incomeJunYear'         => $incomeJunYear, 
                'incomeJulYear'         => $incomeJulYear, 
                'incomeAugYear'         => $incomeAugYear, 
                'incomeSepYear'         => $incomeSepYear, 
                'incomeOctYear'         => $incomeOctYear, 
                'incomeNovYear'         => $incomeNovYear, 
                'incomeDecYear'         => $incomeDecYear, 
                'incomeJanLastYear'     => $incomeJanLastYear, 
                'incomeFebLastYear'     => $incomeFebLastYear, 
                'incomeMarLastYear'     => $incomeMarLastYear, 
                'incomeAprLastYear'     => $incomeAprLastYear, 
                'incomeMayLastYear'     => $incomeMayLastYear, 
                'incomeJunLastYear'     => $incomeJunLastYear, 
                'incomeJulLastYear'     => $incomeJulLastYear, 
                'incomeAugLastYear'     => $incomeAugLastYear, 
                'incomeSepLastYear'     => $incomeSepLastYear, 
                'incomeOctLastYear'     => $incomeOctLastYear, 
                'incomeNovLastYear'     => $incomeNovLastYear, 
                'incomeDecLastYear'     => $incomeDecLastYear,
            //!icomeMonthlyYear
        //! Data Bulanan 
        
        // Data Tahunan 
            'currentYear'           => $currentYear,
            'lastYear'              => $lastYear,
            'startingYear'          => $startingYear,
            'endingYear'            => $endingYear,
            'invYear'               => $invYear,
            'invLastYear'           => $invLastYear,
            'invBonYear'            => $invBonYear,
            'totalInvPaidYear'      => $totalInvPaidYear,
            'totalInvPaidLastYear'  => $totalInvPaidLastYear,
            'marginYear'            => $marginYear,
            'marginLastYear'        => $marginLastYear,
            'incomeThisYear'        => $incomeThisYear,
            'incomeLastYear'        => $incomeLastYear,
            'outcomeYear'           => $outcomeYear,
            'outcomeLastYear'       => $outcomeLastYear,
            
            'totalBonYearly'        => $totalBonYearly,
            'totalBonLastYear'      => $totalBonLastYear,
            
        //! Data Tahunan            
        ];

        return view('Konten/Portal/dashboard', $data);
    }

    // public function dashv(Request $request)
    // {
    //     //Menus
    //         $user = Auth::user();
    //         if (!$user) {
            
    //             return redirect('/login');
    //         }                

    //         $accessMenus    = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
    //         $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
    //         $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');

    //         $menus              = Menu::whereIn('id', $accessMenus)->get();
    //         $subMenus           = MenuSub::whereIn('id', $accessSubmenus)->get();
    //         $childSubMenus      = MenuSubsChild::whereIn('id', $accessChildren)->get();
    //         $roleData           = UserRole::where('id', $user->role)->first();
    //     //Menus

    //     //Date Configuration
    //         $bulan              = Carbon::now()->locale('id')->monthName;        
    //         $bulanLalu          = Carbon::now()->subMonth()->locale('id')->monthName;
    //         $duaBulanLalu       = Carbon::now()->subMonths(2)->locale('id')->monthName;
    //         $startingYear       = Carbon::now()->startOfYear();
    //         $yearStart          = $startingYear->toDateString();
    //         $today              = Carbon::now();
            
    //         $yesterday          = $today->copy()->subDay();

    //         //Mingguan
    //             $seninDate      = $today->copy()->startOfWeek();
    //             $selasaDate     = $seninDate->copy()->addDay();
    //             $rabuDate       = $seninDate->copy()->addDays(2);
    //             $kamisDate      = $seninDate->copy()->addDays(3);
    //             $jumatDate      = $seninDate->copy()->addDays(4);
    //             $sabtuDate      = $seninDate->copy()->addDays(5);
    //             $startLast      = $seninDate->copy()->subWeek();
    //             $endLast        = $sabtuDate->copy()->subWeek();
    //         //!Mingguan
    //     //Date Configuration

    //     $totalInvPaid       = Invoice::getInvPaid($startingMonth, $today);               
    //     $totalInvMouthly    = Invoice::getInv($startingMonth, $today)->sum('total_amount');
    //     $totalInvLastMouth  = Invoice::getInv($startPastMonth, $endPastMonth)->sum('total_amount');
    //     $totalBonMonthly    = Invoice::getBon($startingMonth, $today);

    //     $incomeToday        = Dashboard::getTransactionAmount($today);
    //     $incomeTotalYes     = Dashboard::getTransactionAmount($yesterday);
    //     $totIncomeSen       = Dashboard::getTransactionAmount($seninDate);
    //     $totIncomeSel       = Dashboard::getTransactionAmount($selasaDate);
    //     $totIncomeRab       = Dashboard::getTransactionAmount($rabuDate);
    //     $totIncomeKam       = Dashboard::getTransactionAmount($kamisDate);
    //     $totIncomeJum       = Dashboard::getTransactionAmount($jumatDate);
    //     $totIncomeSab       = Dashboard::getTransactionAmount($sabtuDate);

    //     $totOutcomeSen      = Dashboard::getOutTransactionAmount($seninDate);
    //     $totOutcomeSel      = Dashboard::getOutTransactionAmount($selasaDate);
    //     $totOutcomeRab      = Dashboard::getOutTransactionAmount($rabuDate);
    //     $totOutcomeKam      = Dashboard::getOutTransactionAmount($kamisDate);
    //     $totOutcomeJum      = Dashboard::getOutTransactionAmount($jumatDate);
    //     $totOutcomeSab      = Dashboard::getOutTransactionAmount($sabtuDate);

    //     $incomelastWeek     = Dashboard::getIncomeRangeAmount($startLast, $endLast);
    //     $incomeWeekly       = Dashboard::getIncomeRangeAmount($seninDate, $sabtuDate);
    //     $outcomeWeekly      = Dashboard::getOutTransAmountByRange($seninDate, $sabtuDate);
    //     $outcomelastWeek    = Dashboard::getOutTransAmountByRange($startLast, $endLast);  

    //     $data = [           
    //         'title'             => 'Dashboard',
    //         'subtitle'          => 'Analytics',
    //         'user'              => $user,
    //         'role'              => $roleData,
    //         'menus'             => $menus,
    //         'subMenus'          => $subMenus,
    //         'childSubMenus'     => $childSubMenus,

    //         'bulan'             => $bulan,

    //         'income'            => $incomeToday,
    //         'incomeTotalYes'    => $incomeTotalYes,
    //         'incomeLastWeek'    => $incomelastWeek,
    //         'incomeWeekly'      => $incomeWeekly,
    //         'outcomelastWeek'   => $outcomelastWeek,
    //         'outcomeWeekly'     => $outcomeWeekly,

    //         'totIncomeSen'      => $totIncomeSen,
    //         'totIncomeSel'      => $totIncomeSel,
    //         'totIncomeRab'      => $totIncomeRab,
    //         'totIncomeKam'      => $totIncomeKam,
    //         'totIncomeJum'      => $totIncomeJum,
    //         'totIncomeSab'      => $totIncomeSab,

    //         'totOutcomeSen'     => $totOutcomeSen,
    //         'totOutcomeSel'     => $totOutcomeSel,
    //         'totOutcomeRab'     => $totOutcomeRab,
    //         'totOutcomeKam'     => $totOutcomeKam,
    //         'totOutcomeJum'     => $totOutcomeJum,
    //         'totOutcomeSab'     => $totOutcomeSab,
    //     ];

    //     return view('Konten/Portal/dashv', $data);
    // }


    private function formatCurrency($value)
    {
        $absValue = abs($value);

        if ($absValue >= 1000000000) {
            return 'Rp. ' . number_format($value / 1000000000) . ' m';
        } elseif ($absValue >= 1000000) {
            return 'Rp. ' . number_format($value / 1000000) . ' jt';
        } elseif ($absValue >= 1000) {
            return 'Rp. ' . number_format($value / 1000) . ' rb';
        } else {
            return 'Rp. ' . number_format($value);
        }
    }

}
