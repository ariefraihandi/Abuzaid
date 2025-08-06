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
use App\Models\Role;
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
use PDF;

class GajiController extends Controller
{
    //View
        public function showKaryawanEditForGaji(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::find($id);
            $role                   = Role::where('id', $user->role_id)->first();

            
            $bulanLalu                      = Carbon::now()->subMonth()->format('n');
            $bulanIni                       = date('n');
            $tahunIni                       = date('Y');

            $referenceNumberToCheck         = 'BYRGJ' . sprintf('%02d', $bulanLalu) . $tahunIni;
            $checkGajiBulanLalu             = DB::table('financial_transactions')
                                            ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
                                            ->exists();
    
             $userActive                    = User::where('status', '=', 1)->get(['id', 'fullname', 'salary', 'status', 'masa_kerja']);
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

            $userActive = User::where('status', '=', 1)
                ->get(['id', 'fullname', 'salary', 'image', 'email', 'rekening', 'status', 'jabatan', 'masa_kerja']);

            $totalGaji = 0;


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

            // Ambil semua data transaksi yang diawali dengan 'BYRGJ', 'ab', atau 'bs' untuk tahun ini
           $gajiData = FinancialTransaction::where(function($query) {
                        $query->where('reference_number', 'LIKE', 'BYRGJ%'); // Hanya ambil yang 'BYRGJ%'
                    })
                    ->whereRaw("SUBSTRING(reference_number, 7, 4) = ?", [$tahun]) // Mengecek tahun di reference_number
                    ->whereRaw("SUBSTRING(reference_number, 3, 2) = ?", [$bulan]) // Mengecek bulan di reference_number
                    ->get();
// dd($gajiData);

            // Ambil semua data karyawan (user) tanpa filter status
            $karyawan = User::whereIn('status', [0, 1])->get(); // Mengambil karyawan dengan status 1 atau 0

            // Ambil data transaksi berdasarkan ID dan Old ID
            $filteredTransactions = [];

            // Mengambil transaksi `ab` dan `bs` untuk semua karyawan tanpa filter berdasarkan ID
            $transactions = FinancialTransaction::where(function($query) {
                $query->where('reference_number', 'LIKE', 'ab%')
                    ->orWhere('reference_number', 'LIKE', 'bs%')
                    ->orWhere('reference_number', 'LIKE', 'BYRGJ%'. '_');              
            })
            ->whereRaw("YEAR(transaction_date) = ?", [$tahunIni])
            ->get();

            
            foreach ($karyawan as $k) {
                $userId = $k->id;
                $userOldId = $k->old_id ?? null;

                // Ambil transaksi berdasarkan bulan transaksi
                $userTransactions = $transactions->filter(function($transaction) use ($userId, $userOldId) {
                    $transactionMonth = \Carbon\Carbon::parse($transaction->transaction_date)->month;

                    // Jika bulan transaksi >= 7, cari berdasarkan user_id
                    if ($transactionMonth >= 7) {
                        // Cek reference_number untuk user_id
                        return strpos($transaction->reference_number, $userId) !== false;
                    } else {
                        // Jika bulan transaksi < 7, cari berdasarkan old_id
                        return $userOldId && strpos($transaction->reference_number, $userOldId) !== false;
                    }
                });

                // Menyimpan transaksi yang ditemukan untuk karyawan
                $filteredTransactions[$userId] = $userTransactions;
            }   

                        // Debugging: Dump filteredTransactions untuk memverifikasi
                        

                $additionalData = [
                    'title'                     => 'Office',
                    'subtitle'                  => 'Gaji Karyawan',
                    'users'                     => $user,
                    'role'                      => $role,  
                    'sidebar'                   => $accessMenus,   
                    'filteredTransactions'      => $filteredTransactions,
                    'currentMonth'              => $currentMonth,
                    'gajiSudahDibayar'          => $gajiSudahDibayar,
                    'userActive'                => $userActive,
                    'periode'                   => $periode,
                    'totalGaji'                 => $totalGaji,
                    'currentBulan'              => $bulanIni, 
                      'karyawan' => $karyawan,
                ];
            
            return view('Konten/Keuangan/editListGaji', $additionalData);
        } 

        public function showSlipForGaji(Request $request)
        {
            // Ambil bulan dan tahun dari query string
            $bulan = $request->query('bulan');
            $tahun = $request->query('tahun');
            
            // Cek apakah bulan dan tahun ada
            if (is_null($bulan) || is_null($tahun)) {
                abort(404);  // Jika tidak ada bulan atau tahun, redirect ke 404
            }
            
            $namaBulan = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus',
                '09' => 'September',
                '10' => 'Oktober',
                '11' => 'November',
                '12' => 'Desember'
            ];

            $namaBulan = $namaBulan[$bulan] ?? 'Tidak Diketahui';

            $userActive = User::where('status', '=', 1)
                ->get(['id', 'fullname', 'salary', 'status', 'jabatan', 'masa_kerja']);
            
