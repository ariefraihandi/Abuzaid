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
            <span class="text-muted fw-light">{{ $title }} /</span> {{ $subtitle }}
        </h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addOrderModal">
            <i class="bx bx-plus me-1"></i> Buat Order Baru
        </button>
    </div>

    <div class="card">
        <div class="card-datatable table-responsive">
            <table class="table border-top" id="orderTable">
                <thead>
                    <tr>
                        <th>Jam</th>
                        <th>Kendaraan</th>
                        <th>Layanan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                    <tr>
                        <td>{{ $order->order_created_at->format('H:i') }}</td>
                        <td>
                            <span class="fw-bold">{{ $order->plate_number }}</span><br>
                            <small class="text-muted">{{ $order->vehicle_name }}</small>
                        </td>
                        <td>
                            {{ $order->service->name }}
                            @if($order->extra_charge > 0)
                            <br><small class="text-info">+ Tambahan</small>
                            @endif
                        </td>
                        <td class="fw-bold text-success">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                        <td>
                            @php
                                $statusClass = [
                                    'waiting' => 'bg-label-secondary',
                                    'washing' => 'bg-label-info',
                                    'done' => 'bg-label-success',
                                    'paid' => 'bg-label-primary'
                                ][$order->status] ?? 'bg-label-secondary';
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ strtoupper($order->status) }}</span>
                        </td>
                        <td>
                            <div class="d-inline-block text-nowrap">
                                <button class="btn btn-sm btn-icon"><i class="bx bx-edit"></i></button>
                                <button class="btn btn-sm btn-icon text-danger"><i class="bx bx-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaksi Cuci Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('office.doosmeer.orderan.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                            <input type="text" name="plate_number" class="form-control" placeholder="Contoh: BL 1234 AA" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Kendaraan <span class="text-danger">*</span></label>
                            <input type="text" name="vehicle_name" class="form-control" placeholder="Contoh: Avanza Hitam" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Customer (Opsional)</label>
                            <select name="customer_id" class="select2 form-select">
                                <option value="">-- Pilih Customer --</option>
                                @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Operator Cuci <span class="text-danger">*</span></label>
                            <select name="operator_id" class="select2 form-select" required>
                                <option value="">-- Pilih Operator --</option>
                                @foreach($operators as $op)
                                <option value="{{ $op->id }}">{{ $op->fullname }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Layanan Utama <span class="text-danger">*</span></label>
                            <select name="service_id" class="select2 form-select" required>
                                <option value="">-- Pilih Layanan --</option>
                                @foreach($services as $s)
                                <option value="{{ $s->id }}">[{{ strtoupper($s->vehicle_type) }}] {{ $s->name }} - Rp {{ number_format($s->price) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Biaya Tambahan (Rp)</label>
                            <input type="number" name="extra_charge" class="form-control" placeholder="Contoh: 10000">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Catatan Khusus</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Catatan kondisi kendaraan..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Simpan Orderan</button>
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
        // DataTables
        $('#orderTable').DataTable({
            responsive: true,
            order: [[0, 'desc']]
        });

        // Initialize Select2 in Modal
        $('.select2').each(function() {
            var $this = $(this);
            $this.select2({
                dropdownParent: $this.parent(),
                placeholder: $this.attr('placeholder')
            });
        });

        // SweetAlert Handler
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: '{{ session('title') }}',
                text: '{{ session('success') }}',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
        @endif

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: '{{ session('title') }}',
                text: '{{ session('error') }}',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
        @endif
    });
</script>
@endpush