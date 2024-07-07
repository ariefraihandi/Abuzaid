@extends('Index/app')

@push('head-script')
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/animate-css/animate.css" />
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">   
        <!-- Topic and Instructors -->
        <div class="row mb-4 g-4">
            <div class="col-12 col-xl-12">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="card-title m-0 me-2">Grafik Keuangan Project {{$invoice->invoice_name}}</h5>          
                    </div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <div id="horizontalBarChart"></div>
                        </div>
                        <div class="col-md-6 d-flex justify-content-around align-items-center">
                            <div>
                                <div class="d-flex align-items-baseline">
                                    <span class="text-primary me-2"><i class="bx bxs-circle"></i></span>
                                    <div>
                                        <p class="mb-2">Budget Invoice</p>
                                        <h5>{{ number_format($invoice->total_amount, 0) }},-</h5>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline my-3">
                                    <span class="text-info me-2"><i class="bx bxs-circle"></i></span>
                                    <div>
                                        <p class="mb-2">Sudah Bayar</p>
                                        <h5>{{ number_format($invoice->panjar_amount, 0) }},-</h5>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="text-success me-2"><i class="bx bxs-circle"></i></span>
                                    <div>
                                        <p class="mb-2">Laba</p>
                                        <h5>{{ number_format($panjar_amount - $belanjaBahan - $upahProject, 0) }},-</h5>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex align-items-baseline">
                                    <span class="text-warning me-2"><i class="bx bxs-circle"></i></span>
                                    <div>
                                        <p class="mb-2">Belanja Bahan</p>
                                        <h5>{{ number_format($belanjaBahan, 0) }},-</h5>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="text-danger me-2"><i class="bx bxs-circle"></i></span>
                                    <div>
                                        <p class="mb-2">Upah</p>
                                        <h5>{{ number_format($upahProject, 0) }},-</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>   
        </div>       

        <!-- Project Details Table and Buttons -->
        @if ($invoiceNumber && strpos($invoiceNumber, 'P') === 0)
            <div class="card mt-4">
                <div class="card-header">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
                        Tambah Rincian Project
                    </button>
                    <a href="{{ url('invoice/add') }}?invoiceNumber={{ $invoiceNumber }}&customerUuid={{ $customerUuid }}" class="btn btn-success">
                        Lihat Invoice
                    </a>
                    
                    <!-- Tambahkan tombol lain di sini -->
                </div>
                <div class="card-datatable table-responsive">
                    @if ($projectDetails->isNotEmpty())
                        <table class="table border-top" style="text-align: center; font-size: 0.8rem;">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Keperluan</th>
                                    <th>Type</th>
                                    <th>Tanggal</th>
                                    <th>Jumlah</th>                                
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($projectDetails as $detail)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $detail->keperluan }}</td>
                                        <td>
                                            @if($detail->type == 1)
                                                Belanja bahan
                                            @elseif($detail->type == 2)
                                                Upah
                                            @else
                                                {{ $detail->type }} <!-- In case there are other types -->
                                            @endif
                                        </td>
                                        <td>{{ $detail->tanggal }}</td>
                                        <td>Rp. {{ number_format($detail->jumlah, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align: right;"><strong>Jumlah:</strong></td>
                                    <td>Rp. {{ number_format($projectDetails->sum('jumlah'), 0) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="text-align: right;"><strong>Laba:</strong></td>
                                    <td>{{ number_format($panjar_amount - $belanjaBahan - $upahProject, 0) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </div>
        @endif
    </div>

<!-- Modals -->
<!-- Modal 1 -->
<div class="modal fade" id="myModal" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="myModalLabel">Tambah Rincian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Form fields to add details -->
                <form action="{{ route('project.details.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="keperluan" class="form-label">Keperluan</label>
                        <textarea class="form-control" id="keperluan" name="keperluan" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal">
                    </div>
                    <div class="mb-3">
                        <label for="jumlah" class="form-label">Jumlah</label>
                        <input type="text" class="form-control" id="jumlah" name="jumlah" oninput="formatCurrency(this, 'jumlah')">
                    </div>
                    <div class="mb-3">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-control" id="type" name="type">
                            <option value="1">Belanja bahan</option>
                            <option value="2">Upah</option>
                        </select>
                    </div>
                    <input type="hidden" name="invoiceNumber" id="invoiceNumber" value="{{ $invoiceNumber }}">
                    <input type="hidden" name="customerUuid" id="customerUuid" value="{{ $customerUuid }}">
                    <input type="hidden" name="url" id="url" value="project">                    
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2 -->
<div class="modal fade" id="anotherModal" tabindex="-1" aria-labelledby="anotherModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="anotherModalLabel">Another Modal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Konten modal lainnya -->
            </div>
        </div>
    </div>
</div>
@endsection

@push('footer-script')  
<script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/apex-charts/apexcharts.js"></script>  
<script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
<script>
    var totalAmount      = {{$totalAmount}};
    var panjarAmount      = {{$panjar_amount}};
    var belanjaBahan      = {{$belanjaBahan}};
    var upahProject      = {{$upahProject}};
    var laba         = {{$panjar_amount-$belanjaBahan-$upahProject}};
  
</script>
    <script src="{{ asset('assets') }}/js/project.js"></script>
    <script>         
        @if(session('response'))
            var response = @json(session('response'));
            showSweetAlert(response);
        @endif
    </script>
@endpush
