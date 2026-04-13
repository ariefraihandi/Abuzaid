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
      <div class="card mb-4 text-center">
        <div class="card-body py-5"> <h5 class="card-title mb-3">Panel Absensi</h5>
          <p class="card-text text-muted mb-4">
              Silahkan tekan tombol di bawah untuk mencatat kehadiran Anda <br> berdasarkan lokasi saat ini.
          </p>
          
          <button type="button" class="btn btn-primary btn-lg" onclick="mintaIzinLokasi()">
              <i class="bx bx-spreadsheet me-2"></i> Absen Sekarang
          </button>
        </div>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">User Activity Timeline</h5>
        <div class="card-body">
            <ul class="timeline">
                
                {{-- LOG DATA ABSENSI HARI INI --}}
                @if ($todayAttendances->count() > 0)
                    @foreach ($todayAttendances as $absen)
                        <li class="timeline-item timeline-item-transparent">
                            <span class="timeline-point-wrapper">
                                {{-- Warna hijau untuk masuk, biru/info untuk pulang --}}
                                <span class="timeline-point {{ $absen->type == 'masuk' ? 'timeline-point-success' : 'timeline-point-info' }}"></span>
                            </span>
                            <div class="timeline-event">
                                <div class="timeline-header mb-1">
                                    <h6 class="mb-0 text-uppercase">Absen {{ $absen->type }}</h6>
                                    <small class="text-muted">{{ $absen->time }}</small>
                                </div>
                                <p class="mb-2">Terdeteksi pada jarak <strong>{{ $absen->distance }} meter</strong> dari lokasi kantor.</p>
                                
                                @if ($absen->type == 'masuk')
                                    <div class="d-flex align-items-center text-success">
                                        <i class="bx bx-log-in-circle me-1"></i>
                                        <span>Presensi Masuk Berhasil</span>
                                    </div>
                                @else
                                    <div class="d-flex align-items-center text-info">
                                        <i class="bx bx-log-out-circle me-1"></i>
                                        <span>Presensi Pulang Berhasil</span>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                @endif

                {{-- LOG DATA AKTIVITAS LAINNYA --}}
                @if ($anotherActivities)
                    @foreach ($anotherActivities as $acti)
                        <li class="timeline-item timeline-item-transparent">
                            <span class="timeline-point-wrapper">
                                <span class="timeline-point timeline-point-primary"></span>
                            </span>
                            <div class="timeline-event">
                                <div class="timeline-header mb-1">
                                    <h6 class="mb-0">{{ $acti->activity }}</h6>
                                    <small class="text-muted">{{ $acti->created_at->diffForHumans() }}</small>
                                </div>
                                <p class="mb-2">{{ $acti->ip_address }}</p>
                                <small class="text-muted">{{ $acti->description }}</small><br>
                                
                                @php
                                    $deviceInfo = explode(' ', $acti->device_info);
                                @endphp
                                @if (isset($deviceInfo[1]) && $deviceInfo[1] == 'Windows')
                                    <i class="bx bx-desktop"></i>
                                @else
                                    <i class="bx bxs-devices"></i>
                                @endif
                            </div>
                        </li>
                    @endforeach
                @endif

                {{-- LOG LOGIN TERAKHIR --}}
                @if ($latestLoginActivity)
                    <li class="timeline-item timeline-item-transparent">
                        <span class="timeline-point-wrapper">
                            <span class="timeline-point timeline-point-success"></span>
                        </span>
                        <div class="timeline-event">
                            <div class="timeline-header mb-1">
                                <h6 class="mb-0">{{ $latestLoginActivity->activity }}</h6>
                                <small class="text-muted">{{ $latestLoginActivity->created_at->format('H:i') }}</small>
                            </div>
                            <p class="mb-2">{{ $latestLoginActivity->ip_address }}</p>
                            <i class="bx bx-power-off text-success"></i> Sesi dimulai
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


