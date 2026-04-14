<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\Attendance;
use App\Models\Perizinan;
use App\Models\Overtime;
use App\Models\FinancialTransaction;
use Illuminate\Support\Str;
use Carbon\Carbon;

class OfficeController extends Controller
{
    public function kepegawaianData(Request $request)
    {
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();           
        $userAll     = User::all();

        // Statistik untuk Card Info
        $stats = [
            'total'   => User::count(),
            'tetap'   => User::where('status', '1')->count(),
            'harian'  => User::where('status', '2')->count(),
            // Mengelompokkan berdasarkan jabatan (Contoh: Manager, Staff, dll)
            'jabatan' => User::select('jabatan', \DB::raw('count(*) as total'))
                            ->groupBy('jabatan')
                            ->get()
        ];

        $additionalData = [
            'title'    => 'Users',
            'subtitle' => 'Management',
            'sidebar'  => $accessMenus,
            'userall'  => $userAll,
            'users'    => $user,
            'role'     => $role,
            'stats'    => $stats // Kirim data statistik ke view
        ];

        return view('Konten.Office.Kepegawaian.data', $additionalData);
    }

    public function kepegawaianAbsensi(Request $request)
    {
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();  
        
        $filter = $request->query('filter', 'harian');
        $now = \Carbon\Carbon::now();
        
        // Tentukan Rentang Tanggal
        if ($filter == 'mingguan') {
            $startDate = $now->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
            $endDate   = $now->copy()->endOfWeek(\Carbon\Carbon::SATURDAY);
            $dates     = \Carbon\CarbonPeriod::create($startDate, $endDate);
            $titleDate = $startDate->format('d M') . ' - ' . $endDate->format('d M Y');
        } elseif ($filter == 'bulanan') {
            $startDate = $now->copy()->startOfMonth();
            $endDate   = $now->copy()->endOfMonth();
            $dates     = \Carbon\CarbonPeriod::create($startDate, $endDate);
            $titleDate = $startDate->format('F Y');
        } else {
            $startDate = $now->copy();
            $endDate   = $now->copy();
            $dates     = collect([$startDate]);
            $titleDate = $startDate->format('d F Y');
        }

        // Ambil Semua Pegawai (Exclude Direktur) beserta relasi absen dan perizinan
        $allEmployees = User::whereIn('status', [1, 2])
                            ->where('jabatan', '!=', 'direktur')
                            ->with(['attendances', 'perizinans'])
                            ->get();

        // Hitung Statistik HARI INI
        $todayStr = $now->toDateString();
        $stats = [
            'hadir' => Attendance::whereDate('date', $todayStr)->where('type', 'masuk')->count(),
            'telat' => Attendance::whereDate('date', $todayStr)->where('type', 'masuk')->where('time', '>', '09:00:00')->count(),
            'izin'  => Perizinan::whereDate('start_date', '<=', $todayStr)->where('end_date', '>=', $todayStr)->where('status', 'Approved')->count(),
        ];
        $stats['alpha'] = $allEmployees->count() - ($stats['hadir'] + $stats['izin']);

        $additionalData = [
            'title'          => 'Absensi',
            'subtitle'       => 'Laporan Kehadiran',
            'sidebar'        => $accessMenus,
            'users'          => $user,
            'role'           => $role,
            'filter'         => $filter,
            'dates'          => $dates,
            'titleDate'      => $titleDate,
            'pegawaiAbsensi' => $allEmployees, 
            'allEmployees'   => $allEmployees,
            'stats'          => $stats
        ];

        return view('Konten.Office.Kepegawaian.absensi', $additionalData);
    }

