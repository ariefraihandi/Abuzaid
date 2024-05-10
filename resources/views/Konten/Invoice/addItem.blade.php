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
      <div class="col-lg-9 col-12 mb-lg-0 mb-4">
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
                    <span class="fw-normal">Date:</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                    <div class="w-px-150">
                      <input type="date" class="form-control" id="created_at" name="created_at" value="{{$created_at}}" placeholder="{{$created_at}}" />
                    </div>
                  </dd>
                  <dt class="col-sm-6 mb-2 mb-sm-0 text-md-end">
                    <span class="fw-normal">Due Date:</span>
                  </dt>
                  <dd class="col-sm-6 d-flex justify-content-md-end">
                    <div class="w-px-150">
                      <input type="date" class="form-control" id="due_date" name="due_date" value="{{$dueDate}}" placeholder="{{$dueDate}}" />
                    </div>
                  </dd>                  
                </dl>
              </div>
            </div>     
            <hr class="my-4 mx-n4" />
            <div class="row p-sm-3 p-0">
              <div class="col-md-6 col-sm-5 col-12 mb-sm-0 mb-4">
                <h6 class="pb-2">Invoice To:</h6>
                <p class="mb-1">
                  <?php
                  if ($customerData->customer_type == 'individual') {
                  } else {                     
                      echo ucfirst($customerData->customer_type) . ':';
                  }
                  ?>
                </p>
                <p class="mb-1">{{ $customerData->name }}</p>
                <p class="mb-0">{{ $customerData->email}}</p>
                <p class="mb-1">{{ $customerData->phone }}</p>
                <p class="mb-1">{{ $customerData->address}} - {{ $customerData->country}}</p>
              </div>
              <div class="col-md-6 col-sm-7">
                <h6 class="pb-2">Bill To:</h6>
                <table>
                  <tbody>
                    <tr>
                      <td class="pe-3">Tagihan:</td>
                      <td>{{$total_amount}}</td>
                    </tr>
                    <tr>
                      <td class="pe-3">Bank:</td>
                      <td>Bank Syariah Indonesia (BSI)</td>
                    </tr>
                    <tr>
                      <td class="pe-3">A.N:</td>
                      <td>Dedy Maulana</td>
                    </tr>
                    <tr>
                      <td class="pe-3">No Rek:</td>
                      <td>7222377848</td>
                    </tr>
                  </tbody>
                </table>
              </div>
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
            <hr class="my-4 mx-n4" />
              
            <form class="source-item py-sm-3" id="myForm" action="{{ route('addItemInvoice') }}" method="post">
              @csrf
              <div class="mb-3">
                <div class="d-flex border rounded position-relative pe-0">
                  <div class="row w-100 m-0 p-3">
                    <div class="col-md-5 col-12 mb-md-0 mb-3 ps-md-0">
                      <p class="mb-2">Item</p>
                      <select id="select2Product" class="select2 form-select" data-allow-clear="true">                        
                    </select>       
                    <div class="mb-3"></div>
                      <input type="text" class="form-control item-name mb-2" name="kode_barang" id="kode_barang" placeholder="Kode Barang / Jasa">
                      <input type="text" class="form-control item-name mb-2" name="barang" id="barang" placeholder="Barang / Jasa">
                      <textarea class="form-control mb-2" name="deskripsi" id="deskripsi" rows="2" placeholder="Deskripsi"></textarea>
                      <div class="col-12">
                        <span>Ukuran:</span>
                        <div class="d-flex align-items-center">
                          <div class="input-group input-group-merge me-2">
                            <input type="text" class="form-control item-code" name="ukurana" id="ukurana" value="0" oninput="calculateTotal()">
                            <span class="input-group-text">cm</span>
                          </div>
                          <span class="me-2">x</span>
                          <div class="input-group input-group-merge">
                            <input type="text" class="form-control item-code" name="ukuranb" id="ukuranb" value="0" oninput="calculateTotal()">
                            <span class="input-group-text">cm</span>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-3 col-12 mb-md-0 mb-3">
                      <p class="mb-2">Cost</p>
                      <div class="input-group input-group-merge">
                        <span class="input-group-text">Rp</span>
                        <input type="text" class="form-control" name="harga_satuan" id="harga_satuan" placeholder="100" oninput="formatCurrency(this, 'harga_satuan'); calculateTotal()" />
                        <span class="input-group-text">.00</span>
                      </div>
                      <div>
                        <span>Discount:</span>
                        <div class="input-group input-group-merge">
                          <span class="input-group-text">Rp</span>
                          <input type="text" class="form-control" name="discount" id="discount" value="0" oninput="formatCurrency(this, 'discount'); calculateTotal()">
                          <span class="input-group-text">.00</span>
                        </div>
                        <span>Pajak:</span>
                        <div class="input-group input-group-merge">
                          <input type="text" class="form-control" name="tax" id="tax" value="0" oninput="calculateTotal()">
                          <span class="input-group-text">%</span>
                        </div>
                      </div>
                    </div>
                    <input type="hidden" name="invoice_id" id="invoice_id" value="{{$invoiceNumber}}">
                    <input type="hidden" name="uuid" id="uuid" value="{{$customerUuid }}">
                    <div class="col-md-2 col-12 mb-md-0 mb-3">
                      <p class="mb-2">Qty</p>
                      <input type="number" class="form-control item-code mb-2" name="qty" id="qty" placeholder="1" oninput="calculateTotal()" />
                    </div>
                    <div class="col-md-2 col-12 pe-0">
                      <p class="mb-2">Total</p>
                      <p class="mb-0"><span id="total">0</span></p>
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-12">
                  <button type="submit" class="btn btn-success btn-save">Tambah Item</button>
                </div>
              </div>
            </form>
            
            <hr class="my-4" />
            <div class="row py-sm-3">
              <div class="col-md-6 mb-md-0 mb-3">
                <input
                  type="text"
                  class="form-control"
                  id="invoiceMsg"
                  value="Terima kasih atas pembelian Anda! " />
              </div>
              <div class="col-md-6 d-flex justify-content-end">
                <div class="invoice-calculations">
                  <div class="d-flex justify-content-between mb-2">
                    <span class="w-px-100">Total Tagihan:</span>
                    <span class="fw-medium">{{$subtotal}}</span>
                  </div>
                  @if ($discount != 'Rp. 0.00')
                  <div class="d-flex justify-content-between mb-2">
                    <span class="w-px-100">Discount:</span>
                    <span class="fw-medium">{{$discount}}</span>
                  </div>
                  @endif
                  @if ($tax != '0%')
                    <div class="d-flex justify-content-between mb-2">
                      <span class="w-px-100">Pajak:</span>
                      <span class="fw-medium">{{$tax}}</span>
                    </div>
                  @endif
                  @if ($panjar != 'Rp. 0.00' && $panjar != $subtotal)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="w-px-100">Panjar:</span>
                        <span class="fw-medium">{{ $panjar }}</span>
                    </div>
                    <hr />
                    <div class="d-flex justify-content-between">
                        <span class="w-px-100">Sisa Tagihan:</span>
                        <span class="fw-medium">{{$total_amount}}</span>
                    </div>
                @else
                    <hr />
                    <div class="d-flex justify-content-between">
                        <span class="w-px-100">Sudah Bayar:</span>
                        <span class="fw-medium">{{$panjar}}</span>
                    </div>
                @endif
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-12">
                <div class="mb-3">
                  <label for="note" class="form-label fw-medium">Note:</label>
                  <textarea class="form-control" rows="2" id="note" value="{{$note}}">{{$note}}</textarea>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- /Invoice Add-->
      <!-- Transaksi -->
        <div class="col-lg-3 col-12 invoice-actions">
          <div class="card mb-4">
            <div class="card-body">
              <button class="btn btn-primary d-grid w-100 mb-3" data-bs-toggle="modal" data-bs-target="#metodebayar{{$invoiceNumber}}">
                <span class="d-flex align-items-center justify-content-center text-nowrap"><i class="bx bx-money bx-xs me-1"></i>
                  Bayar
                </span>
              </button>            
              <a href="/print/{{ $invoiceNumber }}" target="_blank" class="btn btn-label-secondary d-grid w-100 mb-3">
                <span class="d-flex align-items-center justify-content-center text-nowrap">
                    <i class="bx bx-download bx-xs me-1"></i>
                    Download
                </span>
              </a>
              <a href="{{ url('/send-invoice?invoiceNumber='.$invoiceNumber.'&customerUuid='.$customerData->uuid.'') }}" target="_blank" class="btn btn-success d-grid w-100 mb-3">
                <span class="d-flex align-items-center justify-content-center text-nowrap">
                    <i class="bx bx-send bx-xs me-1"></i>
                    Kirim Invoice
                </span>
              </a>
              <a href="{{ route("deleteInvoice") }}?invoiceNumber={{$invoiceNumber}}" class="btn btn-label-danger d-grid w-100 mb-3" onclick="return confirm('Are you sure?')">
                <span class="d-flex align-items-center justify-content-center text-nowrap">
                    <i class="bx bx-trash bx-xs me-1"></i>
                    Hapus
                </span>
              </a>
              <a href="{{ route('invoice.list') }}" class="btn btn-warning d-grid w-100 mb-3">
                <span class="d-flex align-items-center justify-content-center text-nowrap">
                  <i class="bx bxs-left-arrow-circle bx-xs me-1"></i>
                  Back
                </span>
              </a>
            </div>
          </div>
          <div class="card">
            <h5 class="card-header">Riwayat Pembayaran</h5>
            <div class="card-body">
              <div class="table-responsive text-nowrap">
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th style="text-align: center;">Status</th>
                      <th style="text-align: center;">Aksi</th>                      
                    </tr>
                  </thead>
                  <tbody>
                      @forelse ($transactions as $transaction)
                          <tr style="text-align: center;">
                              <td>
                                <span class="badge bg-label-{{ ($transaction->status == 1) ? 'primary' : (($transaction->status == 2) ? 'info' : 'success') }} me-1">
                                  {{ ($transaction->status == 1) ? 'Panjar' : (($transaction->status == 2) ? 'Partial' : 'Lunas') }}
                              </span>
                              <br>Rp. {{ number_format($transaction->transaction_amount) }}</td>
                              <td>
                                <a href="#" class="text-body" data-bs-toggle="modal" data-bs-target="#editTransactionModal{{$transaction->id}}">
                                  <i class="bx bxs-message-square-edit"></i>
                                </a>                            
                                <a href="#" class="text-body" onclick="confirmDelete('/delete/trans?id={{ $transaction->id }}', 'barang')">
                                  <i class="bx bx-trash"></i>
                                </a>                                           
                              </td>
                          </tr>
                      @empty
                          <tr>
                              <td colspan="3" class="text-center">Belum Ada Transaksi</td>
                          </tr>
                      @endforelse
                  </tbody>
                </table>            
              </div>
            </div>
          </div>
        </div>
      <!-- /Transaksi -->
    </div>
  </div>
  
