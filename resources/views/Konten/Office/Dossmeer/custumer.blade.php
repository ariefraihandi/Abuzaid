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
        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Total Pelanggan</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $totalCustomer }}</h4>
                                </div>
                                <small>Keseluruhan</small>
                            </div>
                            <span class="badge bg-label-primary rounded p-2">
                                <i class="bx bx-group"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Member Aktif</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $totalMember }}</h4>
                                </div>
                                <small>Pelanggan Non-Reguler</small>
                            </div>
                            <span class="badge bg-label-warning rounded p-2">
                                <i class="bx bx-id-card"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Pelanggan Baru</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $newThisMonth }}</h4>
                                </div>
                                <small>Bulan Ini</small>
                            </div>
                            <span class="badge bg-label-success rounded p-2">
                                <i class="bx bx-user-plus"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Paling Loyal</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $mostLoyal ? $mostLoyal->total_wash_count : 0 }}x Cuci</h4>
                                </div>
                                <small class="text-primary fw-medium" title="{{ $mostLoyal ? $mostLoyal->name : '-' }}">
                                    <i class="bx bx-user me-1"></i>{{ $mostLoyal ? $mostLoyal->name : 'Belum Ada' }}
                                </small>
                            </div>
                            <span class="badge bg-label-info rounded p-2">
                                <i class="bx bx-crown"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">
                <h5 class="card-title mb-0 text-nowrap">Daftar Customer</h5>

                <div class="ms-auto">
                    <button type="button" class="btn btn-primary d-flex align-items-center w-100 w-md-auto" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                        <i class="bx bx-plus me-1"></i>
                        <span class="d-inline">Tambah <span class="d-none d-lg-inline">Customer</span></span>
                    </button>
                </div>
            </div>
            
            <div class="card-datatable table-responsive">
                <table class="table border-top" id="customerTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>No. WA</th>
                            <th>Member</th>
                            <th>Gender</th>
                            <th>Total Cuci</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $index => $customer)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="fw-semibold text-primary">{{ $customer->name }}</span><br>
                                <small class="text-muted">{{ $customer->address ?? '-' }}</small>
                            </td>
                            <td>{{ $customer->phone ?? '-' }}</td>
                            <td>
                                @if($customer->member_type == 'vip')
                                    <span class="badge bg-label-warning">VIP</span>
                                @elseif($customer->member_type == 'member')
                                    <span class="badge bg-label-info">Member</span>
                                @else
                                    <span class="badge bg-label-secondary">Reguler</span>
                                @endif
                            </td>
                            <td>{{ $customer->gender == 'L' ? 'Laki-laki' : ($customer->gender == 'P' ? 'Perempuan' : '-') }}</td>
                            <td><span class="badge bg-label-success">{{ $customer->total_wash_count }}x</span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-icon btn-text-info rounded-pill btn-note" 
                                    title="Catatan" 
                                    data-id="{{ $customer->id }}" 
                                    data-notes="{{ $customer->notes }}" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#noteCustomerModal">
                                    <i class="bx bx-notepad"></i> </button>
                                
                                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill btn-edit" 
                                    title="Edit" 
                                    data-id="{{ $customer->id }}" 
                                    data-name="{{ $customer->name }}" 
                                    data-phone="{{ $customer->phone }}" 
                                    data-gender="{{ $customer->gender }}" 
                                    data-member="{{ $customer->member_type }}" 
                                    data-address="{{ $customer->address }}" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editCustomerModal">
                                    <i class="bx bx-edit-alt"></i> </button>
                                
                                <button type="button" class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-delete" 
                                    title="Hapus" 
                                    data-id="{{ $customer->id }}">
                                    <i class="bx bx-trash"></i> </button>

                                <form id="delete-form-{{ $customer->id }}" action="{{ route('office.doosmeer.delcust', $customer->id) }}" method="POST" class="d-none">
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

    {{-- //Modal --}}
        <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalCenterTitle">Tambah Customer Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('office.doosmeer.addcust') }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="row">
                                <div class="col mb-3">
                                    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" class="form-control" placeholder="Contoh: Arief" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col mb-0">
                                    <label for="phone" class="form-label">No. WhatsApp</label>
                                    <input type="text" id="phone" name="phone" class="form-control" placeholder="0812...">
                                </div>
                                <div class="col mb-0">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select id="gender" name="gender" class="form-select">
                                        <option value="">Pilih...</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col mb-0">
                                    <label for="member_type" class="form-label">Tipe Member</label>
                                    <select id="member_type" name="member_type" class="form-select">
                                        <option value="reguler">Reguler</option>
                                        <option value="member">Member</option>
                                        <option value="vip">VIP</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col mb-0">
                                    <label for="address" class="form-label">Alamat</label>
                                    <textarea id="address" name="address" class="form-control" rows="2" placeholder="Masukkan alamat..."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Data</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ================= MODAL EDIT CUSTOMER ================= --}}
        <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="formEditCustomer" method="POST" action="">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" id="edit_name" name="name" class="form-control" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col">
                                    <label class="form-label">No. WhatsApp</label>
                                    <input type="text" id="edit_phone" name="phone" class="form-control">
                                </div>
                                <div class="col">
                                    <label class="form-label">Gender</label>
                                    <select id="edit_gender" name="gender" class="form-select">
                                        <option value="">Pilih...</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tipe Member</label>
                                <select id="edit_member_type" name="member_type" class="form-select">
                                    <option value="reguler">Reguler</option>
                                    <option value="member">Member</option>
                                    <option value="vip">VIP</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alamat</label>
                                <textarea id="edit_address" name="address" class="form-control" rows="2"></textarea>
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

        {{-- ================= MODAL NOTE CUSTOMER ================= --}}
        <div class="modal fade" id="noteCustomerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Catatan Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="formNoteCustomer" method="POST" action="">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <label class="form-label">Catatan Khusus</label>
                            <textarea id="note_content" name="notes" class="form-control" rows="4" placeholder="Misal: Pelanggan cerewet..."></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary w-100">Simpan Catatan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    {{-- //Modal --}}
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
        $('#customerTable').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Cari:",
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

        // 2. Inisialisasi Select2
        $('#addCustomerModal').on('shown.bs.modal', function () {
            $('#gender, #member_type').select2({
                dropdownParent: $('#addCustomerModal'),
                minimumResultsForSearch: Infinity
            });
        });

        // ================= LOGIKA TOMBOL AKSI =================
        
        // A. Fitur EDIT (Isi Modal & Ganti URL Action)
        $('#customerTable tbody').on('click', '.btn-edit', function() {
            let id = $(this).data('id');
            
            // Masukkan data ke inputan modal
            $('#edit_name').val($(this).data('name'));
            $('#edit_phone').val($(this).data('phone'));
            $('#edit_gender').val($(this).data('gender')).trigger('change');
            $('#edit_member_type').val($(this).data('member')).trigger('change');
            $('#edit_address').val($(this).data('address'));
            
            // UBAH ACTION FORM KE ROUTE UPDATE YANG BENAR
            let updateUrl = "{{ url('office/doosmeer/updatecust') }}/" + id;
            $('#formEditCustomer').attr('action', updateUrl);
        });

        // B. Fitur ADD NOTE (Isi Modal & Ganti URL Action)
        $('#customerTable tbody').on('click', '.btn-note', function() {
            let id = $(this).data('id');
            let notes = $(this).data('notes');
            
            // Masukkan teks ke textarea
            $('#note_content').val(notes);
            
            // UBAH ACTION FORM KE ROUTE NOTE YANG BENAR
            let noteUrl = "{{ url('office/doosmeer/note') }}/" + id;
            $('#formNoteCustomer').attr('action', noteUrl);
        });

        // C. Fitur DELETE (SweetAlert Konfirmasi)
        $('#customerTable tbody').on('click', '.btn-delete', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data customer ini akan dihapus dari sistem!",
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
                    // Submit form hapus yang tersembunyi di dalam tabel
                    $('#delete-form-' + id).submit();
                }
            });
        });

        // ================= SWEETALERT RESPONSE =================
        @if(session('response'))
            var response = @json(session('response'));
            showSweetAlert(response);
        @endif
    });
</script>
@endpush