    public function kepegawaianLembur(Request $request)
    {
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = User::with('details')->find($id); 
        $role        = Role::where('id', $user->role_id)->first();  

        // Ambil semua data lembur (Karena penugasan admin, status hampir pasti Approved)
        $overtimes = Overtime::with('user')->latest()->get();

        // Statistik Lembur (Bulan Ini)
        $now = \Carbon\Carbon::now();
        $stats = [
            'total_jam'   => Overtime::whereMonth('date', $now->month)
                                    ->whereYear('date', $now->year)
                                    ->where('status', 'Approved')
                                    ->sum('duration'),
            'total_tugas' => Overtime::whereMonth('date', $now->month)
                                    ->whereYear('date', $now->year)
                                    ->count(),
            'pegawai'     => Overtime::whereMonth('date', $now->month)
                                    ->whereYear('date', $now->year)
                                    ->distinct('user_id')
                                    ->count('user_id'),
        ];

        // Daftar Pegawai untuk pilihan di Modal
        $allEmployees = User::whereIn('status', [1, 2])
                            ->where('jabatan', '!=', 'direktur')
                            ->get();

        $additionalData = [
            'title'        => 'Lembur',
            'subtitle'     => 'Penugasan Karyawan',
            'sidebar'      => $accessMenus,
            'users'        => $user,
            'role'         => $role,
            'overtimes'    => $overtimes,
            'allEmployees' => $allEmployees,
            'stats'        => $stats
        ];

        return view('Konten.Office.Kepegawaian.lembur', $additionalData);
    }