<!-- Modal metodebayar -->
  @foreach($invoices as $data)
    <div class="modal fade" id="metodebayar{{ $data->invoice_number  }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-simple">
            <div class="modal-content p-3 p-md-5">
                <div class="modal-body">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="text-center mb-4">
                        <h3 class="mb-2">Bayar Tagihan </h3>                    
                        <p for="total_amount_display">Total Invoice {{ $data->invoice_name }} No #{{ $data->invoice_number  }}</p>
                        
                          @if ($data->invoice_panjar_amount != 0)
                          <h3>Tagihan Rp. {{ number_format($data->total_amount, 0, ',', '.') }}</h3>
                          @else
                          <h3>Tagihan Rp. {{ number_format($data->total_amount - $data->panjar_amount, 0, ',', '.') }}</h3>
                          @endif
                
                    </div>
                    
                    <form id="cashForm{{ $data->invoice_number }}" action="{{ route('bayarInvoice') }}" method="POST">
                        @csrf
                        <div class="row mb-4">
                        
                          <div class="col-md mb-md-0 mb-3">
                              <div class="form-check custom-option custom-option-icon">
                                  <label class="form-check-label custom-option-content" for="customRadioCash{{ $data->invoice_number }}">
                                      <span class="custom-option-body">
                                          <i class="bx bx-money"></i>
                                          <span class="custom-option-title">Cash</span>
                                      </span>
                                      <input name="methode" class="form-check-input" type="radio" value="1" id="customRadioCash{{ $data->invoice_number }}" required />
                                  </label>
                              </div>
                          </div>
                          <div class="col-md mb-md-0 mb-3">
                              <div class="form-check custom-option custom-option-icon">
                                  <label class="form-check-label custom-option-content" for="customRadioTransfer{{ $data->invoice_number }}">
                                      <span class="custom-option-body">
                                          <i class="bx bx-credit-card"></i>
                                          <span class="custom-option-title">Transfer</span>
                                      </span>
                                      <input name="methode" class="form-check-input" type="radio" value="2" id="customRadioTransfer{{ $data->invoice_number }}" required />
                                  </label>
                              </div>
                          </div>
                        </div>                  
                      <!-- Inputan untuk total bayar -->
                      <div class="mb-4">
                        <label for="total_amount_input_cash{{ $data->invoice_number }}">Total Bayar:</label>
                        <div class="input-group input-group-merge">
                            <span class="input-group-text">Rp.</span>
                            <input type="text" class="form-control total-amount-input" oninput="formatCurrency(this, 'total_amount_input_cash{{ $data->invoice_number }}', {{ $data->total_amount }}, {{ $data->panjar_amount }}, 'sisa_cash_cash{{ $data->invoice_number }}'); updateSisa('total_amount_input_cash{{ $data->invoice_number }}', {{ $data->total_amount }}, {{ $data->panjar_amount }}, 'sisa_cash_cash{{ $data->invoice_number }}');" placeholder="100" name="total_amount_input" id="total_amount_input_cash{{ $data->invoice_number }}" value="" />
                            <span class="input-group-text">.00</span>
                        </div>
                      </div>
                      <!-- Inputan untuk sisa pembayaran -->
                      <div class="mb-4">
                        <label for="sisa_cash_cash{{ $data->invoice_number }}">Sisa:</label>
                        <input type="text" class="form-control" name="sisa" id="sisa_cash_cash{{ $data->invoice_number }}" value="Rp. 0" readonly />
                      </div>
                      <input type="hidden" class="form-control" name="invoice_number" value="{{ $data->invoice_number }}" />
                      <input type="hidden" name="uuid" id="uuid" value="{{ $customerUuid }}">
                      <input type="hidden" name="total_amount" id="total_amount" value="{{ number_format($data->total_amount - $data->panjar_amount, 0, ',', '.') }}">
                      <button type="submit" class="btn btn-success px-3 px-sm-4">
                        <span class="align-middle">Bayar</span><i class="bx bx-money-withdraw bx-xs ms-1 scaleX-n1-rtl"></i>
                      </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
  @endforeach