<div class="modal fade" id="modalAbsen" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Kehadiran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="map" style="height: 350px; width: 100%; border-radius: 12px; border: 1px solid #ddd;"></div>
                
                <div id="liveClockContainer" class="mt-3 text-center"></div>
            </div>
            <div class="modal-footer d-flex flex-column align-items-center">
                <div id="locationAlert" class="text-danger fw-bold mb-2 d-none text-center"></div>

                <div id="alreadyDoneAlert" class="alert alert-info py-2 px-3 mb-2 d-none w-100 text-center">
                    <i class="bx bx-info-circle me-1"></i> <span id="alreadyDoneText"></span>
                </div>
                
                <div class="w-100 d-flex justify-content-end">
                    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="btnKirim" class="btn btn-success" onclick="submitAbsensi()">Kirim Absensi</button>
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
    let map, marker, userCurrentPos = null, currentDistance = 0;

    // Status Absensi dari Backend Laravel
    const hasCheckedIn = {{ $hasCheckedIn ? 'true' : 'false' }};
    const hasCheckedOut = {{ $hasCheckedOut ? 'true' : 'false' }};
    const hasCheckedInLembur = {{ $hasCheckedInLembur ? 'true' : 'false' }};
    const hasCheckedOutLembur = {{ $hasCheckedOutLembur ? 'true' : 'false' }};
    
    // Data Lembur (Bisa null jika tidak ada jadwal)
    const overtimeData = @json($overtimeData);

    // Konfigurasi Kantor
    const KANTOR_LAT = 5.163051782836896;
    const KANTOR_LNG = 97.13750431746688;
    const RADIUS_MAKSIMAL = 50;

    function updateJam() {
        const now = new Date();
        const formatWaktu = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')} WIB`;
        
        let clockEl = document.getElementById('liveClock');
        if (!clockEl) {
            clockEl = document.createElement('div');
            clockEl.id = 'liveClock';
            clockEl.style = "font-weight: bold; font-family: 'Courier New', monospace; font-size: 1.5rem; color: #333; text-align: center;";
            
            // Tambahkan info jika ada lembur di atas jam
            if (overtimeData) {
                const infoLembur = document.createElement('div');
                infoLembur.innerHTML = `<span class="badge bg-label-info mb-2"><i class="bx bx-time-five me-1"></i> Jadwal Lembur: ${overtimeData.start_time} - ${overtimeData.end_time}</span>`;
                document.getElementById('liveClockContainer').appendChild(infoLembur);
            }
            document.getElementById('liveClockContainer').appendChild(clockEl);
        }
        clockEl.innerText = formatWaktu;

        if (userCurrentPos) validasiSistem(userCurrentPos.lat, userCurrentPos.lng);
    }
    setInterval(updateJam, 1000);

    function getDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const p1 = lat1 * Math.PI/180, p2 = lat2 * Math.PI/180;
        const dp = (lat2-lat1) * Math.PI/180, dl = (lon2-lon1) * Math.PI/180;
        const a = Math.sin(dp/2)**2 + Math.cos(p1) * Math.cos(p2) * Math.sin(dl/2)**2;
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
    }

    function mintaIzinLokasi() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                userCurrentPos = { lat: position.coords.latitude, lng: position.coords.longitude };
                const modal = new bootstrap.Modal(document.getElementById('modalAbsen'));
                modal.show();
                
                document.getElementById('modalAbsen').addEventListener('shown.bs.modal', function () {
                    loadPeta(userCurrentPos.lat, userCurrentPos.lng);
                    validasiSistem(userCurrentPos.lat, userCurrentPos.lng);
                }, { once: true });
            }, function() { 
                Swal.fire('GPS Error', 'Harap aktifkan GPS dan izinkan akses lokasi.', 'error');
            }, { enableHighAccuracy: true });
        }
    }

    function validasiSistem(userLat, userLng) {
        currentDistance = getDistance(userLat, userLng, KANTOR_LAT, KANTOR_LNG);
        const btn = document.getElementById('btnKirim');
        const alertLoc = document.getElementById('locationAlert');
        const alertDone = document.getElementById('alreadyDoneAlert');
        const textDone = document.getElementById('alreadyDoneText');
        
        const now = new Date();
        const totalMenit = (now.getHours() * 60) + now.getMinutes();

        // Standard Range
        const startMasuk = 7 * 60;
        const endMasuk = 12 * 60;
        const startPulang = (17 * 60) + 30;

        alertLoc.classList.add('d-none'); alertDone.classList.add('d-none');
        btn.disabled = false; btn.classList.remove('btn-danger', 'btn-warning'); btn.classList.add('btn-success');

        let tipe = '';
        let isInWindow = false;
        let isLemburMode = false;

        // 1. CEK JAM LEMBUR (PRIORITAS)
        if (overtimeData) {
            const [otStartH, otStartM] = overtimeData.start_time.split(':').map(Number);
            const [otEndH, otEndM] = overtimeData.end_time.split(':').map(Number);
            const otStartTotal = (otStartH * 60) + otStartM;
            const otEndTotal = (otEndH * 60) + otEndM;

            // Beri kelonggaran absen masuk 30 mnt sebelum, pulang sampai 60 mnt setelah
            if (totalMenit >= (otStartTotal - 30) && totalMenit <= (otEndTotal + 60)) {
                isInWindow = true;
                isLemburMode = true;
                
                // Setengah waktu pertama = masuk lembur, setengah waktu akhir = pulang lembur
                const midpoint = otStartTotal + ((otEndTotal - otStartTotal) / 2);
                if (totalMenit <= midpoint) tipe = 'lembur_masuk';
                else tipe = 'lembur_pulang';
            }
        }

        // 2. CEK JAM REGULER (Jika tidak sedang mode lembur)
        if (!isLemburMode) {
            if (totalMenit >= startMasuk && totalMenit <= endMasuk) {
                tipe = 'masuk'; isInWindow = true;
            } else if (totalMenit >= startPulang) {
                tipe = 'pulang'; isInWindow = true;
            }
        }

        // A. Filter Jam Operasional
        if (!isInWindow) {
            btn.disabled = true; btn.classList.replace('btn-success', 'btn-warning');
            btn.innerText = "Bukan Jam Absen";
            alertLoc.classList.remove('d-none');
            
            if (overtimeData) alertLoc.innerText = `⚠️ Di luar jam. Anda punya jadwal lembur jam ${overtimeData.start_time} - ${overtimeData.end_time}.`;
            else if (totalMenit < startMasuk) alertLoc.innerText = "⚠️ Absen masuk belum dibuka (Mulai jam 07:00).";
            else alertLoc.innerText = "⚠️ Sesi absen masuk berakhir. Tunggu sesi pulang (17:30).";
            return;
        }

        // B. Filter Sudah Absen atau Belum
        if (tipe === 'masuk' && hasCheckedIn) {
            btn.disabled = true; btn.innerText = "Sudah Absen Masuk";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen masuk reguler hari ini."; return;
        }
        if (tipe === 'pulang' && hasCheckedOut) {
            btn.disabled = true; btn.innerText = "Sudah Absen Pulang";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen pulang reguler hari ini."; return;
        }
        if (tipe === 'lembur_masuk' && hasCheckedInLembur) {
            btn.disabled = true; btn.innerText = "Sudah Masuk Lembur";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen masuk lembur."; return;
        }
        if (tipe === 'lembur_pulang' && hasCheckedOutLembur) {
            btn.disabled = true; btn.innerText = "Sudah Pulang Lembur";
            alertDone.classList.remove('d-none'); textDone.innerText = "Pekerjaan lembur selesai, Anda sudah absen pulang."; return;
        }

        // C. Filter Jarak Radius
        if (currentDistance > RADIUS_MAKSIMAL) {
            btn.disabled = true; btn.classList.replace('btn-success', 'btn-danger'); btn.innerText = "Di Luar Radius";
            alertLoc.classList.remove('d-none'); alertLoc.innerHTML = `⚠️ Jarak: ${Math.round(currentDistance)}m (Batas: ${RADIUS_MAKSIMAL}m)`;
        } else {
            let txt = tipe === 'masuk' ? 'Masuk' : (tipe === 'pulang' ? 'Pulang' : (tipe === 'lembur_masuk' ? 'Masuk Lembur' : 'Pulang Lembur'));
            btn.innerText = `Kirim Absen ${txt}`;
            // Simpan tipe di atribut tombol agar bisa diambil saat submit
            btn.setAttribute('data-tipe', tipe);
        }
    }

    async function submitAbsensi() {
        const btn = document.getElementById('btnKirim');
        const tipe = btn.getAttribute('data-tipe');

        const data = {
            latitude: userCurrentPos.lat,
            longitude: userCurrentPos.lng,
            distance: Math.round(currentDistance),
            type: tipe
        };

        Swal.fire({
            title: 'Memproses Presensi...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const response = await fetch("{{ route('attendance.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(data)
            });

            const res = await response.json();
            if (response.ok) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 2000, showConfirmButton: false })
                .then(() => location.reload());
            } else {
                Swal.fire('Gagal!', res.message || 'Terjadi kesalahan.', 'error');
            }
        } catch (e) {
            Swal.fire('Error', 'Koneksi ke server terputus.', 'error');
        }
    }

    function loadPeta(lat, lng) {
        if (!map) {
            map = L.map('map').setView([lat, lng], 18);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            L.circle([KANTOR_LAT, KANTOR_LNG], { color: 'green', radius: RADIUS_MAKSIMAL }).addTo(map);
            L.marker([KANTOR_LAT, KANTOR_LNG]).addTo(map).bindPopup("Kantor");
        }
        if (marker) marker.setLatLng([lat, lng]); 
        else marker = L.marker([lat, lng]).addTo(map).bindPopup("Anda").openPopup();
        map.invalidateSize();
    }
