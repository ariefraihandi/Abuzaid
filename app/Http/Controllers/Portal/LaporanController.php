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
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\ItemInvoice;
use App\Models\Role;
use App\Models\FinancialTransaction;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\Attendance;
use App\Models\AccessSubChild;
use App\Models\Tagihan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;


class LaporanController extends Controller
{
    public function laporanHarian(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::find($id);
        $role                   = Role::where('id', $user->role_id)->first();
        
        //Date
            $starting       = Carbon::createFromDate(2023, 12, 1);
            $startDate      = $request->input('startDate');
            $endDate        = $request->input('endDate');
            
            if (!$startDate || !$endDate) {
                $startDate  = now()->startOfDay();
                $endDate    = now()->endOfDay();
            } else {
                $startDate  = Carbon::parse($startDate)->startOfDay();
                $endDate    = Carbon::parse($endDate)->endOfDay();
            }
            $today          = Carbon::now();
            $yesterday      = $startDate->copy()->subDay();         
            $startMonth     = $startDate->copy()->startOfMonth();
            $endMonth       = $startMonth->copy()->endOfMonth();       
            $startYear      = $startDate->copy()->startOfYear();
            $endYear        = $startYear->copy()->endOfYear();   
        //!Date

        $incomeTotal            = FinancialTransaction::getIncomeRangeAmount($startDate, $endDate);
        $outcomeTotal           = FinancialTransaction::getOutTransAmountByRange($startDate, $endDate);
        $topup                  = FinancialTransaction::getTopUpAmountByRange($startDate, $endDate);
        $saldoKas               = FinancialTransaction::getSetorKasAmountByRange($startDate, $endDate);
        
        $incomeData             = FinancialTransaction::getIncomeByRange($startDate, $endDate);
        $outcomeData            = FinancialTransaction::getOutcomeByRange($startDate, $endDate);
        $setorData              = FinancialTransaction::getSetorDataByRange($startDate, $endDate);
        $topupData              = FinancialTransaction::getTopupDataByRange($startDate, $endDate);
        
        $invoiceBon             = Invoice::getBon($startDate, $endDate);
        $allInvoiceData         = Invoice::getInv($startDate, $endDate);
        $panjarInvoiceData      = Invoice::getInvPJ($startDate, $endDate);
        $bbInvoiceData          = Invoice::getInvBB($startDate, $endDate);
        $countInvoice           = Invoice::getInv($startDate, $endDate)->count();
        $countLuns              = Invoice::getInvLN($startDate, $endDate)->count();
        $countPanjar            = Invoice::getInvPJ($startDate, $endDate)->count();
        $countInvBB             = Invoice::getInvBB($startDate, $endDate)->count();      


        //Geting Saldo Sisa
            $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
            $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
            $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
            $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
            $sisaBefore         = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
        //!Geting Saldo Sisa

       $pegawaiAbsensi = User::whereIn('status', [1, 2])
            ->where('jabatan', '!=', 'direktur') // Menampilkan selain Direktur
            ->with(['attendances' => function($query) use ($startDate) {
                $query->whereDate('date', $startDate->toDateString());
            }])
            ->get();

        $attendanceReport = $pegawaiAbsensi->map(function($p) {
            $masuk  = $p->attendances->where('type', 'masuk')->first();
            $pulang = $p->attendances->where('type', 'pulang')->first();

            // Logika Status Telat (Misal batas jam 08:00)
            $statusMasuk = 'danger'; // Default: Tidak Absen
            $label = 'Tidak Absen';

            if ($masuk) {
                $jamMasuk = Carbon::parse($masuk->time);
                if ($jamMasuk->gt(Carbon::createFromTimeString('08:00:00'))) {
                    $statusMasuk = 'warning'; // Telat
                    $label = 'Telat';
                } else {
                    $statusMasuk = 'success'; // Aman
                    $label = 'Tepat Waktu';
                }
            }

            return [
                'nama'   => $p->fullname ?? $p->username,
                'username'   => $p->username,
                'masuk'  => $masuk ? $masuk->time : '-',
                'pulang' => $pulang ? $pulang->time : '-',
                'status' => $statusMasuk,
                'label'  => $label
            ];
        });

        $data = [
            //Config
                'title'                     => 'Laporan',
                'subtitle'                  => 'Harian',
                'users'                     => $user,
                'role'                      => $role,  
                'sidebar'                   => $accessMenus,        
                'startDate'                 => $startDate,
                'startMonth'                => $startMonth,
                'endMonth'                  => $endMonth,
                'startYear'                 => $startYear,
                'endYear'                   => $endYear,
            //!Config
                'attendanceReport' => $attendanceReport,
            //Keuangan
                'incomeTotal'               => $incomeTotal,//
                'sisaBefore'                => $sisaBefore,//
                'outcomeTotal'              => $outcomeTotal, //
                'topup'                     => $topup, //
                'saldoKas'                  => $saldoKas,//
                'invoiceBon'                => $invoiceBon,//
                
                'incomeData'                => $incomeData,
                'outcomeData'               => $outcomeData,
                'setorData'                 => $setorData,
                'topupData'                 => $topupData,
            
            //!Keuangan
            
            //Invoice
                'allInvoiceData'            => $allInvoiceData,
                'countLuns'                 => $countLuns,//
                'countInvoice'              => $countInvoice,//
                'countPanjar'               => $countPanjar, //
                'countInvBB'                => $countInvBB, //
                // 'tempoInv'                  => $tempoInv,
            //!Invoice
        ];
    
        return view('Konten/Laporan/harian', $data);
    }
    
