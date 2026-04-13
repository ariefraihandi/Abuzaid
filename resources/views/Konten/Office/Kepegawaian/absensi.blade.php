@extends('Index/app')

@push('head-script')
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Hadir Hari Ini</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-success">{{ $stats['hadir'] }}</h4>
                                <small class="text-success">(Tepat Waktu)</small>
                            </div>
                        </div>
                        <span class="badge bg-label-success rounded p-2"><i class="bx bx-check-double bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Terlambat</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-warning">{{ $stats['telat'] }}</h4>
                                <small class="text-warning">> 09:00</small>
                            </div>
                        </div>
                        <span class="badge bg-label-warning rounded p-2"><i class="bx bx-time-five bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Izin / Sakit</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-info">{{ $stats['izin'] }}</h4>
                                <small class="text-info">Terdata</small>
                            </div>
                        </div>
                        <span class="badge bg-label-info rounded p-2"><i class="bx bx-envelope bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Alpha</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-danger">{{ $stats['alpha'] }}</h4>
                                <small class="text-danger">Tanpa Ket.</small>
                            </div>
                        </div>
                        <span class="badge bg-label-danger rounded p-2"><i class="bx bx-user-x bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 mb-3">
        <div class="card shadow-sm">
            
            <div class="card-header border-bottom d-flex justify-content-between align-items-center pb-3">
                <div>
                    <h5 class="mb-1 text-primary"><i class="bx bx-list-check me-2"></i>Detail Kehadiran</h5>
                    <small class="text-muted">{{ $titleDate }}</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPerizinan">
                        <i class="bx bx-plus me-1"></i> Input Izin
                    </button>

                    <select class="form-select form-select-sm w-auto cursor-pointer" onchange="window.location.href='?filter='+this.value">
                        <option value="harian" {{ $filter == 'harian' ? 'selected' : '' }}>Harian</option>
                        <option value="mingguan" {{ $filter == 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                        <option value="bulanan" {{ $filter == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                    </select>
                </div>
            </div>

            <div class="card-datatable table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableAbsensi">
                    
                    {{-- HEADER TABEL --}}
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center">No</th>
                            <th>Nama Pegawai</th>
                            @if($filter == 'harian')
                                <th class="text-center">Masuk</th>
                                <th class="text-center">Pulang</th>
                                <th class="text-center">Status</th>
                            @else
                                @foreach($dates as $date)
                                    <th class="text-center px-1" style="min-width: {{ $filter == 'bulanan' ? '35px' : '100px' }};">
                                        {{ $filter == 'bulanan' ? $date->format('d') : $date->translatedFormat('D, d M') }}
                                    </th>
                                @endforeach
                            @endif
                        </tr>
                    </thead>
                    
                    {{-- BODY TABEL --}}
                    <tbody>
                        @foreach($pegawaiAbsensi as $index => $p)
                        <tr>
                            <td class="text-center text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold text-heading">{{ $p->fullname ?? $p->username }}</span>
                                    <small class="text-muted" style="font-size: 0.7rem;">{{ strtoupper($p->jabatan) }}</small>
                                </div>
                            </td>

                            {{-- LOGIKA KOLOM TANGGAL --}}
                            @foreach($dates as $date)
                                @php
                                    $isFuture = $date->startOfDay()->gt(\Carbon\Carbon::today());
                                    $dString = $date->toDateString();
                                    
                                    // 1. Cek Absen Masuk & Pulang
                                    $absen = $p->attendances->where('date', $dString);
                                    $masuk = $absen->where('type', 'masuk')->first();
                                    $pulang = $absen->where('type', 'pulang')->first();
                                    
                                    // 2. Cek Perizinan Menggunakan Carbon Between
                                    $izin = $p->perizinans->first(function($item) use ($date) {
                                        $start = \Carbon\Carbon::parse($item->start_date)->startOfDay();
                                        $end = \Carbon\Carbon::parse($item->end_date)->startOfDay();
                                        $current = $date->startOfDay();
                                        return $item->status === 'Approved' && $current->between($start, $end);
                                    });

                                    // 3. Tentukan Status & Warna (Default: ALPHA)
                                    $statusColor = 'danger'; $label = 'ALPHA'; $symbol = 'A';

                                    // URUTAN PRIORITAS PENGECEKAN
                                    if ($isFuture) {
                                        $statusColor = 'secondary'; $label = '-'; $symbol = '-';
                                    } elseif ($izin) {
                                        $statusColor = 'info'; 
                                        $label = strtoupper($izin->type); 
                                        $symbol = substr($label, 0, 1); // Ambil huruf pertama (S, I, C, D)
                                    } elseif ($masuk) {
                                        if (\Carbon\Carbon::parse($masuk->time)->format('H:i:s') > '09:00:00') {
                                            $statusColor = 'warning'; $label = 'TELAT'; $symbol = 'T';
                                        } else {
                                            $statusColor = 'success'; $label = 'HADIR'; $symbol = 'H';
                                        }
                                    }
                                @endphp

                                {{-- RENDER TAMPILAN BERDASARKAN FILTER --}}
                                @if($filter == 'harian')
                                    <td class="text-center">
                                        <span class="badge bg-label-{{ $statusColor }}" title="{{ $label }}">
                                            {{ ($masuk && !$isFuture) ? \Carbon\Carbon::parse($masuk->time)->format('H:i') : '--:--' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-label-secondary">
                                            {{ ($pulang && !$isFuture) ? \Carbon\Carbon::parse($pulang->time)->format('H:i') : '--:--' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-label-{{ $statusColor }}">{{ $label }}</span>
                                    </td>
                                @else
                                    <td class="text-center p-2">
                                        <span class="badge bg-label-{{ $statusColor }} {{ $filter == 'bulanan' ? 'rounded-circle' : 'w-100 py-2' }} d-inline-flex align-items-center justify-content-center cursor-pointer" 
                                            style="{{ $filter == 'bulanan' ? 'width: 25px; height: 25px;' : 'font-size: 0.85rem; letter-spacing: 0.5px;' }}"
                                            title="{{ $label }}">
                                            
                                            @if($filter == 'bulanan')
                                                {{ $symbol }}
                                            @else
                                                {{ $izin ? $label : ($masuk ? \Carbon\Carbon::parse($masuk->time)->format('H:i') : $label) }}
                                            @endif
                                            
                                        </span>
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

    <div class="modal fade" id="modalPerizinan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buat Permohonan Perizinan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formPerizinan" action="{{ route('perizinan.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Pilih Pegawai</label>
                                <select name="user_id" id="selectPegawai" class="select2 form-select" data-allow-clear="true" required>
                                    <option value="">Cari Nama Pegawai...</option>
                                    @foreach($allEmployees as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->fullname }} - [{{ $emp->jabatan }}]</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Jenis Izin</label>
                                <select name="type" class="form-select" required>
                                    <option value="Sakit">Sakit</option>
                                    <option value="Izin">Izin (Keperluan Pribadi)</option>                                
                                    <option value="Dispensasi">Dispensasi / Tugas Luar</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Dari Tanggal</label>
                                <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}" required />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Sampai Tanggal</label>
                                <input type="date" name="end_date" class="form-control" value="{{ date('Y-m-d') }}" required />
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alasan / Keterangan</label>
                                <textarea name="reason" class="form-control" rows="2" placeholder="Tuliskan alasan singkat..." required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Perizinan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('footer-script')
  <script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
  <script>
    $(document).ready(function() {
        // Inisialisasi Select2 untuk pencarian pegawai yang cepat
        $('#selectPegawai').select2({
            dropdownParent: $('#modalPerizinan')
        });
    });

    $(document).ready(function() {
        // Inisialisasi Select2
        $('#selectPegawai').select2({
            dropdownParent: $('#modalPerizinan')
        });

        // Event saat Form dikirim
        $('#formPerizinan').on('submit', function() {
            // Tampilkan SweetAlert Loading/Processing
            Swal.fire({
                title: 'Sedang Memproses...',
                text: 'Mohon tunggu sebentar, data sedang disimpan.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });
    });

    // Menangani Response dari Laravel (Success/Error)
    @if(session('response'))
        var response = @json(session('response'));
        Swal.fire({
            icon: response.success ? 'success' : 'error',
            title: response.title,
            text: response.message,
            timer: 3000, // Hilang otomatis dalam 3 detik
            showConfirmButton: true
        });
    @endif
    @if(session('response'))
        var response = @json(session('response'));
        showSweetAlert(response);
    @endif
  </script>  
@endpush