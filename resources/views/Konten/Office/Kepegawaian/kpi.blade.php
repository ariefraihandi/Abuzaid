@extends('Index/app')

@push('head-script')
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y d-flex justify-content-center align-items-center">
    
    <div class="col-lg-6 col-md-8 col-12 text-center">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                
                <div class="mb-4">
                    <i class="bx bx-cog bx-spin text-primary" style="font-size: 6rem;"></i>
                </div>
                
                <h3 class="mb-2 text-heading">Fitur Sedang Dikembangkan! 🚀</h3>
                
                <p class="text-muted mb-4 fs-6">
                    Halaman <strong>Key Performance Indicator (KPI)</strong> saat ini sedang dalam tahap pembuatan dan penyempurnaan (Maintenance). Kami sedang menyiapkan sistem terbaik untuk memantau performa tim.
                </p>
                
                <hr class="my-4 mx-auto w-50">
                
                <div class="d-flex justify-content-center gap-3">
                    <button type="button" class="btn btn-label-secondary" onclick="window.history.back();">
                        <i class="bx bx-arrow-back me-1"></i> Kembali
                    </button>
                    <a href="{{ route('user.profile.account') }}" class="btn btn-primary">
                        <i class="bx bx-home-circle me-1"></i> Kembali ke Profil
                    </a>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection

@push('footer-script')
  <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
    <script src="{{ asset('assets') }}/js/gaji-list.js"></script>
@endpush