<!--/ Modal Metodebayar -->

<!-- Edit Transaksi -->
  @foreach($transdetil as $item)
    <div class="modal fade" id="editTransactionModal{{$item->id}}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered1 modal-simple modal-add-new-transaction">
        <div class="modal-content p-3 p-md-5">
          <div class="modal-body">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="text-center mb-4">
              <h3>Edit Transaction</h3>
              <p>Add new transaction details</p>
            </div>
            <form id="addNewTransactionForm" class="row g-3" action="{{ route('editTransaction') }}" method="POST">
              @csrf
              <div class="col-12">
                <label class="form-label" for="tanggalTransaksi">Transaction Date</label>
                <input type="date" id="tanggalTransaksi" name="tanggalTransaksi" class="form-control" value="{{ \Carbon\Carbon::parse($item->transaction_date)->format('Y-m-d') }}" />
              </div>
              <div class="col-12">
                <label class="form-label" for="amount">Jumlah</label>
                <input type="text" id="amount" name="amount" class="form-control" value="{{number_format($item->transaction_amount),0}}" />
              </div>
            
              <input type="hidden" class="form-control" id="id" name="id" value="{{$item->id}}" />
              <input type="hidden" class="form-control" id="invoice_number" name="invoice_number" value="{{$item->reference_number}}" />
              <div class="col-12 text-center">
                  <button type="submit" class="btn btn-primary me-sm-3 me-1 mt-3">Submit</button>
                  <button type="reset" class="btn btn-label-secondary btn-reset mt-3" data-bs-dismiss="modal" aria-label="Close">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endforeach
