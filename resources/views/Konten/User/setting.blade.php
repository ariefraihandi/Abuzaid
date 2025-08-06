@extends('Index/app')

@push('head-script')
<!-- Vendors CSS -->
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/animate-css/animate.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/@form-validation/umd/styles/index.min.css" />
<link rel="stylesheet" href="{{ asset('assets') }}/vendor/css/pages/page-user-view.css" />
@endpush

@php
    use Carbon\Carbon;
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">  
  <div class="row">
    <!-- User Sidebar -->
    <div class="col-xl-4 col-lg-5 col-md-5 order-1 order-md-0">
      <!-- User Card -->
      <div class="card mb-4">
        <div class="card-body">
          <div class="user-avatar-section">
            <div class="d-flex align-items-center flex-column">
              <img
                class="img-fluid rounded my-4"
                src="{{ asset('assets') }}/img/staff/{{ $users->image }}"
                height="110"
                width="110"
                alt="User avatar" />
              <div class="user-info text-center">
                <h4 class="mb-2">{{ $users->fullname }}</h4>
                <span class="badge bg-label-secondary">{{$role->name}}</span>
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-around flex-wrap my-4 py-3">
            <div class="d-flex align-items-start me-4 mt-3 gap-3">
              <span class="badge bg-label-primary p-2 rounded"><i class="bx bx-timer bx-sm"></i></span>
              <div>
                <h5 class="mb-0">{{ Carbon::parse($users->created_at)->format('M y') }}</h5>
                <span>Join Since</span>
              </div>
            </div>
            
          </div>
          <h5 class="pb-2 border-bottom mb-4">Details</h5>
          <div class="info-container">
            <ul class="list-unstyled">
              <li class="mb-3">
                <span class="fw-medium me-2">Username:</span>
                <span>{{ $users->username }}</span>
              </li>
              <li class="mb-3">
                <span class="fw-medium me-2">Email:</span>
                <span>{{ $users->email }}</span>
              </li>
              <li class="mb-3">
                <span class="fw-medium me-2">Status:</span>
                <span class="badge bg-label-success">Active</span>
              </li>
              <li class="mb-3">
                <span class="fw-medium me-2">Role:</span>
                <span>{{$role->name}}</span>
              </li>
              <li class="mb-3">
                <span class="fw-medium me-2">Contact:</span>
                <span>{{$users->wa}}</span>
              </li>
            </ul>
            <div class="d-flex justify-content-center pt-3">
              <a href="{{ route('user.profile.security') }}" class="btn btn-primary me-3">Edit</a>
            </div>
          
            </div>
          </div>
        </div>
      </div>
      <!-- /User Card -->
   
    <!--/ User Sidebar -->

    <!-- User Content -->
    <div class="col-xl-8 col-lg-7 col-md-7 order-0 order-md-1">
     <ul class="nav nav-pills flex-column flex-md-row mb-3">
          <!-- Account Menu -->
          <li class="nav-item">
              <a class="nav-link" href="{{ route('user.profile.account') }}">
                  <i class="bx bx-user me-1"></i>Account
              </a>
          </li>     
  
          <!-- Security Menu -->
          <li class="nav-item">
              <a class="nav-link" href="{{ route('user.profile.gaji') }}">
                  <i class="bx bxs-wallet me-1"></i>Gaji
              </a>
          </li>
            <li class="nav-item">
              <a class="nav-link" href="{{ route('user.profile.security') }}">
                  <i class="bx bx-lock-alt me-1"></i>Security
              </a>
          </li>
          <li class="nav-item">
              <a class="nav-link active" href="{{ route('user.profile.setting') }}">
                  <i class="bx bx-cog me-1"></i>Setting
              </a>
          </li>     
  
          <!-- Security Menu -->
        
      </ul>
      <!--/ User Pills -->
      <!-- Activity Timeline -->
      <div class="card mb-4">      
      <form id="uploadForm" action="{{ route('upload.avatar') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card-body">
            <div class="d-flex align-items-start align-items-sm-center gap-4">
                <img src="{{ asset('assets') }}/img/staff/{{ $users->image }}" alt="user-avatar" class="d-block rounded" height="100" width="100" id="uploadedAvatar" />
                <div class="button-wrapper">
                    <label for="upload" class="btn btn-primary me-2 mb-4" tabindex="0">
                        <span class="d-none d-sm-block">Upload new photo</span>
                        <i class="bx bx-upload d-block d-sm-none"></i>
                        <input type="file" id="upload" name="avatar" hidden class="account-file-input" accept="image/png, image/jpeg" />
                    </label>
                    <p class="text-muted mb-0">Allowed JPG, GIF or PNG. Max size of 800K</p>
                </div>
            </div>
        </div>
      </form>
      </div>
      <div class="card mb-4">      
        <form id="editForm" action="{{ route('update.user') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="form-group mb-3">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="{{ $users->username }}" disabled>
                </div>
                <div class="form-group mb-3">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ $users->email }}" disabled>
                </div>
                <div class="form-group mb-3">
                    <label for="name">Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="{{ $users->fullname }}" required>
                </div>
                <div class="form-group mb-3">
                    <label for="address">Address</label>
                    <input type="text" class="form-control" id="address" name="address" value="{{ $users->address }}">
                </div>
                <div class="form-group mb-3">
                    <label for="wa">WhatsApp</label>
                    <input type="text" class="form-control" id="wa" name="wa" value="{{ $users->whatsapp }}">
                  </div>
                  <input type="hidden" id="id" name="id" value="{{ $users->id }}">
                <!-- Add more fields for editing user data as needed -->
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
      </div>
    
    
    {{-- <div class="card mb-4">
        <h5 class="card-header">Riwayat Keuangan</h5>
        <div class="card-body">
            <ul class="timeline">
                @foreach($riwayatKeuangan as $transaksi)
                    <li class="timeline-item timeline-item-transparent">
                        <span class="timeline-point-wrapper">
                            <span class="timeline-point @if(strpos($transaksi->reference_number, 'ab') === 0) timeline-point-danger @elseif(strpos($transaksi->reference_number, 'bs') === 0) timeline-point-success @endif"></span>
                        </span>
                        <div class="timeline-event">
                            <div class="timeline-header mb-1">
                                <h6 class="mb-0">{{ $transaksi->description }}</h6>
                                <small class="text-muted">{{ $transaksi->created_at->format('d M Y H:i') }}</small>
                            </div>
                            <p class="mb-2">Rp. {{ number_format($transaksi->transaction_amount, 0, ',', '.') }},-</p>
                            <i class='bx bx-money'></i>
                        </div>
                    </li>
                @endforeach
                <li class="timeline-end-indicator">
                    <i class="bx bx-check-circle"></i>
                </li>
            </ul>
        </div>
    </div> --}}  
      <!-- /Activity Timeline -->      
    </div>
    <!--/ User Content -->
  </div>
  <!-- /Modal -->
</div>
<!-- / Content -->
  
@endsection


@push('footer-script')
    <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/cleavejs/cleave.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/cleavejs/cleave-phone.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/select2/select2.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/bundle/popular.min.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/plugin-bootstrap5/index.min.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/@form-validation/umd/plugin-auto-focus/index.min.js"></script>
 @endpush

@push('footer-Sec-script')
<script src="{{ asset('assets') }}/js/modal-edit-user.js"></script>
<script src="{{ asset('assets') }}/js/app-user-view.js"></script>
<script>
    document.getElementById('upload').addEventListener('change', function() {
        var file = this.files[0];
        
        // Check file size (Max size 800KB)
        if (file.size > 800 * 1024) {
            // Show SweetAlert notification
          Swal.fire({
            icon: 'error',
            title: 'File Terlalu Besar!',
            text: 'Ukuran file melebihi batas maksimal 800KB.',
          });

            // Reset the form if the file is too large
            document.getElementById('upload').value = ''; // Clear the input
        } else {
            // If the file is within the limit, submit the form
            document.getElementById('uploadForm').submit();
        }
    });
</script>
<script>
  @if(session('response'))
      var response = @json(session('response'));
      showSweetAlert(response);
  @endif
</script>  
@endpush
