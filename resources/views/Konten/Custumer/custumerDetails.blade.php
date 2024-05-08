@extends('Index/app')
   
    @push('head-script')
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/@form-validation/umd/styles/index.min.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/animate-css/animate.css" />
      <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
    @endpush

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4"><span class="text-muted fw-light">Bisnis / {{$title}} / </span> {{$subtitle}}</h4>

    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-sm-between mb-4 text-center text-sm-start gap-2">
      <div class="mb-2 mb-sm-0">
        <h4 class="mb-1">Customer ID #{{ $customer->uuid }}</h4>
        {{ $customer->created_at->locale('id')->isoFormat('MMM D, YYYY, h:mm') }}
      </div>           
    </div>
    <div class="row">      
      <div class="col-xl-4 col-lg-5 col-md-5 order-1 order-md-0">       
        <div class="card mb-4">
          <div class="card-body">
            <div class="customer-avatar-section">
              <div class="d-flex align-items-center flex-column">
                <img
                  class="img-fluid rounded my-3"
                  src="../../assets/img/icons/unicons/user.png"
                  height="110"
                  width="110"
                  alt="User avatar" />
                <div class="customer-info text-center">
                  <h4 class="mb-1">{{ $customer->name }}</h4>
                  <small>Customer ID #{{ $customer->uuid }}</small>
                </div>
              </div>
            </div>
            <div class="d-flex justify-content-around flex-wrap mt-4 py-3">
              <div class="d-flex align-items-center gap-2">
                <div class="avatar">
                  <div class="avatar-initial rounded bg-label-primary">
                    <i class="bx bx-cart-alt bx-sm"></i>
                  </div>
                </div>
                <div>
                  <h5 class="mb-0">{{ count($invoices) }}</h5>
                  <span>Orders</span>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar">
                  <div class="avatar-initial rounded bg-label-primary">
                    <i class="bx bxs-calendar bx-sm"></i>
                  </div>
                </div>
                <div>
                  @php
                      use Carbon\Carbon;
                  
                      // Ambil tanggal pembuatan akun dari $customer
                      $created_at = $customer->created_at;
                  
                      // Hitung perbedaan waktu
                      $join_since = Carbon::parse($created_at)->diffInDays(Carbon::now());
                  
                      // Konversi ke dalam format yang diinginkan
                      if ($join_since >= 365) {
                          $formatted_join_since = floor($join_since / 365) . " tahun";
                      } elseif ($join_since >= 30) {
                          $formatted_join_since = floor($join_since / 30) . " bulan";
                      } elseif ($join_since >= 7) {
                          $formatted_join_since = floor($join_since / 7) . " minggu";
                      } else {
                          $formatted_join_since = $join_since . " hari";
                      }
                  @endphp  
                  <h5 class="mb-0">{{ $formatted_join_since }}</h5>
                  <span>Join</span>
                </div>
              </div>
            </div>

            <div class="info-container">
              <small class="d-block pt-4 border-top fw-normal text-uppercase text-muted my-3">DETAILS</small>
              <ul class="list-unstyled">
                <li class="mb-3">
                  <span class="fw-medium me-2">Nomor HP:</span>
                  <span>{{ $customer->phone }}</span>
                </li>
                <li class="mb-3">
                  <span class="fw-medium me-2">Email:</span>
                  <span>{{ $customer->email }}</span>
                </li>
                <li class="mb-3">
                  <span class="fw-medium me-2">Alamat:</span>
                  <span>{{ $customer->address }}</span>
                </li>
                <li class="mb-3">
                  <span class="fw-medium me-2">Negara:</span>
                  <span>{{ $customer->country }}</span>
                </li>

                @php                        
                  $customer_uuid = $customer->uuid;
              
                  // Hitung tanggal satu bulan yang lalu
                  $one_month_ago = now()->subMonth();
              
                  // Inisialisasi status awal sebagai "Inactive"
                  $status = 'Inactive';
              
                  // Loop melalui invoices untuk mencari UUID customer yang cocok
                  foreach ($invoices as $invoice) {
                      // Jika UUID customer cocok dan faktur dibuat dalam satu bulan terakhir, atur status menjadi "Active"
                      if ($invoice->customer_uuid == $customer_uuid && $invoice->created_at >= $one_month_ago) {
                          $status = 'Active';                                  
                          break;
                      }
                  }                
                @endphp
            
              <li class="mb-3">
                  <span class="fw-medium me-2">Status:</span>
                  <span class="badge bg-label-{{ $status === 'Active' ? 'success' : 'danger' }}">{{ $status }}</span>
              </li>
              </ul>                       
            </div>
          </div>
        </div>           
      </div>
      <div class="col-xl-8 col-lg-7 col-md-7 order-0 order-md-1">
        <!-- Customer Pills -->
        <ul class="nav nav-pills flex-column flex-md-row mb-4">
          <li class="nav-item">
            <a class="nav-link active" href="javascript:void(0);"><i class="bx bx-user me-1"></i>Overview</a>
          </li>                    
        </ul>
        <div class="row text-nowrap">
          <div class="col-md-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <div class="card-icon mb-3">
                  <div class="avatar">
                    <div class="avatar-initial rounded bg-label-primary">
                      <i class="bx bx-dollar bx-sm"></i>
                    </div>
                  </div>
                </div>
                <div class="card-info">
                  <h4 class="card-title mb-3">Total Order</h4>
                  <div class="d-flex align-items-end mb-1 gap-1">
                    @php
                    $total_amount = 0; // Inisialisasi total amount
                    
                    // Loop melalui setiap faktur
                    foreach ($invoices as $invoice) {
                        // Tambahkan total amount dari faktur saat ini ke total_amount
                        $total_amount += $invoice->total_amount;
                    }
                    @endphp
                    
                    <h4 class="text-primary mb-0">Rp. {{ number_format($total_amount, 0, ',', '.') }},-</h4>
                                                  
                  </div>                            
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <div class="card-icon mb-3">
                  <div class="avatar">
                    <div class="avatar-initial rounded bg-label-danger">
                      <i class="bx bx-dollar bx-sm"></i>
                    </div>
                  </div>
                </div>
                <div class="card-info">
                  <h4 class="card-title mb-3">Total Hutang</h4>
                  <div class="d-flex align-items-end mb-1 gap-1">
                    @php
                      $total_debt = 0; // Inisialisasi total hutang

                      // Loop melalui setiap faktur
                      foreach ($invoices as $invoice) {
                          // Menghitung total hutang
                          $total_debt += ($invoice->total_amount - $invoice->panjar_amount);
                      }
                    @endphp
                    
                    <h4 class="text-danger mb-0">Rp. {{ number_format($total_debt, 0, ',', '.') }},-</h4>
                                                  
                  </div>                            
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="card mb-4">
          <div class="table-responsive mb-3">
            <table class="table border-top">              
              <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Pembayaran</th>
                    <th>Order Status</th>
                    <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($invoices as $invoice)
                <tr>
                  <td>
                    <div class="d-flex align-items-center">
                        @php
                        $imagePath = '';
                        if (Str::startsWith($invoice->invoice_number, 'S')) {
                            $imagePath = 'sales.png';
                        } elseif (Str::startsWith($invoice->invoice_number, 'P')) {
                            $imagePath = 'project.png';
                        }
                        @endphp
                        <img src="{{ asset('assets/img/icons/unicons/' . $imagePath) }}" alt="{{ $invoice->invoice_number }}" height="32" width="32" class="me-2" />
                        <div class="d-flex flex-column">
                            <span class="fw-medium lh-1">{{ $invoice->invoice_number }}</span>
                            <small class="text-muted">{{ $invoice->invoice_name }}</small>
                        </div>
                    </div>
                  </td>
                  <td>
                    <div class="text-muted lh-1">
                      <span class="text-primary fw-medium">
                        @if($invoice->total_amount > $invoice->panjar_amount)
                            Rp. {{ number_format($invoice->total_amount, 0) }}/{{ number_format($invoice->panjar_amount, 0) }}
                        @else
                            Rp. {{ number_format($invoice->total_amount, 0) }}
                        @endif
                      </span>
                    </div>
                    <small class="text-muted">
                      @if($invoice->status == 0)
                      Belum Bayar
                      @elseif($invoice->status == 1)
                      Panjar
                      @elseif($invoice->status == 2)
                      Lunas
                      @endif
                    </small>
                  </td>
                  <td>
                    @if($invoice->status == 0)
                    <div class="progress">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: 10%" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100">
                        </div>
                    </div>
                    @elseif($invoice->status == 1)
                    @php
                      $percentage = ($invoice->panjar_amount / $invoice->total_amount) * 100;
                    @endphp
                    <div class="progress">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                            {{ number_format($percentage, 2) }}%
                        </div>
                    </div>
                    @elseif($invoice->status == 2)
                    @php
                      $percentage = ($invoice->panjar_amount / $invoice->total_amount) * 100;
                    @endphp
                    <div class="progress">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                            {{ number_format($percentage, 2) }}%
                        </div>
                    </div>
                    @endif
                  </td>
                  <td>
                    <div class="dropdown">
                      <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                          <i class="bx bx-dots-vertical-rounded"></i>
                      </button>
                      <div class="dropdown-menu">
                          <a class="dropdown-item" href="{{ url('/invoice/add') }}?invoiceNumber={{ $invoice->invoice_number }}&customerUuid={{ $invoice->customer_uuid }}" target="_blank"><i class="bx bx-edit-alt me-1"></i> Lihat Invoice</a>
                      </div>
                    </div>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>            
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('footer-script')  
  <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/bundle/popular.min.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/plugin-bootstrap5/index.min.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/plugin-auto-focus/index.min.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/cleavejs/cleave.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/cleavejs/cleave-phone.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
<script>
  @if(session('response'))
      var response = @json(session('response'));
      showSweetAlert(response);
  @endif
</script>  
@endpush