<!--/ Edit Transaksi -->

<!-- Modal Edit Item -->
  {{-- @foreach($itemInvoice as $it)
    <div class="modal fade" id="editModal{{ $it->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $it->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editModalLabel{{ $it->id }}">Edit Item</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <!-- Your form goes here -->
            <form class="source-item py-sm-3" id="editForm{{ $it->id }}" action="{{ route('updateItem') }}" method="post">
              @csrf
              <div class="mb-3">
                <div class="d-flex border rounded position-relative pe-0">
                  <div class="row w-100 m-0 p-3">
                    <div class="col-md-3 col-12 mb-md-0 mb-3 ps-md-0">
                      <p class="mb-2">Item</p>
                      <div class="mb-3"></div>
                      <input type="text" class="form-control item-name mb-2" name="kode_barang" id="kode_barang" value="{{ $it->kode_barang }}" placeholder="Kode Barang / Jasa">
                      <input type="text" class="form-control item-name mb-2" name="barang" id="barang" value="{{ $it->barang }}" placeholder="Barang / Jasa">
                      <textarea class="form-control mb-2" name="deskripsi" id="deskripsi" rows="2" placeholder="Deskripsi">{{ $it->deskripsi }}</textarea>
                      <div class="col-12">
                        <span>Ukuran:</span>
                        <div class="d-flex align-items-center">
                          <div class="input-group input-group-merge me-2">
                            <input type="text" class="form-control item-code" name="ukura" id="ukura" value="{{ $it->ukurana }}" oninput="calculateTotal()">
                            <span class="input-group-text">cm</span>
                          </div>
                          <span class="me-2">x</span>
                          <div class="input-group input-group-merge">
                            <input type="text" class="form-control item-code" name="ukurb" id="ukurb" value="{{ $it->ukuranb }}" oninput="calculateTotal()">
                            <span class="input-group-text">cm</span>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-3 col-12 mb-md-0 mb-3">
                      <p class="mb-2">Cost</p>
                      <div class="input-group input-group-merge">
                        <span class="input-group-text">Rp</span>
                        <input type="text" class="form-control" name="satuan" id="satuan" value="{{ number_format($it->harga_satuan), 0 }}" placeholder="100" />
                        <span class="input-group-text">.00</span>
                      </div>
                      <div>
                        <span>Discount:</span>
                        <div class="input-group input-group-merge">
                          <span class="input-group-text">Rp</span>
                          <input type="text" class="form-control" name="disc" id="disc" value="{{ $it->discount }}">
                          <span class="input-group-text">.00</span>
                        </div>
                        <span>Pajak:</span>
                        <div class="input-group input-group-merge">
                          <input type="text" class="form-control" name="pajak" id="pajak" value="{{ $it->tax }}"">
                          <span class="input-group-text">%</span>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-3 col-12 mb-md-0 mb-3">
                      <p class="mb-2">Qty</p>
                      <input type="number" class="form-control item-code mb-2" name="jumlah" id="jumlah" value="{{ $it->qty }}" placeholder="1" />
                    </div>
                    <div class="col-md-3 col-12 mb-md-0 mb-3">
                      <p class="mb-2">Sub Total</p>
                      <div class="input-group input-group-merge">
                        <span class="input-group-text">Rp</span>
                        <input type="text" class="form-control" name="sub_total" id="sub_total" readonly value="{{ number_format((($it->harga_satuan * $it->qty * $it->ukuran) - $it->discount) * $it->tax + ($it->harga_satuan * $it->qty * $it->ukuran) - $it->discount, 0) }}" placeholder="100" />
                        <span class="input-group-text">.00</span>                                         
                      </div>
                    </div>
                    <input type="hidden" class="form-control item-name mb-2" name="id" id="id" value="{{ $it->id }}">
                    <input type="hidden" name="invoice_id" id="invoice_id" value="{{ $invoiceNumber }}">
                    <input type="hidden" name="uuid" id="uuid" value="{{ $customerUuid }}">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-12">
                  <button type="submit" class="btn btn-success btn-save">Update Item</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endforeach --}}