</script><script>
    let map, marker, userCurrentPos = null, currentDistance = 0;

    // Status Absensi dari Backend Laravel
    const hasCheckedIn = {{ $hasCheckedIn ? 'true' : 'false' }};
    const hasCheckedOut = {{ $hasCheckedOut ? 'true' : 'false' }};
    const hasCheckedInLembur = {{ $hasCheckedInLembur ? 'true' : 'false' }};
    const hasCheckedOutLembur = {{ $hasCheckedOutLembur ? 'true' : 'false' }};
    
    // Data Lembur (Bisa null jika tidak ada jadwal)
    const overtimeData = @json($overtimeData);

    // Konfigurasi Kantor
    const KANTOR_LAT = 5.163051782836896;
    const KANTOR_LNG = 97.13750431746688;
    const RADIUS_MAKSIMAL = 50;

    function updateJam() {
        const now = new Date();
        const formatWaktu = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')} WIB`;
        
        let clockEl = document.getElementById('liveClock');
        if (!clockEl) {
            clockEl = document.createElement('div');
            clockEl.id = 'liveClock';
            clockEl.style = "font-weight: bold; font-family: 'Courier New', monospace; font-size: 1.5rem; color: #333; text-align: center;";
            
            // Tambahkan info jika ada lembur di atas jam
            if (overtimeData) {
                const infoLembur = document.createElement('div');
                infoLembur.innerHTML = `<span class="badge bg-label-info mb-2"><i class="bx bx-time-five me-1"></i> Jadwal Lembur: ${overtimeData.start_time} - ${overtimeData.end_time}</span>`;
                document.getElementById('liveClockContainer').appendChild(infoLembur);
            }
            document.getElementById('liveClockContainer').appendChild(clockEl);
        }
        clockEl.innerText = formatWaktu;

        if (userCurrentPos) validasiSistem(userCurrentPos.lat, userCurrentPos.lng);
    }
    setInterval(updateJam, 1000);

    function getDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const p1 = lat1 * Math.PI/180, p2 = lat2 * Math.PI/180;
        const dp = (lat2-lat1) * Math.PI/180, dl = (lon2-lon1) * Math.PI/180;
        const a = Math.sin(dp/2)**2 + Math.cos(p1) * Math.cos(p2) * Math.sin(dl/2)**2;
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
    }

    function mintaIzinLokasi() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                userCurrentPos = { lat: position.coords.latitude, lng: position.coords.longitude };
                const modal = new bootstrap.Modal(document.getElementById('modalAbsen'));
                modal.show();
                
                document.getElementById('modalAbsen').addEventListener('shown.bs.modal', function () {
                    loadPeta(userCurrentPos.lat, userCurrentPos.lng);
                    validasiSistem(userCurrentPos.lat, userCurrentPos.lng);
                }, { once: true });
            }, function() { 
                Swal.fire('GPS Error', 'Harap aktifkan GPS dan izinkan akses lokasi.', 'error');
            }, { enableHighAccuracy: true });
        }
    }

    function validasiSistem(userLat, userLng) {
        currentDistance = getDistance(userLat, userLng, KANTOR_LAT, KANTOR_LNG);
        const btn = document.getElementById('btnKirim');
        const alertLoc = document.getElementById('locationAlert');
        const alertDone = document.getElementById('alreadyDoneAlert');
        const textDone = document.getElementById('alreadyDoneText');
        
        const now = new Date();
        const totalMenit = (now.getHours() * 60) + now.getMinutes();

        // Standard Range
        const startMasuk = 7 * 60;
        const endMasuk = 12 * 60;
        const startPulang = (17 * 60) + 30;

        alertLoc.classList.add('d-none'); alertDone.classList.add('d-none');
        btn.disabled = false; btn.classList.remove('btn-danger', 'btn-warning'); btn.classList.add('btn-success');

        let tipe = '';
        let isInWindow = false;
        let isLemburMode = false;

        // 1. CEK JAM LEMBUR (PRIORITAS)
        if (overtimeData) {
            const [otStartH, otStartM] = overtimeData.start_time.split(':').map(Number);
            const [otEndH, otEndM] = overtimeData.end_time.split(':').map(Number);
            const otStartTotal = (otStartH * 60) + otStartM;
            const otEndTotal = (otEndH * 60) + otEndM;

            // Beri kelonggaran absen masuk 30 mnt sebelum, pulang sampai 60 mnt setelah
            if (totalMenit >= (otStartTotal - 30) && totalMenit <= (otEndTotal + 60)) {
                isInWindow = true;
                isLemburMode = true;
                
                // Setengah waktu pertama = masuk lembur, setengah waktu akhir = pulang lembur
                const midpoint = otStartTotal + ((otEndTotal - otStartTotal) / 2);
                if (totalMenit <= midpoint) tipe = 'lembur_masuk';
                else tipe = 'lembur_pulang';
            }
        }

        // 2. CEK JAM REGULER (Jika tidak sedang mode lembur)
        if (!isLemburMode) {
            if (totalMenit >= startMasuk && totalMenit <= endMasuk) {
                tipe = 'masuk'; isInWindow = true;
            } else if (totalMenit >= startPulang) {
                tipe = 'pulang'; isInWindow = true;
            }
        }

        // A. Filter Jam Operasional
        if (!isInWindow) {
            btn.disabled = true; btn.classList.replace('btn-success', 'btn-warning');
            btn.innerText = "Bukan Jam Absen";
            alertLoc.classList.remove('d-none');
            
            if (overtimeData) alertLoc.innerText = `⚠️ Di luar jam. Anda punya jadwal lembur jam ${overtimeData.start_time} - ${overtimeData.end_time}.`;
            else if (totalMenit < startMasuk) alertLoc.innerText = "⚠️ Absen masuk belum dibuka (Mulai jam 07:00).";
            else alertLoc.innerText = "⚠️ Sesi absen masuk berakhir. Tunggu sesi pulang (17:30).";
            return;
        }

        // B. Filter Sudah Absen atau Belum
        if (tipe === 'masuk' && hasCheckedIn) {
            btn.disabled = true; btn.innerText = "Sudah Absen Masuk";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen masuk reguler hari ini."; return;
        }
        if (tipe === 'pulang' && hasCheckedOut) {
            btn.disabled = true; btn.innerText = "Sudah Absen Pulang";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen pulang reguler hari ini."; return;
        }
        if (tipe === 'lembur_masuk' && hasCheckedInLembur) {
            btn.disabled = true; btn.innerText = "Sudah Masuk Lembur";
            alertDone.classList.remove('d-none'); textDone.innerText = "Anda sudah absen masuk lembur."; return;
        }
        if (tipe === 'lembur_pulang' && hasCheckedOutLembur) {
            btn.disabled = true; btn.innerText = "Sudah Pulang Lembur";
            alertDone.classList.remove('d-none'); textDone.innerText = "Pekerjaan lembur selesai, Anda sudah absen pulang."; return;
        }

        // C. Filter Jarak Radius
        if (currentDistance > RADIUS_MAKSIMAL) {
            btn.disabled = true; btn.classList.replace('btn-success', 'btn-danger'); btn.innerText = "Di Luar Radius";
            alertLoc.classList.remove('d-none'); alertLoc.innerHTML = `⚠️ Jarak: ${Math.round(currentDistance)}m (Batas: ${RADIUS_MAKSIMAL}m)`;
        } else {
            let txt = tipe === 'masuk' ? 'Masuk' : (tipe === 'pulang' ? 'Pulang' : (tipe === 'lembur_masuk' ? 'Masuk Lembur' : 'Pulang Lembur'));
            btn.innerText = `Kirim Absen ${txt}`;
            // Simpan tipe di atribut tombol agar bisa diambil saat submit
            btn.setAttribute('data-tipe', tipe);
        }
    }

    async function submitAbsensi() {
        const btn = document.getElementById('btnKirim');
        const tipe = btn.getAttribute('data-tipe');

        const data = {
            latitude: userCurrentPos.lat,
            longitude: userCurrentPos.lng,
            distance: Math.round(currentDistance),
            type: tipe
        };

        Swal.fire({
            title: 'Memproses Presensi...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const response = await fetch("{{ route('attendance.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(data)
            });

            const res = await response.json();
            if (response.ok) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 2000, showConfirmButton: false })
                .then(() => location.reload());
            } else {
                Swal.fire('Gagal!', res.message || 'Terjadi kesalahan.', 'error');
            }
        } catch (e) {
            Swal.fire('Error', 'Koneksi ke server terputus.', 'error');
        }
    }

    function loadPeta(lat, lng) {
        if (!map) {
            map = L.map('map').setView([lat, lng], 18);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            L.circle([KANTOR_LAT, KANTOR_LNG], { color: 'green', radius: RADIUS_MAKSIMAL }).addTo(map);
            L.marker([KANTOR_LAT, KANTOR_LNG]).addTo(map).bindPopup("Kantor");
        }
        if (marker) marker.setLatLng([lat, lng]); 
        else marker = L.marker([lat, lng]).addTo(map).bindPopup("Anda").openPopup();
        map.invalidateSize();
    }
</script>
@endpush
