@extends('Index/app')

@push('head-script')
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/css/pages/app-invoice.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/animate-css/animate.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
@endpush


@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="row invoice-add">
      <div class="col-lg-12 col-12 mb-lg-0 mb-4">
        <div class="card invoice-preview-card">
          <div class="card-body">
            <div class="row p-sm-3 p-0">
              <div class="col-md-6 mb-md-0 mb-4">
                <div class="d-flex svg-illustration mb-4 gap-2">
                  <span class="app-brand-logo demo">
                    <img src="/assets/img/icons/brands/ami-logo.png" alt="AMI Fast Logo" width="40">
                </span>
                  <span class="app-brand-text demo text-body fw-bold">Atjeh Mediatama Indonesia</span>
                </div>
                <p class="mb-1">Jl. Medan-B.Aceh, Mns. Mee Kandang, Kec. Muara Dua</p>
                <p class="mb-1">Lhokseumawe, Aceh, 24351, Indonesia</p>
                <p class="mb-0">+62 (811) 6856 6605</p>
              </div>
              <div class="col-md-6">
                <dl class="row mb-2">
                  <dt class="col-sm-6 mb-2 mb-sm-0 text-md-end">
                    <span class="h4 text-capitalize mb-0 text-nowrap">Reference #</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                      <div class="w-px-150">
                          <input type="text" class="form-control" disabled placeholder="{{$transaction->reference_number}}" value="{{$transaction->reference_number}}" />
                      </div>
                  </dd>
                  <dt class="col-sm-6 mb-2 mb-sm-0 text-md-end">
                    <span class="h4 text-capitalize mb-0 text-nowrap">ID #</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                      <div class="w-px-150">
                          <input type="text" class="form-control" disabled placeholder="{{$transactionId}}" value="{{$transactionId}}" id="itemId" data-invoice-number="{{$transactionId}}" />
                      </div>
                  </dd>                               
                </dl>
              </div>
            </div>     
            <hr class="my-4 mx-n4" />
            <div class="row p-sm-3 p-0">           
              <form class="source-item py-sm-3" id="myForm" action="{{ route('editTransaction') }}" method="post">
                @csrf                
                <div class="mb-3 d-flex border rounded position-relative pe-0">
                  <div class="row w-100 m-0 p-3">
                    <div class="col-md-12 col-12 mb-md-0 mb-3 ps-md-0">
                      <label for="source_receiver" class="form-label mb-2">Sumber Transaksi</label>
                      <input type="text" class="form-control item-name mb-2" readonly name="source_receiver" id="source_receiver" placeholder="Kode Barang / Jasa" value="{{$transaction->source_receiver}}">
                    </div>
                    <div class="col-md-12 col-12 mb-md-0 mb-3 ps-md-0">
                      <label for="transaction_amount" class="form-label mb-2">Jumlah Transaksi</label>
                      <div class="input-group input-group-merge">
                        <span class="input-group-text">Rp</span>
                        <input type="text" class="form-control" name="transaction_amount" id="transaction_amount" placeholder="100" value="{{number_format($transaction->transaction_amount, 0)}}" oninput="formatCurrency()" />
                        <span class="input-group-text">.00</span>
                      </div>
                    </div>
                    <div class="col-md-12 col-12 mb-md-0 mb-3 ps-md-0">
                        <label for="payment_method" class="form-label mb-2">Metode Pembayaran</label>
                        <select class="form-select item-name mb-2" name="payment_method" id="payment_method">
                            <option value="Transfer" {{ $transaction->payment_method === 'Transfer' ? 'selected' : '' }}>Transfer</option>
                            <option value="Cash" {{ $transaction->payment_method === 'Cash' ? 'selected' : '' }}>Cash</option>
                        </select>
                    </div>
                    <div class="col-md-12 col-12 mb-md-0 mb-3 ps-md-0">
                        <label for="transaction_date" class="form-label mb-2">Tanggal Transaksi</label>
                        <input type="date" class="form-control item-name mb-2" name="transaction_date" id="transaction_date" value="{{ date('Y-m-d', strtotime($transaction->transaction_date)) }}">
                    </div>                    
                  </div>
                </div>
                <input type="hidden" name="id" id="id" value="{{$transactionId}}">
                <input type="hidden" name="invoiceNumber" id="invoiceNumber" value="{{$invoiceNumber}}">
                <input type="hidden" name="customerUuid" id="customerUuid" value="{{$customerUuid }}">
                <div class="row justify-content-center"><!-- Menggunakan 'justify-content-center' untuk membuat row menjadi pusat -->
                    <div class="col-12"><!-- Menggunakan col-12 agar tombol berada dalam satu kolom pada semua ukuran perangkat -->
                        <button type="submit" class="btn btn-success d-block mt-3 mx-auto" style="width: 200px;">Edit Transaksi</button><!-- Menetapkan lebar maksimum -->
                    </div>
                  </div>
              </form>
              
            </div>
             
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
<script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')    
    <script src="{{ asset('assets') }}/js/sweaty.js"></script>    
    <script>
        function formatCurrency() {
            // Mengambil nilai input
            var input = document.getElementById('transaction_amount');
    
            // Mengambil hanya digit dari input
            var value = input.value.replace(/[^\d]/g, '');
    
            // Format angka sebagai mata uang tanpa simbol "Rp"
            var formattedValue = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(value);
    
            // Mengatur kembali nilai input dengan format mata uang tanpa simbol "Rp"
            input.value = formattedValue.replace('Rp', '');
        }
    </script>
    
    <script>
        @if(session('response'))
            var response = @json(session('response'));
            showSweetAlert(response);
        @endif
    </script>
@endpush
