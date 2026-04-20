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
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Kontak</th> <th>Cetak</th>  <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                    <tr>
                        <td>{{ $order->order_created_at->format('H:i') }}</td>

                        <td>
                            <span class="fw-bold">{{ $order->plate_number ?? '-' }}</span><br>
                            <small class="text-muted">{{ $order->vehicle_name }}</small>
                        </td>

                        <td>
                            @if($order->customer)
                                <div class="d-flex flex-column">
                                    <span class="fw-medium text-heading">{{ $order->customer->name }}</span>
                                    <small class="text-truncate" style="max-width: 120px;">{{ $order->customer->address ?? '-' }}</small>
                                </div>
                            @else
                                <span class="text-muted small">Umum</span>
                            @endif
                        </td>

                        <td>
                            <span class="badge bg-label-primary mb-1">{{ $order->service->name }}</span>
                            @if($order->extra_services)
                                @foreach($services->whereIn('id', $order->extra_services) as $extra)
                                    <div class="text-info" style="font-size: 0.75rem;">
                                        <i class="bx bx-plus-circle me-1"></i>{{ $extra->name }}
                                    </div>
                                @endforeach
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
                            <div class="d-flex align-items-center">
                                <span class="badge {{ $statusClass }} me-1">{{ strtoupper($order->status) }}</span>
                                <a href="javascript:void(0);" class="text-body btn-update-status" data-id="{{ $order->id }}" data-status="{{ $order->status }}" data-bs-toggle="modal" data-bs-target="#modalUpdateStatus">
                                    <i class="bx bx-pencil fs-6 text-muted"></i>
                                </a>
                            </div>
                        </td>

                        <td>
                            @if($order->customer && $order->customer->phone)
                                @php
                                    // Logika Sapaan berdasarkan Gender
                                    $sapaan = '';
                                    if($order->customer->gender == 'L') {
                                        $sapaan = 'Bapak ';
                                    } elseif($order->customer->gender == 'P') {
                                        $sapaan = 'Ibu ';
                                    }

                                    // Konstruksi Pesan
                                    $pesan = "Halo *{$sapaan}{$order->customer->name}*, informasi dari *Abu Zaid Doosmeer*.\n\n" .
                                            "Cucian: *{$order->vehicle_name}* (" . ($order->plate_number ?? 'Tanpa Plat') . ")\n" .
                                            "Status: *".strtoupper($order->status)."*\n" .
                                            "Total: *Rp " . number_format($order->total_price, 0, ',', '.') . "*\n\n" .
                                            "Terima kasih.";

                                    $waUrl = "https://wa.me/" . $order->customer->wa_format . "?text=" . urlencode($pesan);
                                @endphp
                                <a href="{{ $waUrl }}" target="_blank" class="btn btn-sm btn-success w-100">
                                    <i class="bx bxl-whatsapp me-1"></i> WhatsApp
                                </a>
                            @else
                                <button class="btn btn-sm btn-secondary disabled w-100">No WA (-)</button>
                            @endif
                        </td>

                        <td>
                            <a href="{{ route('office.doosmeer.orderan.print', $order->id) }}" target="_blank" class="btn btn-sm btn-info w-100">
                                <i class="bx bx-printer me-1"></i> Struk
                            </a>
                        </td>

                        <td>
                            <div class="d-flex align-items-center">
                                <a href="javascript:void(0);" class="text-body"><i class="bx bx-edit mx-1"></i></a>
                                <a href="javascript:void(0);" class="text-danger"><i class="bx bx-trash mx-1"></i></a>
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
                        
                        <div class="col-12 border-bottom pb-3 mb-2">
                            <label class="form-label d-block fw-bold text-primary">Kategori Cucian <span class="text-danger">*</span></label>
                            <div class="form-check form-check-inline mt-2">
                                <input class="form-check-input" type="radio" name="order_type" id="typeKendaraan" value="kendaraan" checked>
                                <label class="form-check-label" for="typeKendaraan">Kendaraan (Mobil/Motor)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="order_type" id="typeLainnya" value="lainnya">
                                <label class="form-check-label" for="typeLainnya">Karpet / Barang Lainnya</label>
                            </div>
                        </div>

                        <div class="col-md-6" id="wrapPlat">
                            <label class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                            <input type="text" name="plate_number" id="plate_number" class="form-control" placeholder="Contoh: BL 1234 AA" required>
                        </div>
                        <div class="col-md-6" id="wrapNama">
                            <label class="form-label" id="labelNama">Nama Kendaraan <span class="text-danger">*</span></label>
                            <input type="text" name="vehicle_name" id="vehicle_name" class="form-control" placeholder="Contoh: Avanza Hitam" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Customer (Opsional)</label>
                            <div class="d-flex gap-2">
                                <div class="flex-grow-1">
                                    <select name="customer_id" class="select2 form-select">
                                        <option value="">-- Pilih Customer --</option>
                                        @foreach($customers as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#addCustomerModal" title="Tambah Customer Baru">
                                    <i class="bx bx-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Operator Cuci <span class="text-danger">*</span></label>
                            <select name="operator_id" class="select2 form-select" required>
                                <option value="">-- Pilih Operator --</option>
                                @foreach($operators as $op)
                                <option value="{{ $op->id }}">{{ $op->fullname ?? $op->username }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Layanan Utama <span class="text-danger">*</span></label>
                            <select name="service_id" id="main_service" class="select2 form-select calc-trigger" required>
                                <option value="" data-price="0">-- Pilih Layanan --</option>
                                @foreach($services as $s)
                                <option value="{{ $s->id }}" data-price="{{ $s->price }}">[{{ strtoupper($s->vehicle_type) }}] {{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Layanan Tambahan</label>
                            <select name="extra_services[]" id="extra_services" class="select2 form-select calc-trigger" multiple="multiple" data-placeholder="Bisa pilih lebih dari satu...">
                                @foreach($services as $s)
                                <option value="{{ $s->id }}" data-price="{{ $s->price }}">[{{ strtoupper($s->vehicle_type) }}] {{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Catatan Khusus</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Catatan kondisi kendaraan atau barang..."></textarea>
                        </div>

                        <div class="col-md-6">
                            <div class="h-100 bg-lighter rounded d-flex flex-column justify-content-center align-items-end p-3 border">
                                <span class="text-muted mb-1">Total Biaya:</span>
                                <h2 class="text-primary fw-bold mb-0" id="display_total">Rp 0</h2>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="modal-footer mt-3">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Simpan Orderan</button>
                </div>
            </form>
        </div>
    </div>
</div>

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

<div class="modal fade" id="modalUpdateStatus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formUpdateStatus" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="col-12">
                        <label class="form-label">Pilih Status Baru</label>
                        <select name="status" id="selectStatus" class="form-select">
                            <option value="waiting">WAITING</option>
                            <option value="washing">WASHING</option>
                            <option value="done">DONE</option>
                            <option value="paid">PAID</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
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
        $('#orderTable').DataTable({
            responsive: true,
            order: [[0, 'desc']]
        });

        // 2. Inisialisasi Select2
        $('.select2').each(function() {
            var $this = $(this);
            $this.select2({
                dropdownParent: $this.parent(), // Penting agar Select2 jalan di dalam modal
                placeholder: $this.attr('placeholder') || $this.attr('data-placeholder'),
                allowClear: true
            });
        });

        // 3. Logika Toggle Kendaraan vs Karpet
        $('input[name="order_type"]').change(function() {
            if ($(this).val() === 'lainnya') {
                $('#wrapPlat').hide();
                $('#plate_number').removeAttr('required');
                
                $('#labelNama').html('Nama Barang <span class="text-danger">*</span>');
                $('#vehicle_name').attr('placeholder', 'Contoh: Karpet Masjid 2x3m / Sofa');
            } else {
                $('#wrapPlat').show();
                $('#plate_number').attr('required', 'required');
                
                $('#labelNama').html('Nama Kendaraan <span class="text-danger">*</span>');
                $('#vehicle_name').attr('placeholder', 'Contoh: Avanza Hitam');
            }
        });

        // 4. Kalkulator Total Harga Realtime
        function calculateTotal() {
            let total = 0;
            
            // Ambil harga Layanan Utama
            let mainPrice = $('#main_service').find(':selected').data('price') || 0;
            total += parseFloat(mainPrice);

            // Ambil harga Layanan Tambahan (Looping array mutiple select)
            $('#extra_services').find(':selected').each(function() {
                total += parseFloat($(this).data('price') || 0);
            });

            // Format ke format Rupiah (Rp 10.000)
            let formattedTotal = new Intl.NumberFormat('id-ID', { 
                style: 'currency', 
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(total);

            // Tampilkan di UI
            $('#display_total').text(formattedTotal);
        }

        // Panggil fungsi calculate setiap kali dropdown berubah
        $('.calc-trigger').on('change', function() {
            calculateTotal();
        });

        // ... (Kode SweetAlert milikmu sebelumnya tetap diletakkan di sini) ...

    });

    $(document).on('click', '.btn-update-status', function() {
        let id = $(this).data('id'); // Mengambil ID dari atribut data-id tombol
        let status = $(this).data('status');
        
        // Pastikan route name-nya benar
        let url = "{{ route('office.doosmeer.orderan.updateStatus', ':id') }}";
        url = url.replace(':id', id); // Ini akan mengubah .../updatestatus/:id menjadi .../updatestatus/99xx-uuid
        
        $('#formUpdateStatus').attr('action', url);
        $('#selectStatus').val(status);
    });
</script>
@endpush