            // Menyiapkan data untuk view
            $gajiData = [];

            // Cek untuk transaksi gaji, ambilan, dan bonus pada bulan dan tahun yang diinginkan
            foreach ($userActive as $user) {
                // Cek untuk transaksi gaji
                $referenceNumberToCheckGaji = 'BYRGJ' . sprintf('%02d', $bulan) . $tahun;
                
                // Ambil data transaksi yang sesuai dengan reference_number untuk gaji
                $gajiTransaction = FinancialTransaction::whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheckGaji])
                    ->first();  // Ambil transaksi pertama yang ditemukan

                // Ambil transaction_date dari transaksi gaji jika ada
                $transactionDateGaji = $gajiTransaction ? $gajiTransaction->transaction_date : null;

                // Cek untuk ambilan
                $totalAmbilan = FinancialTransaction::where('source_receiver', 'Ambilan')
                    ->where('reference_number', 'LIKE', 'ab' . $user->id . '_%')
                    ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", ["$tahun-$bulan"])
                    ->sum('transaction_amount');
                
                // Jika tidak ada ambilan, set ambilan menjadi 0
                if ($totalAmbilan === null) {
                    $totalAmbilan = 0;
                }

                // Cek untuk bonus
                $totalBonus = FinancialTransaction::where('source_receiver', 'Bonus')
                    ->where('reference_number', 'LIKE', 'bs' . $user->id . '_%')
                    ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", ["$tahun-$bulan"])
                    ->sum('transaction_amount');

                // Jika tidak ada bonus, set bonus menjadi 0
                if ($totalBonus === null) {
                    $totalBonus = 0;
                }

                // Simpan data gaji, ambilan, bonus, dan transaction_date untuk dikirim ke view
                $gajiData[] = [
                    'nama' => $user->fullname,
                    'jabatan' => $user->jabatan,
                    'total_gaji' => $user->salary,                    
                    'gaji_bersih' => $user->salary + $totalBonus - $totalAmbilan,  // Total gaji dikurangi potongan, ditambah bonus dan dikurangi ambilan
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'total_ambilan' => $totalAmbilan,  // Total Ambilan (0 jika tidak ada)
                    'total_bonus' => $totalBonus,  // Total Bonus (0 jika tidak ada)
                    'transaction_date' => $transactionDateGaji,  // Tanggal transaksi gaji
                ];
            }
            
            // Jika tidak ada data gaji, ambilan, atau bonus untuk bulan dan tahun ini, tampilkan halaman 404
            if (empty($gajiData)) {
                abort(404);
            }

            // Membagi data menjadi baris-baris dengan 3 kolom per baris
            $rows = ceil(count($gajiData) / 3);  // Hitung jumlah baris (3 kolom per baris)
            $data = [];
            
            for ($i = 0; $i < $rows; $i++) {
                $data[] = array_slice($gajiData, $i * 3, 3);
            }

            // Kirim data ke view dan generate PDF
            $pdf = PDF::loadView('Konten.Keuangan.slipGaji', compact('data', 'namaBulan', 'tahun'))
                ->setPaper('a4', 'landscape');

            // Menghasilkan PDF dan mengunduhnya
            return $pdf->stream("slip_gaji_{$namaBulan}_{$tahun}.pdf");
        }       
    //!View

    public function checkSlipGaji(Request $request)
    {
        // Validasi input bulan dan tahun
        $request->validate([
            'year' => 'required|integer|digits:4',
            'month' => 'required|integer|min:1|max:12',
        ]);

        // Ambil bulan dan tahun dari input
        $tahunIni = $request->year;
        $bulanLalu = $request->month;

        // Format nomor referensi untuk pembayaran gaji (misalnya menggunakan format tertentu)
        $referenceNumberToCheck = 'BYRGJ' . sprintf('%02d', $bulanLalu) . $tahunIni;

        // Cek apakah ada transaksi pembayaran gaji yang sudah dilakukan di bulan dan tahun tersebut
        $checkGajiSudahDibayar = DB::table('financial_transactions')
            ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
            ->exists();

        // Proses logika pengecekan dan respons
        if ($checkGajiSudahDibayar) {
            // Jika transaksi pembayaran sudah ada, kirimkan URL dengan query string
            $urlToPrintSlip = url('/slip/gaji') . '?bulan=' . $bulanLalu . '&tahun=' . $tahunIni;

            return response()->json([
                'success' => true,
                'message' => 'Gaji untuk bulan dan tahun ini sudah dibayar.',
                'url' => $urlToPrintSlip,  // Kirimkan URL cetak slip gaji
            ]);
        } else {
            // Jika transaksi pembayaran belum ada, beri respons gagal
            return response()->json([
                'success' => false,
                'message' => 'Gaji untuk bulan atau tahun ini belum dibayar.'
            ]);
        }
    }

    

}
