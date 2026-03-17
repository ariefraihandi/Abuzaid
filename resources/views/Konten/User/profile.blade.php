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
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
              <a class="nav-link active" href="{{ route('user.profile.account') }}">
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
              <a class="nav-link" href="{{ route('user.profile.setting') }}">
                  <i class="bx bx-cog me-1"></i>Setting
              </a>
          </li>     
  
          <!-- Security Menu -->
    
      </ul>

      <!--/ User Pills -->
      <!-- Activity Timeline -->
      <div class="card mb-4 text-center"> <div class="card-body py-5"> <h5 class="card-title mb-3">Panel Absensi</h5>
        <p class="card-text text-muted mb-4">
            Silahkan tekan tombol di bawah untuk mencatat kehadiran Anda <br> berdasarkan lokasi saat ini.
        </p>
        
      <button type="button" class="btn btn-primary btn-lg px-5 shadow-sm" 
        onclick="mintaIzinLokasi()" 
        style="border-radius: 50px; font-weight: 600;">
    <i class="bi bi-geo-alt-fill me-2"></i> Absen Sekarang
</button>
          </div>
      </div>

  


      <div class="card mb-4">
        <h5 class="card-header">User Activity Timeline</h5>
        <div class="card-body">
            <ul class="timeline">
            @if ($anotherActivities)
              @foreach ($anotherActivities as $acti)
                <li class="timeline-item timeline-item-transparent">
                    <span class="timeline-point-wrapper">
                        <span class="timeline-point timeline-point-primary"></span>
                    </span>
                    <div class="timeline-event">
                        <div class="timeline-header mb-1">
                            <h6 class="mb-0">{{ $acti->activity }}</h6>
                            <small class="text-muted">{{ $acti->created_at }}</small>
                          </div>
                          <p class="mb-2">{{ $acti->ip_address }}</p>
                          <small class="text-muted">{{ $acti->description }}</small><br>
                        @php
                            $deviceInfo = explode(' ', $acti->device_info);
                        @endphp
                        @if ($deviceInfo[1] == 'Windows')
                            <i class="bx bx-desktop"></i>
                        @else
                            <i class="bx bxs-devices"></i>
                        @endif
                    </div>
                </li>
              @endforeach
            @endif
                @if ($latestLoginActivity)
                  <li class="timeline-item timeline-item-transparent">
                      <span class="timeline-point-wrapper">
                          <span class="timeline-point @if($latestLoginActivity->activity === 'Logged in') timeline-point-success @else timeline-point-primary @endif"></span>
                      </span>
                      <div class="timeline-event">
                          <div class="timeline-header mb-1">
                              <h6 class="mb-0">{{ $latestLoginActivity->activity }}</h6>
                              <small class="text-muted">{{ $latestLoginActivity->created_at }}</small>
                          </div>
                          <p class="mb-2">{{ $latestLoginActivity->ip_address }}</p>
                          @php
                              $deviceInfo = explode(' ', $latestLoginActivity->device_info);
                          @endphp
                          @if ($deviceInfo[1] == 'Windows')
                              <i class="bx bx-desktop"></i>
                          @else
                              <i class="bx bxs-devices"></i>
                          @endif
                      </div>
                  </li>
                @endif
              <li class="timeline-end-indicator">
                  <i class="bx bx-check-circle"></i>
              </li>
            </ul>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- / Content -->


<div class="modal fade" id="modalAbsen" tabindex="-1" aria-labelledby="modalAbsenLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAbsenLabel">Konfirmasi Lokasi Absen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="map" style="height: 350px; width: 100%; border-radius: 8px;"></div>
                <div class="mt-3">
                    <label class="form-label">Koordinat Anda:</label>
                    <input type="text" id="coords" class="form-control" readonly>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success">Kirim Absensi</button>
            </div>
        </div>
    </div>
</div>
  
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
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
 @endpush

@push('footer-Sec-script')
  <script src="{{ asset('assets') }}/js/modal-edit-user.js"></script>
  <script src="{{ asset('assets') }}/js/app-user-view.js"></script>
  <script>
    @if(session('response'))
        var response = @json(session('response'));
        showSweetAlert(response);
    @endif
  </script>  

  <script>
    let map;
    let marker;

    function mintaIzinLokasi() {
        // Cek apakah browser mendukung fitur lokasi
        if (navigator.geolocation) {
            
            // Perintah ini akan OTOMATIS memunculkan popup "Allow Location" di browser
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    // === JIKA USER MENEKAN "ALLOW" ===
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    // 1. Tampilkan modal menggunakan JavaScript Bootstrap
                    const modalAbsen = new bootstrap.Modal(document.getElementById('modalAbsen'));
                    modalAbsen.show();

                    // 2. Render peta HANYA setelah modal selesai terbuka (mencegah peta abu-abu)
                    document.getElementById('modalAbsen').addEventListener('shown.bs.modal', function () {
                        loadPeta(lat, lng);
                    }, { once: true });
                }, 
                function(error) {
                    // === JIKA USER MENEKAN "BLOCK" ATAU ERROR ===
                    if (error.code === error.PERMISSION_DENIED) {
                        alert("Anda harus mengizinkan akses lokasi pada browser untuk melakukan absensi.");
                    } else {
                        alert("Gagal mendapatkan lokasi. Pastikan GPS Anda aktif.");
                    }
                },
                { enableHighAccuracy: true } // Memaksa browser mencari titik koordinat paling akurat
            );
        } else {
            alert("Browser Anda tidak mendukung Geolocation.");
        }
    }

    function loadPeta(lat, lng) {
        // Isi text input dengan koordinat
        document.getElementById('coords').value = lat + ", " + lng;

        // Inisialisasi peta jika belum pernah dimuat
        if (!map) {
            map = L.map('map').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);
        } else {
            // Jika peta sudah ada, cukup geser tampilannya ke lokasi baru
            map.setView([lat, lng], 15);
        }

        // Atur posisi pin marker
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }
        
        // PENTING: Kalkulasi ulang ukuran peta setelah modal terbuka
        map.invalidateSize();
    }
</script>
@endpush
