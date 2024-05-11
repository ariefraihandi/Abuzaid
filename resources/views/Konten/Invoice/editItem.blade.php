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
                    <span class="h4 text-capitalize mb-0 text-nowrap">Invoice #</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                      <div class="w-px-150">
                          <input type="text" class="form-control" disabled placeholder="{{$invoiceNumber}}" value="{{$invoiceNumber}}" id="invoiceId" data-invoice-number="{{$invoiceNumber}}" />
                      </div>
                  </dd>
                  <dt class="col-sm-6 mb-2 mb-sm-0 text-md-end">
                    <span class="h4 text-capitalize mb-0 text-nowrap">Item #</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                      <div class="w-px-150">
                          <input type="text" class="form-control" disabled placeholder="{{$itemId}}" value="{{$itemId}}" id="itemId" data-invoice-number="{{$itemId}}" />
                      </div>
                  </dd>                               
                </dl>
              </div>
            </div>     
            <hr class="my-4 mx-n4" />
            <div class="row p-sm-3 p-0">
              <form class="source-item py-sm-3" id="myForm" action="{{ route('updateItem') }}" method="post">
                @csrf
                <div class="mb-3">
                  <div class="d-flex border rounded position-relative pe-0">
                    <div class="row w-100 m-0 p-3">
                      <div class="col-md-5 col-12 mb-md-0 mb-3 ps-md-0">
                        <p class="mb-2">Item</p>
                        <select id="select2Product" class="select2 form-select" data-allow-clear="true">                        
                      </select>       
                      <div class="mb-3"></div>
                        <input type="text" class="form-control item-name mb-2" name="kode_barang" id="kode_barang" placeholder="Kode Barang / Jasa" value="{{$itemInvoice->kode_barang}}">
                        <input type="text" class="form-control item-name mb-2" name="barang" id="barang" placeholder="Barang / Jasa" value="{{$itemInvoice->barang}}">
                        <textarea class="form-control mb-2" name="deskripsi" id="deskripsi" rows="2" placeholder="Deskripsi" value="{{$itemInvoice->deskripsi}}">{{$itemInvoice->deskripsi}}</textarea>
                        <div class="col-12">
                          <span>Ukuran:</span>
                          <div class="d-flex align-items-center">
                            <div class="input-group input-group-merge me-2">
                              <input type="text" class="form-control item-code" name="ukurana" id="ukurana" value="{{$itemInvoice->ukurana}}" oninput="calculateTotal()">
                              <span class="input-group-text">cm</span>
                            </div>
                            <span class="me-2">x</span>
                            <div class="input-group input-group-merge">
                              <input type="text" class="form-control item-code" name="ukuranb" id="ukuranb" value="{{$itemInvoice->ukuranb}}" oninput="calculateTotal()">
                              <span class="input-group-text">cm</span>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-3 col-12 mb-md-0 mb-3">
                        <p class="mb-2">Cost</p>
                        <div class="input-group input-group-merge">
                          <span class="input-group-text">Rp</span>
                          <input type="text" class="form-control" name="harga_satuan" id="harga_satuan" placeholder="100" value="{{number_format($itemInvoice->harga_satuan, 0)}}" oninput="formatCurrency(this, 'harga_satuan'); calculateTotal()" />
                          <span class="input-group-text">.00</span>
                        </div>
                        <div>
                          <span>Discount:</span>
                          <div class="input-group input-group-merge">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control" name="discount" id="discount" value="{{$itemInvoice->discount}}" oninput="formatCurrency(this, 'discount'); calculateTotal()">
                            <span class="input-group-text">.00</span>
                          </div>
                          <span>Pajak:</span>
                          <div class="input-group input-group-merge">
                            <input type="text" class="form-control" name="tax" id="tax" value="{{$itemInvoice->tax}}" oninput="calculateTotal()">
                            <span class="input-group-text">%</span>
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="invoice_id" id="invoice_id" value="{{$invoiceNumber}}">
                      <input type="hidden" name="uuid" id="uuid" value="{{$customerUuid }}">
                      <input type="hidden" name="id" id="id" value="{{$itemInvoice->id}}">
                      <div class="col-md-2 col-12 mb-md-0 mb-3">
                        <p class="mb-2">Qty</p>
                        <input type="number" class="form-control item-code mb-2" name="qty" id="qty" value="{{$itemInvoice->qty}}" placeholder="1" oninput="calculateTotal()" />
                      </div>
                      <div class="col-md-2 col-12 pe-0">
                        <p class="mb-2">Total</p>                        
                        <p class="mb-0">
                          <span id="total">
                            Rp. {{ number_format(($itemInvoice->harga_satuan * $itemInvoice->qty * $itemInvoice->ukuran - $itemInvoice->discount) * $itemInvoice->tax + ($itemInvoice->harga_satuan * $itemInvoice->qty * $itemInvoice->ukuran - $itemInvoice->discount), 2) }}
                          </span>
                        </p>
                      
                      </div>
                    </div>
                  </div>
                </div>
                <div class="row justify-content-center"><!-- Menggunakan 'justify-content-center' untuk membuat row menjadi pusat -->
                  <div class="col-12"><!-- Menggunakan col-12 agar tombol berada dalam satu kolom pada semua ukuran perangkat -->
                      <button type="submit" class="btn btn-success d-block mt-3 mx-auto" style="width: 200px;">Edit Item</button><!-- Menetapkan lebar maksimum -->
                      <a href="http://127.0.0.1:8000/invoice/add?invoiceNumber={{$invoiceNumber}}&customerUuid={{$customerUuid }}" class="btn btn-warning d-block mt-3 mx-auto" style="width: 200px;">Kembali</a><!-- Tambahkan tombol baru dengan tautan eksternal -->
                  </div>
              </div>
              
              
              </form>
            </div>
            <hr class="mx-n4" />
            <div class="card">
              <div class="card-datatable table-responsive">   
                <table id="example" class="table border-top" style="text-align: center; font-size: 0.8rem;">
                  <thead>
                    <tr>
                        <th>No</th>
                        <th>Deskripsi</th>
                        <th>Action</th>
                        <th>Ukuran</th>
                        <th>Volume</th>
                        <th>QTY</th>
                        <th>Harga Satuan</th>
                        <th>Disc</th>
                        <th>Sub Total</th>
                    </tr>
                  </thead>
                </table> 
              </div>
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
    <script src="{{ asset('assets') }}/js/app-invoiceitem-add.js"></script>
    <script>
      $(document).ready(function() {
          $('#example').DataTable({
              processing: true,
              serverSide: true,
              searching: true,
              ordering: false,
              ajax: {
                  url: '{{ route('get.invoice.items', ['invNumber' => $invoiceNumber]) }}',
                  type: 'GET'
              },
              columns: [
                  { data: 'no', name: 'no' },
                  { data: 'deskripsi', name: 'deskripsi' },
                  { data: 'action', name: 'action' },
                  { data: 'ukuran', name: 'ukuran' },
                  { data: 'volume', name: 'volume' },
                  { data: 'qty', name: 'qty' },
                  { data: 'harga_satuan', name: 'harga_satuan' },
                  { data: 'disc', name: 'disc' },
                  { data: 'sub_total', name: 'sub_total' },
              ]
          });
      });
  </script>
  
    <script>
        var invoiceNumber = '{{ $invoiceNumber }}';
        @if(session('response'))
            var response = @json(session('response'));
            showSweetAlert(response);
        @endif
    </script>
@endpush