    public function kepegawaianGaji(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::find($id);
        $role                   = Role::where('id', $user->role_id)->first();
        
        // 1. TENTUKAN BULAN & PERIODE TERLEBIH DAHULU
        $bulanLalu              = Carbon::now()->subMonth()->format('n');
        $bulanIni               = date('n');
        $tahunIni               = date('Y');

        $referenceNumberToCheck = 'BYRGJ' . sprintf('%02d', $bulanLalu) . $tahunIni;
        $checkGajiBulanLalu     = DB::table('financial_transactions')
                                    ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheck])
                                    ->exists();

        if (!$checkGajiBulanLalu) {
            // Jika bulan lalu belum dibayar, maka fokus ke bulan lalu
            $currentMonth       = Carbon::now()->locale('id')->subMonth()->translatedFormat('F, Y');
            $month              = Carbon::now()->subMonth()->format('Y-m');
            $periode            = Carbon::now()->subMonth()->format('m');
            $gajiSudahDibayar   = false;
        } else {
            // Jika bulan lalu sudah dibayar, maka cek bulan ini
            $referenceNumberToCheckIni = 'BYRGJ' . sprintf('%02d', $bulanIni) . $tahunIni;
            $checkGajiBulanIni         = DB::table('financial_transactions')
                                            ->whereRaw("SUBSTRING_INDEX(reference_number, '_', 1) = ?", [$referenceNumberToCheckIni])
                                            ->exists();

            $currentMonth       = Carbon::now()->locale('id')->translatedFormat('F, Y');
            $month              = Carbon::now()->format('Y-m');
            $periode            = Carbon::now()->format('m');
            $gajiSudahDibayar   = $checkGajiBulanIni;
        }

        // 2. AMBIL DATA PEGAWAI SETELAH BULAN DITENTUKAN
        $userActive         = User::where('status', '=', 1)->get(['id', 'fullname', 'salary', 'status', 'masa_kerja']);
        $totalGaji          = 0;
        
        // --- SETTING TARIF DEFAULT V2 ---
        $tarifLemburPerJam  = 25000; // Rp 25.000 per jam lembur
        $tarifPotonganTelat = 20000; // Rp 20.000 per hari telat

        // 3. MULAI PERHITUNGAN GAJI V2
        foreach ($userActive as $u) {
            // Ambilan & Bonus
            $totalAmbilan   = FinancialTransaction::where('source_receiver', 'Ambilan')
                            ->where('reference_number', 'LIKE', 'ab' . $u->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$month])
                            ->sum('transaction_amount');

            $totalBonus     = FinancialTransaction::where('source_receiver', 'Bonus')
                            ->where('reference_number', 'LIKE', 'bs' . $u->id . '_%')
                            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$month])
                            ->sum('transaction_amount');

            // Hitung Lembur (Sistem Baru V2)
            $jamLembur      = \App\Models\Overtime::where('user_id', $u->id)
                            ->where('status', 'Approved')
                            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month])
                            ->sum('duration');
            $uangLembur     = $jamLembur * $tarifLemburPerJam;

            // Hitung Keterlambatan (Sistem Baru V2) -> Asumsi jam masuk 09:00:00
            $hariTelat      = \App\Models\Attendance::where('user_id', $u->id)
                            ->where('type', 'masuk')
                            ->whereTime('time', '>', '09:00:00')
                            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month])
                            ->count();
            $potonganTelat  = $hariTelat * $tarifPotonganTelat;

            // Simpan ke object user untuk di-passing ke View
            $u->totalAmbilan    = $totalAmbilan;
            $u->totalBonus      = $totalBonus;
            $u->jamLembur       = $jamLembur;
            $u->uangLembur      = $uangLembur;
            $u->hariTelat       = $hariTelat;
            $u->potonganTelat   = $potonganTelat;

            // Kalkulasi Total Gaji Bersih
            $gajiPokok  = ($u->status == 2) ? ($u->salary * $u->masa_kerja) : $u->salary;
            $gajiBersih = $gajiPokok + $totalBonus + $uangLembur - $totalAmbilan - $potonganTelat;
            
            $totalGaji += $gajiBersih;
        }

        // 4. AMBIL RIWAYAT TRANSAKSI LAMA & BARU
        $tahunIni               = now()->year;
        $karyawan               = User::whereIn('status', [0, 1])->get();
        $transaksiGaji          = FinancialTransaction::where('reference_number', 'like', 'BYRGJ%')->get();
        $filteredTransactions   = [];

        foreach ($transaksiGaji as $transaksi) {
            preg_match('/BYRGJ(\d{2})(\d{4})_(.+)/', $transaksi->reference_number, $match);
            if (!$match) continue;

            [$full, $bulan, $tahun, $idOrUuid] = $match;

            $bulan = str_pad((int) $bulan, 2, '0', STR_PAD_LEFT);
            $tahun = (int) $tahun;

            if ($tahun !== $tahunIni) continue;

            $kar = Str::isUuid($idOrUuid)
                ? User::find($idOrUuid)
                : User::where('old_id', $idOrUuid)->first();

            if (!$kar) continue;

            // Tangkap rincian dari description transaksi
            preg_match('/Gaji Pokok:\s*Rp\.([\d.,]+)/', $transaksi->description, $gajiPokok);
            preg_match('/Lembur:\s*Rp\.([\d.,]+)/', $transaksi->description, $lemburData); // Tambahan V2
            preg_match('/Bonus:\s*Rp\.([\d.,]+)/', $transaksi->description, $bonus);
            preg_match('/Telat:\s*Rp\.([\d.,]+)/', $transaksi->description, $telatData); // Tambahan V2
            preg_match('/Ambilan:\s*Rp\.([\d.,]+)/', $transaksi->description, $ambilan);

            $filteredTransactions[$bulan][] = [
                'gaji_id'       => $transaksi->id,
                'karyawan'      => $kar,
                'gaji_pokok'    => isset($gajiPokok[1]) ? (int) str_replace(['.', ','], '', $gajiPokok[1]) : 0,
                'lembur'        => isset($lemburData[1]) ? (int) str_replace(['.', ','], '', $lemburData[1]) : 0, // Tambahan V2
                'bonus'         => isset($bonus[1]) ? (int) str_replace(['.', ','], '', $bonus[1]) : 0,
                'telat'         => isset($telatData[1]) ? (int) str_replace(['.', ','], '', $telatData[1]) : 0, // Tambahan V2
                'ambilan'       => isset($ambilan[1]) ? (int) str_replace(['.', ','], '', $ambilan[1]) : 0,
                'gaji'          => (int) $transaksi->transaction_amount,
            ];
        }

        // 5. RENDER KE VIEW
        $additionalData = [
            'title'                 => 'Office',
            'subtitle'              => 'Gaji Karyawan',
            'users'                 => $user,
            'role'                  => $role,  
            'sidebar'               => $accessMenus,   
            'filteredTransactions'  => $filteredTransactions,
            'bulanIni'              => $currentMonth,
            'gajiSudahDibayar'      => $gajiSudahDibayar,
            'userActive'            => $userActive,
            'periode'               => $periode,
            'totalGaji'             => $totalGaji,
            'currentBulan'          => $bulanIni, 
            'karyawan'              => $karyawan,
        ];

        return view('Konten.Office.Kepegawaian.gaji', $additionalData);
    }

    public function kepegawaianKPI(Request $request)
    {
        $accessMenus = $request->get('accessMenus');
        $id          = $request->session()->get('user_id');
        $user        = \App\Models\User::find($id); 
        $role        = \App\Models\Role::where('id', $user->role_id)->first();  

        $additionalData = [
            'title'    => 'Kepegawaian',
            'subtitle' => 'KPI & Performa',
            'sidebar'  => $accessMenus,
            'users'    => $user,
            'role'     => $role,
        ];

        // Mengarah ke file view kpi.blade.php
        return view('Konten.Office.Kepegawaian.kpi', $additionalData);
    }

    //Action
        public function perizinanStore(Request $request)
        {
            // 1. Validasi Input
            $request->validate([
                'user_id'    => 'required|exists:users,id',
                'type'       => 'required|in:Sakit,Izin,Cuti,Dispensasi',
                'start_date' => 'required|date',
                'end_date'   => 'required|date|after_or_equal:start_date',
                'reason'     => 'required|string|max:500',
            ]);

            try {
                // 2. Simpan Data
                Perizinan::create([
                    'user_id'    => $request->user_id,
                    'type'       => $request->type,
                    'start_date' => $request->start_date,
                    'end_date'   => $request->end_date,
                    'reason'     => $request->reason,
                    'status'     => 'Approved', // Langsung approved karena diinput Admin
                    'created_by' => $request->session()->get('user_id'), // ID Admin yang sedang login
                ]);

                // 3. Response Berhasil
                return redirect()->back()->with('response', [
                    'success' => true,
                    'title'   => 'Berhasil!',
                    'message' => 'Data perizinan pegawai telah berhasil disimpan.'
                ]);

            } catch (\Exception $e) {
                // 4. Response Gagal
                return redirect()->back()->with('response', [
                    'success' => false,
                    'title'   => 'Gagal!',
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ]);
            }
        }

        public function overtimeStore(Request $request)
        {
            // 1. Validasi Input (Tanpa end_time)
            $request->validate([
                'user_id'    => 'required|array',
                'user_id.*'  => 'exists:users,id',
                'date'       => 'required|date',
                'start_time' => 'required',
                'duration'   => 'required|numeric|min:0.5',
                'reason'     => 'required|string|max:500',
            ]);

            try {
                $adminId = $request->session()->get('user_id');

                // 2. Hitung otomatis End Time berdasarkan Start Time + Durasi
                // Kita gabungkan tanggal dan waktu agar perhitungannya aman walau lewat tengah malam
                $startDateTime = \Carbon\Carbon::parse($request->date . ' ' . $request->start_time);
                $endDateTime   = $startDateTime->copy()->addMinutes($request->duration * 60);

                // 3. Looping untuk menyimpan data
                foreach ($request->user_id as $userId) {
                    Overtime::create([
                        'user_id'    => $userId,
                        'date'       => $request->date,
                        'start_time' => $startDateTime->format('H:i:s'),
                        'end_time'   => $endDateTime->format('H:i:s'), // Hasil perhitungan otomatis
                        'duration'   => $request->duration,
                        'reason'     => $request->reason,
                        'status'     => 'Approved',
                        'created_by' => $adminId,
                    ]);
                }

                return redirect()->back()->with('response', [
                    'success' => true,
                    'title'   => 'Penugasan Berhasil!',
                    'message' => 'Jadwal lembur berhasil dibuat untuk ' . count($request->user_id) . ' pegawai.'
                ]);

            } catch (\Exception $e) {
                return redirect()->back()->with('response', [
                    'success' => false,
                    'title'   => 'Gagal Menyimpan',
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ]);
            }
        }

        public function deleteOvertime($id)
        {
            try {
                // Cari data berdasarkan UUID, jika tidak ada langsung lempar 404
                $overtime = Overtime::findOrFail($id);
                $overtime->delete();

                // Response ini akan ditangkap oleh SweetAlert di View yang sudah kita buat
                return redirect()->back()->with('response', [
                    'success' => true,
                    'title'   => 'Berhasil Dihapus!',
                    'message' => 'Penugasan lembur telah dibatalkan dan dihapus dari sistem.'
                ]);

            } catch (\Exception $e) {
                return redirect()->back()->with('response', [
                    'success' => false,
                    'title'   => 'Gagal!',
                    'message' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage()
                ]);
            }
        }
    //Action
}
