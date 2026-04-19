@extends('Index/app')

@push('head-script')
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold py-3 mb-0">
            <span class="text-muted fw-light">{{ $title ?? 'Doosmeer' }} /</span> {{ $subtitle ?? 'Daftar Layanan' }}
        </h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">
            <i class="bx bx-plus me-1"></i> Tambah Layanan
        </button>
    </div>

    <div class="card">
        <div class="card-datatable table-responsive">
            <table class="table border-top" id="serviceTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Layanan</th>
                        <th>Tipe</th>
                        <th>Harga</th>
                        <th>Estimasi Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $service)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <span class="fw-semibold text-primary">{{ $service->name }}</span>
                        </td>
                        <td>
                            @if($service->vehicle_type == 'motor')
                                <span class="badge bg-label-info">Motor</span>
                            @elseif($service->vehicle_type == 'mobil')
                                <span class="badge bg-label-primary">Mobil</span>
                            @elseif($service->vehicle_type == 'karpet')
                                <span class="badge bg-label-warning">Karpet</span>
                            @else
                                <span class="badge bg-label-secondary">Lainnya</span>
                            @endif
                        </td>
                        <td class="fw-bold text-success">Rp {{ number_format($service->price, 0, ',', '.') }}</td>
                        <td>
                            @if($service->estimate_time)
                                <span class="badge bg-label-secondary"><i class="bx bx-time-five me-1"></i> {{ $service->estimate_time }} Menit</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill btn-edit" 
                                title="Edit" 
                                data-id="{{ $service->id }}" 
                                data-name="{{ $service->name }}" 
                                data-type="{{ $service->vehicle_type }}" 
                                data-price="{{ (int)$service->price }}" 
                                data-time="{{ $service->estimate_time }}" 
                                data-bs-toggle="modal" 
                                data-bs-target="#editServiceModal">
                                <i class="bx bx-edit-alt"></i>
                            </button>
                            
                            <button type="button" class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-delete" 
                                title="Hapus" 
                                data-id="{{ $service->id }}">
                                <i class="bx bx-trash"></i>
                            </button>

                            <form id="delete-form-{{ $service->id }}" action="{{ url('office/doosmeer/layanan/'.$service->id) }}" method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ================= MODAL TAMBAH LAYANAN ================= --}}
<div class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Layanan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('office.doosmeer.layanan.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Cuci Motor Matic" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe Kendaraan <span class="text-danger">*</span></label>
                        <select name="vehicle_type" class="form-select" required>
                            <option value="motor">Motor</option>
                            <option value="mobil">Mobil</option>
                            <option value="karpet">Karpet</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" placeholder="15000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Estimasi Waktu Pengerjaan</label>
                        <div class="input-group">
                            <input type="number" name="estimate_time" class="form-control" placeholder="Contoh: 30">
                            <span class="input-group-text">Menit</span>
                        </div>
                        <small class="text-muted">Bisa dikosongkan jika tidak ada estimasi.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Layanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================= MODAL EDIT LAYANAN ================= --}}
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditService" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe Kendaraan <span class="text-danger">*</span></label>
                        <select id="edit_vehicle_type" name="vehicle_type" class="form-select" required>
                            <option value="motor">Motor</option>
                            <option value="mobil">Mobil</option>
                            <option value="karpet">Karpet</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" id="edit_price" name="price" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Estimasi Waktu Pengerjaan</label>
                        <div class="input-group">
                            <input type="number" id="edit_estimate_time" name="estimate_time" class="form-control">
                            <span class="input-group-text">Menit</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('footer-script')
    <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
<script>
    $(document).ready(function() {
        // 1. Inisialisasi DataTables
        $('#serviceTable').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Cari Layanan:",
                lengthMenu: "Tampil _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });

        // 2. Setup Modal Edit menggunakan Event Delegation
        $('#serviceTable tbody').on('click', '.btn-edit', function() {
            let id = $(this).data('id');
            
            // Isi data ke form edit
            $('#edit_name').val($(this).data('name'));
            $('#edit_vehicle_type').val($(this).data('type'));
            $('#edit_price').val($(this).data('price'));
            $('#edit_estimate_time').val($(this).data('time'));
            
            // Ubah action URL form (Pastikan route update Anda menggunakan metode PUT)
            let updateUrl = "{{ url('office/doosmeer/layanan') }}/" + id;
            $('#formEditService').attr('action', updateUrl);
        });

        // 3. Setup SweetAlert untuk Konfirmasi Hapus
        $('#serviceTable tbody').on('click', '.btn-delete', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Layanan ini akan dihapus dari daftar!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#8592a3',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#delete-form-' + id).submit();
                }
            });
        });
    });
</script>
@endpush