<!-- //Modal Edit Item -->

<!-- Modal Edit Item -->
@foreach($itemInvoice as $it)
<div class="modal fade" id="editModal{{ $it->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $it->id }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel{{ $it->id }}">Edit Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <!-- Your form goes here -->
        <form class="source-item py-sm-3" id="editForm{{ $it->id }}" action="{{ route('updateItem') }}" method="post">
          @csrf
          <div class="mb-3">
            <div class="d-flex border rounded position-relative pe-0">
              <div class="row w-100 m-0 p-3">
                <div class="col-md-3 col-12 mb-md-0 mb-3 ps-md-0">
                  <p class="mb-2">Item</p>
                  <div class="mb-3"></div>
                  <input type="text" class="form-control item-name mb-2" name="kode_barang" id="kode_barang{{ $it->id }}" value="{{ $it->kode_barang }}" placeholder="Kode Barang / Jasa">
                  <input type="text" class="form-control item-name mb-2" name="barang" id="barang{{ $it->id }}" value="{{ $it->barang }}" placeholder="Barang / Jasa">
                  <textarea class="form-control mb-2" name="deskripsi" id="deskripsi{{ $it->id }}" rows="2" placeholder="Deskripsi">{{ $it->deskripsi }}</textarea>
                  <div class="col-12">
                    <span>Ukuran:</span>
                    <div class="d-flex align-items-center">
                      <div class="input-group input-group-merge me-2">
                        <input type="text" class="form-control item-code" name="ukura" id="ukura{{ $it->id }}" value="{{ $it->ukurana }}" oninput="calculateTotal()">
                        <span class="input-group-text">cm</span>
                      </div>
                      <span class="me-2">x</span>
                      <div class="input-group input-group-merge">
                        <input type="text" class="form-control item-code" name="ukurb" id="ukurb{{ $it->id }}" value="{{ $it->ukuranb }}" oninput="calculateTotal()">
                        <span class="input-group-text">cm</span>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3 col-12 mb-md-0 mb-3">
                  <p class="mb-2">Cost</p>
                  <div class="input-group input-group-merge">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control" name="satuan" id="satuan{{ $it->id }}" value="{{ number_format($it->harga_satuan, 0) }}" placeholder="100" />
                    <span class="input-group-text">.00</span>
                  </div>
                  <div>
                    <span>Discount:</span>
                    <div class="input-group input-group-merge">
                      <span class="input-group-text">Rp</span>
                      <input type="text" class="form-control" name="disc" id="disc{{ $it->id }}" value="{{ $it->discount }}">
                      <span class="input-group-text">.00</span>
                    </div>
                    <span>Pajak:</span>
                    <div class="input-group input-group-merge">
                      <input type="text" class="form-control" name="pajak" id="pajak{{ $it->id }}" value="{{ $it->tax }}">
                      <span class="input-group-text">%</span>
                    </div>
                  </div>
                </div>
                <div class="col-md-3 col-12 mb-md-0 mb-3">
                  <p class="mb-2">Qty</p>
                  <input type="number" class="form-control item-code mb-2" name="jumlah" id="jumlah{{ $it->id }}" value="{{ $it->qty }}" placeholder="1" />
                </div>
                <div class="col-md-3 col-12 mb-md-0 mb-3">
                  <p class="mb-2">Sub Total</p>
                  <div class="input-group input-group-merge">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control" name="sub_total" id="sub_total{{ $it->id }}" readonly value="{{ number_format((($it->harga_satuan * $it->qty * $it->ukuran) - $it->discount) * $it->tax + ($it->harga_satuan * $it->qty * $it->ukuran) - $it->discount, 0) }}" placeholder="100" />
                    <span class="input-group-text">.00</span>
                  </div>
                </div>
                <input type="hidden" class="form-control item-name mb-2" name="id" id="id{{ $it->id }}" value="{{ $it->id }}">
                <input type="hidden" name="invoice_id" id="invoice_id{{ $it->id }}" value="{{ $invoiceNumber }}">
                <input type="hidden" name="uuid" id="uuid{{ $it->id }}" value="{{ $customerUuid }}">
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-12">
              <button type="submit" class="btn btn-success btn-save">Update Item</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endforeach
