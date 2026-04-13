<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Role;
use App\Models\Attendance;
use App\Models\Perizinan;
use App\Models\Overtime;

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
