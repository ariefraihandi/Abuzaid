@extends('Index/app')

@push('head-script')
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" />
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Total Jam Lembur</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-primary">{{ $stats['total_jam'] ?? 0 }}</h4>
                                <small class="text-primary">Jam (Bulan Ini)</small>
                            </div>
                        </div>
                        <span class="badge bg-label-primary rounded p-2"><i class="bx bx-timer bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Total Penugasan</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-info">{{ $stats['total_tugas'] ?? 0 }}</h4>
                                <small class="text-info">Tugas Dibuat</small>
                            </div>
                        </div>
                        <span class="badge bg-label-info rounded p-2"><i class="bx bx-task bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span>Karyawan Lembur</span>
                            <div class="d-flex align-items-end mt-2">
                                <h4 class="mb-0 me-2 text-success">{{ $stats['pegawai'] ?? 0 }}</h4>
                                <small class="text-success">Orang Terlibat</small>
                            </div>
                        </div>
                        <span class="badge bg-label-success rounded p-2"><i class="bx bx-group bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center pb-3">
                <div>
                    <h5 class="mb-1 text-primary"><i class="bx bx-spreadsheet me-2"></i>Daftar Penugasan Lembur</h5>
                    <small class="text-muted">Rekapitulasi jadwal lembur yang telah dibuat Admin</small>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalLembur">
                    <i class="bx bx-plus me-1"></i> Buat Penugasan
                </button>
            </div>
            
            <div class="card-datatable table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableLembur">
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center">No</th>
                            <th>Nama Pegawai</th>
                            <th class="text-center">Tanggal Lembur</th>
                            <th class="text-center">Durasi</th>
                            <th>Pekerjaan / Alasan</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overtimes as $index => $ot)
                        <tr>
                            <td class="text-center text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold text-heading">{{ $ot->user->fullname ?? 'Unknown' }}</span>
                                    <small class="text-muted" style="font-size: 0.7rem;">{{ strtoupper($ot->user->jabatan ?? '') }}</small>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="fw-medium text-dark">{{ \Carbon\Carbon::parse($ot->date)->translatedFormat('d M Y') }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-info">{{ $ot->duration }} Jam</span>
                            </td>
                            <td>{{ $ot->reason }}</td>
                            <td class="text-center">
                                <span class="badge bg-label-success"><i class="bx bx-check-circle me-1"></i>ASSIGNED</span>
                            </td>
                            <td class="text-center">
                                <a href="javascript:void(0);" onclick="confirmDeleteLembur('{{ $ot->id }}')" class="btn btn-sm btn-icon btn-label-danger" title="Hapus Penugasan">
                                    <i class="bx bx-trash"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalLembur" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom pb-3">
                <h5 class="modal-title"><i class="bx bx-time-five me-2"></i>Form Penugasan Lembur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formLembur" action="{{ route('office.overtime.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Pilih Pegawai <span class="text-danger">*</span></label>
                            <select name="user_id[]" id="selectPegawai" class="select2 form-select" multiple data-placeholder="Pilih satu atau beberapa pegawai..." required>
                                @foreach($allEmployees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->fullname }} - [{{ strtoupper($emp->jabatan) }}]</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="text" name="start_time" id="flatpickr-time" class="form-control" placeholder="HH:mm" required />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Durasi (Jam) <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" min="0.5" name="duration" class="form-control" placeholder="Cth: 2.5" required />
                        </div>

                        <div class="col-12">
                            <label class="form-label">Pekerjaan / Alasan Lembur <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="2" placeholder="Tuliskan detail pekerjaan yang harus diselesaikan..." required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer pt-3">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Penugasan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('footer-script')
  <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endpush

@push('footer-Sec-script')
<script>
    $(document).ready(function() {
        // Inisialisasi Select2 di dalam Modal
        $('#selectPegawai').select2({
            dropdownParent: $('#modalLembur')
        });

        // Inisialisasi DataTable (Opsional, agar tabel bisa di-search dan pagination)
        if ($('#tableLembur').length) {
            $('#tableLembur').DataTable({
                "pageLength": 10,
                "ordering": false // Matikan sorting bawaan agar sesuai controller (latest)
            });
        }

        // SweetAlert Loading saat Submit Form
        $('#formLembur').on('submit', function() {
            Swal.fire({
                title: 'Sedang Memproses...',
                text: 'Menyimpan data penugasan lembur.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        $("#flatpickr-time").flatpickr({
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true, // INI KUNCINYA: Memaksa format 24 jam
            minuteIncrement: 15 // Opsional: loncatan menit per 15 menit agar admin input lebih cepat
        });

        // Menangkap response dari Controller
        @if(session('response'))
            var response = @json(session('response'));
            Swal.fire({
                icon: response.success ? 'success' : 'error',
                title: response.title,
                text: response.message,
                timer: 3000,
                showConfirmButton: true
            });
        @endif
    });

    // Fungsi Konfirmasi Hapus Data Lembur
    function confirmDeleteLembur(id) {
        Swal.fire({
            title: 'Hapus Penugasan?',
            text: "Data lembur ini akan dibatalkan dan dihapus dari sistem.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#8592a3',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Pastikan kamu membuat route delete ini di web.php
                window.location.href = `/office/kepegawaian/lembur/delete/${id}`;
            }
        });
    }
</script> 
@endpush