<!-- //Modal Edit Item -->



@endsection

@push('footer-script')  
<script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
    <script src="{{ asset('assets') }}/js/addItemConfig.js"></script>
    <script src="{{ asset('assets') }}/js/app-invoiceitem-add.js"></script>
    <script>
      function formatNumberInput(inputElement) {
        var value = inputElement.value.replace(/[^\d]/g, ''); // Hapus semua karakter kecuali angka
        var formattedValue = parseFloat(value).toLocaleString('en-US'); // Format nilai dengan tanda koma sebagai separator desimal
        inputElement.value = formattedValue; // Tempelkan kembali nilai yang diformat ke dalam input
      }
    
      function calculateSubTotal() {
        // Ambil nilai input
        var ukuranA = (parseFloat(document.getElementById('ukura{{ $it->id }}').value) || 0) / 100;
        var ukuranB = (parseFloat(document.getElementById('ukurb{{ $it->id }}').value) || 0) / 100;
        var hargaSatuanInput = document.getElementById('satuan{{ $it->id }}');
        formatNumberInput(hargaSatuanInput); // Format kembali nilai input harga satuan
        var hargaSatuan = parseFloat(hargaSatuanInput.value.replace(/[^\d.-]+/g, '')) || 0; // Perhatikan penggunaan ekspresi reguler yang berbeda di sini
        var discount = parseFloat(document.getElementById('disc{{ $it->id }}').value.replace(/[^\d.-]+/g, '')) || 0;
        var tax = parseFloat(document.getElementById('pajak{{ $it->id }}').value) || 0;
        var qty = parseInt(document.getElementById('jumlah{{ $it->id }}').value) || 0;
    
        // Hitung subtotal
        var subTotal = (((hargaSatuan * qty * (ukuranA * ukuranB)) - discount) * tax + (hargaSatuan * qty * (ukuranA * ukuranB)) - discount);
    
        // Tempelkan hasil ke input subtotal
        document.getElementById('sub_total{{ $it->id }}').value = subTotal.toLocaleString('id-ID', {
          maximumFractionDigits: 0
        });
      }
    
      // Tambahkan event listener untuk setiap input
      @foreach($itemInvoice as $it)
      document.getElementById('ukura{{ $it->id }}').addEventListener('input', calculateSubTotal);
      document.getElementById('ukurb{{ $it->id }}').addEventListener('input', calculateSubTotal);
      document.getElementById('satuan{{ $it->id }}').addEventListener('input', calculateSubTotal);
      document.getElementById('disc{{ $it->id }}').addEventListener('input', calculateSubTotal);
      document.getElementById('pajak{{ $it->id }}').addEventListener('input', calculateSubTotal);
      document.getElementById('jumlah{{ $it->id }}').addEventListener('input', calculateSubTotal);
      @endforeach
    </script>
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