    public function laporanBulanan(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::find($id);
        $role                   = Role::where('id', $user->role_id)->first();
        
        //Date
            $starting       = Carbon::createFromDate(2023, 12, 1);
            $startDate      = $request->input('startDate');
            $endDate        = $request->input('endDate');
            
            if (!$startDate || !$endDate) {
                $startDate  = now()->startOfMonth();
                $endDate    = now()->endOfMonth();
            } else {
                $startDate  = Carbon::parse($startDate)->startOfDay();
                $endDate    = Carbon::parse($endDate)->endOfDay();
            }
            
            $today          = Carbon::now();
            $yesterday      = $startDate->copy()->subDay();
            $selectedMonth  = $startDate->month;
            $monthName      = $startDate->locale('id')->monthName;
            $startYear      = $startDate->copy()->startOfYear();
            $endYear        = $startYear->copy()->endOfYear();   
        //!Date

        $incomeTotal            = FinancialTransaction::getIncomeRangeAmount($startDate, $endDate);
        $outcomeTotal           = FinancialTransaction::getOutTransAmountByRange($startDate, $endDate);
        $topup                  = FinancialTransaction::getTopUpAmountByRange($startDate, $endDate);
        $saldoKas               = FinancialTransaction::getSetorKasAmountByRange($startDate, $endDate);
        $invoiceBon             = Invoice::getBon($startDate, $endDate);

        $incomeData             = FinancialTransaction::getIncomeByRange($startDate, $endDate);
        $outcomeData            = FinancialTransaction::getOutcomeByRange($startDate, $endDate);
        $setorData              = FinancialTransaction::getSetorDataByRange($startDate, $endDate);
        $topupData              = FinancialTransaction::getTopupDataByRange($startDate, $endDate);

        $invoiceBon             = Invoice::getBon($startDate, $endDate);
        $allInvoiceData         = Invoice::getInv($startDate, $endDate);
        $panjarInvoiceData      = Invoice::getInvPJ($startDate, $endDate);
        $bbInvoiceData          = Invoice::getInvBB($startDate, $endDate);
        $countInvoice           = Invoice::getInv($startDate, $endDate)->count();
        $countLuns              = Invoice::getInvLN($startDate, $endDate)->count();
        $countPanjar            = Invoice::getInvPJ($startDate, $endDate)->count();
        $countInvBB             = Invoice::getInvBB($startDate, $endDate)->count();
        $tempoInv               = Invoice::getInv($starting, $endDate)
                                ->where('due_date', '<=', $today)
                                ->where('status', '!=', 2)
                                ->count();

        //Geting Saldo Sisa
            $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
            $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
            $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
            $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
            $sisaBefore         = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
        //!Geting Saldo Sisa

        $data = [
            //Config
                'title'                     => 'Laporan',
                'subtitle'                  => 'Bulanan',
                'users'                     => $user,
                'role'                      => $role,  
                'sidebar'                   => $accessMenus,  
                'today'                     => $today,
                'startDate'                 => $startDate,
                'dateStarUnduh'             => $startDate,
                'dateEndUnduh'              => $endDate,
                'selectedMonth'             => $selectedMonth,
                'monthName'                 => $monthName,
                'startYear'                 => $startYear,
                'endYear'                   => $endYear,
            //!Config

            //Keuangan
                'incomeTotal'               => $incomeTotal,
                'sisaBefore'                => $sisaBefore,
                'outcomeTotal'              => $outcomeTotal,
                'topup'                     => $topup,
                'saldoKas'                  => $saldoKas,
                'invoiceBon'                => $invoiceBon,

                'incomeData'                => $incomeData,
                'outcomeData'               => $outcomeData,
                'setorData'                 => $setorData,
                'topupData'                 => $topupData,
            
            //!Keuangan

            //Invoice
                'allInvoiceData'            => $allInvoiceData,
                'countLuns'                 => $countLuns,
                'countInvoice'              => $countInvoice,
                'countPanjar'               => $countPanjar,
                'countInvBB'                => $countInvBB,
                'tempoInv'                  => $tempoInv,
            //!Invoice
        ];
    
        return view('Konten/Laporan/bulanan', $data);
    }
    
    public function laporanTahunan(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::find($id);
        $role                   = Role::where('id', $user->role_id)->first();
        
        //Date
            $starting       = Carbon::createFromDate(2023, 12, 1);
            $startDate      = $request->input('startDate');
            $endDate        = $request->input('endDate');
            
            if (!$startDate || !$endDate) {
                $startDate = now()->startOfYear();
                $endDate = now()->endOfYear();                
            } else {
                $startDate  = Carbon::parse($startDate)->startOfDay();
                $endDate    = Carbon::parse($endDate)->endOfDay();
            }
            
            $today          = Carbon::now();
            $yesterday      = $startDate->copy()->subDay();
            $selectedYear   = $startDate->year;
            $monthName      = $startDate->locale('id')->monthName;
            $startOfMonth   = $today->copy()->startOfMonth();
            $endOfMonth     = $today->copy()->endOfMonth();
        //!Date
        
        $incomeTotal            = FinancialTransaction::getIncomeRangeAmount($startDate, $endDate);
        $outcomeTotal           = FinancialTransaction::getOutTransAmountByRange($startDate, $endDate);
        $topup                  = FinancialTransaction::getTopUpAmountByRange($startDate, $endDate);
        $saldoKas               = FinancialTransaction::getSetorKasAmountByRange($startDate, $endDate);
        $invoiceBon             = Invoice::getBon($startDate, $endDate);

        $incomeData             = FinancialTransaction::getIncomeByRange($startDate, $endDate);
        $outcomeData            = FinancialTransaction::getOutcomeByRange($startDate, $endDate);
        $setorData              = FinancialTransaction::getSetorDataByRange($startDate, $endDate);
        $topupData              = FinancialTransaction::getTopupDataByRange($startDate, $endDate);

        $invoiceBon             = Invoice::getBon($startDate, $endDate);
        $allInvoiceData         = Invoice::getInv($startDate, $endDate);
        $panjarInvoiceData      = Invoice::getInvPJ($startDate, $endDate);
        $bbInvoiceData          = Invoice::getInvBB($startDate, $endDate);
        $countInvoice           = Invoice::getInv($startDate, $endDate)->count();
        $countLuns              = Invoice::getInvLN($startDate, $endDate)->count();
        $countPanjar            = Invoice::getInvPJ($startDate, $endDate)->count();
        $countInvBB             = Invoice::getInvBB($startDate, $endDate)->count();
        $tempoInv               = Invoice::getInv($starting, $endDate)
                                ->where('due_date', '<=', $today)
                                ->where('status', '!=', 2)
                                ->count();

        //Geting Saldo Sisa
            $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
            $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
            $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
            $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
            $sisaBefore         = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
        //!Geting Saldo Sisa

        $data = [
            //Config
                'title'                     => 'Laporan',
                'subtitle'                  => 'Tahunan',
               'users'                      => $user,
                'role'                      => $role,  
                'sidebar'                   => $accessMenus,  
                'today'                     => $today,
                'startDate'                 => $startDate,
                'dateStarUnduh'             => $startDate,
                'dateEndUnduh'              => $endDate,
                'startOfMonth'              => $startOfMonth,
                'endOfMonth'                => $endOfMonth,            
                'selectedYear'              => $selectedYear,
                'monthName'                 => $monthName,
            //!Config

            //Keuangan
                'incomeTotal'               => $incomeTotal,
                'sisaBefore'                => $sisaBefore,
                'outcomeTotal'              => $outcomeTotal,
                'topup'                     => $topup,
                'saldoKas'                  => $saldoKas,
                'invoiceBon'                => $invoiceBon,

                'incomeData'                => $incomeData,
                'outcomeData'               => $outcomeData,
                'setorData'                 => $setorData,
                'topupData'                 => $topupData,
            
            //!Keuangan

             //Invoice
                'allInvoiceData'            => $allInvoiceData,
                'countLuns'                 => $countLuns,
                'countInvoice'              => $countInvoice,
                'countPanjar'               => $countPanjar,
                'countInvBB'                => $countInvBB,
                'tempoInv'                  => $tempoInv,
            //!Invoice
        ];
    
        return view('Konten/Laporan/tahunan', $data);
    }

}
