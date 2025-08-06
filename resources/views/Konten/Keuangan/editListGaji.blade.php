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
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="row invoice-add">
      <div class="container-xxl flex-grow-1 container-p-y">    
        <!-- Invoice List Table -->
        <div class="card mb-3">        
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="col-12">
                        <div class="row">
                            <div class="col-3">
                                <a  style="width: 100%"  href="{{ url('/keuangan') }}" class="btn btn-secondary me-2 btn-block"> 
                                    <i class="bx bx-wallet"></i> Keuangan
                                </a>
                            </div>
                            <div class="col-3">
                                <button type="button" class="btn btn-primary btn-block"  style="width: 100%"  data-bs-toggle="modal" data-bs-target="#addUsers">
                                    <i class="bx bx-plus"></i> Tambah User Baru
                                </button>
                            </div>
                            <div class="col-3">
                                <button type="button" class="btn btn-success btn-block" style="width: 100%" data-bs-toggle="modal" data-bs-target="#cetakSlip">
                                    <i class='bx bx-receipt'></i> Cetak Slip Pembayaran
                                </button>
                            </div>
                            <div class="col-3">
                                <button type="button" class="btn btn-warning btn-block" style="width: 100%" data-bs-toggle="modal" data-bs-target="#modalBayarGaji">
                                    <i class='bx bxs-bank'></i> Bayar Gaji
                                </button>                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                        
            
            
            <div class="table-responsive text-nowrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Status Pegawai</th>
                            <th>Masa Kerja</th>
                            <th>Gaji Pokok</th>
                            <th>Rekening</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    {{-- <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <div class="d-flex justify-content-start align-items-center customer-name">
                                        <div class="avatar-wrapper">
                                            <div class="avatar me-2">
                                                @if($u->image)
                                                <img src="{{ asset('assets/img/staff/' . $u->image) }}" alt="Avatar" class="rounded-circle">
                                                @else
                                                    <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->fullname, 0, 1)) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column">
                                            <span class="fw-medium">{{ $u->fullname }}</span>
                                            <span class="text-muted">{{ $u->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($u->status == 1)
                                        <span class="badge bg-success">Karyawan Tetap</span>
                                    @elseif($u->status == 2)
                                        <span class="badge bg-secondary">Karyawan Harian</span>
                                    @else 
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>   
                                <td>
                                    @if($u->status == 2)
                                        {{ $u->masa_kerja }} Hari
                                    @else
                                        Bulanan
                                    @endif
                                </td>
                                                   
                                <td>Rp. {{ number_format($u->salary),0 }},-</td>
                                <td>{{ $u->rekening }}</td>
                                <td>
                                    <a href="#" class="text-body" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                        <i class="bx bxs-message-square-edit mx-1"></i>Edit
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody> --}}
                    <tbody>
                    
                      {{-- Loop untuk user dengan status = 1 --}}
                      @foreach($userActive as $u)
                          <tr>
                              <td>
                                  <div class="d-flex justify-content-start align-items-center customer-name">
                                      <div class="avatar-wrapper">
                                          <div class="avatar me-2">
                                              @if($u->image)
                                              <img src="{{ asset('assets/img/staff/' . $u->image) }}" alt="Avatar" class="rounded-circle">
                                              @else
                                                  <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->fullname, 0, 1)) }}</span>
                                              @endif
                                          </div>
                                      </div>
                                      <div class="d-flex flex-column">
                                          <span class="fw-medium">{{ $u->fullname }}</span>
                                          <span class="text-muted">{{ $u->email }}</span>
                                      </div>
                                  </div>
                              </td>
                              <td>
                                  <span class="badge bg-success">Karyawan Tetap</span>
                              </td>
                              <td>Bulanan</td>
                              <td>Rp. {{ number_format($u->salary),0 }},-</td>
                              <td>{{ $u->rekening }}</td>
                              <td>
                                  <a href="#" class="text-body" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                      <i class="bx bxs-message-square-edit mx-1"></i>Edit
                                  </a>
                              </td>
                          </tr>
                      @endforeach
                  
                      {{-- Loop untuk user dengan status = 0 --}}
                      {{-- @foreach($inactiveUsers as $u)
                          <tr>
                              <td>
                                  <div class="d-flex justify-content-start align-items-center customer-name">
                                      <div class="avatar-wrapper">
                                          <div class="avatar me-2">
                                              @if($u->image)
                                              <img src="{{ asset('assets/img/staff/' . $u->image) }}" alt="Avatar" class="rounded-circle">
                                              @else
                                                  <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->fullname, 0, 1)) }}</span>
                                              @endif
                                          </div>
                                      </div>
                                      <div class="d-flex flex-column">
                                          <span class="fw-medium">{{ $u->fullname }}</span>
                                          <span class="text-muted">{{ $u->email }}</span>
                                      </div>
                                  </div>
                              </td>
                              <td>
                                  <span class="badge bg-danger">Inactive</span>
                              </td>
                              <td>Bulanan</td>
                              <td>Rp. {{ number_format($u->salary),0 }},-</td>
                              <td>{{ $u->rekening }}</td>
                              <td>
                                  <a href="#" class="text-body" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                      <i class="bx bxs-message-square-edit mx-1"></i>Edit
                                  </a>
                              </td>
                          </tr>
                      @endforeach --}}
                    </tbody>
                </table>
            </div>
        </div> 
            @php
                use Carbon\Carbon; // Gunakan Carbon di dalam Blade
            @endphp
        <div class="card">
            <div class="container mt-5">    
                <!-- Nav tabs -->
                <ul class="nav nav-tabs" id="myTab" role="tablist">
                    @foreach(range(1, 12) as $bulan)
                        <li class="nav-item" role="presentation">
                            <a class="nav-link @if($bulan == $currentBulan) active @endif" id="{{ strtolower(\Carbon\Carbon::create()->month($bulan)->isoFormat('MMM')) }}-tab" data-bs-toggle="tab" href="#{{ strtolower(\Carbon\Carbon::create()->month($bulan)->isoFormat('MMM')) }}" role="tab" aria-controls="{{ strtolower(\Carbon\Carbon::create()->month($bulan)->isoFormat('MMM')) }}" aria-selected="true">
                                {{ \Carbon\Carbon::create()->month($bulan)->isoFormat('MMM') }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <!-- Tab content -->
                <div class="tab-content" id="myTabContent">
                    @foreach(range(1, 12) as $bulan)
                        <div class="tab-pane fade @if($bulan == $currentBulan) show active @endif" id="{{ strtolower(\Carbon\Carbon::create()->month($bulan)->isoFormat('MMM')) }}" role="tabpanel" aria-labelledby="{{ strtolower(\Carbon\Carbon::create()->month($bulan)->isoFormat('MMM')) }}-tab">
                            <h2>Data Gaji untuk {{ \Carbon\Carbon::create()->month($bulan)->isoFormat('MMMM') }}</h2>
                            
                            <!-- Tabel pembayaran gaji -->
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Jabatan</th>
                                        <th>Gaji Pokok</th>
                                        <th>Ambilan</th>
                                        <th>Bonus</th>                                        
                                        <th>Total Gaji</th>
                                        <th>Slip Gaji</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($karyawan as $user)
                                        @php
                                            // Ambil transaksi untuk bulan ini
                                            $month = sprintf('%02d', $bulan);
                                            $transactions = $filteredTransactions[$user->id] ?? collect([]); // Ambil data transaksi untuk bulan ini

                                            // Filter transaksi Gaji berdasarkan 'BYRGJ' dan bulan pada reference_number
                                            $gajiTransactions = $transactions->filter(function($transaction) use ($month) {
                                                // Memeriksa apakah reference_number mengandung 'BYRGJ' dan bulan yang sesuai
                                                return strpos($transaction->reference_number, 'BYRGJ') !== false && 
                                                    substr($transaction->reference_number, 5, 2) == $month;
                                            });

                                            // Ambil transaksi Ambilan dan Bonus berdasarkan created_at
                                            $otherTransactions = $transactions->filter(function($transaction) use ($month) {
                                                return !strpos($transaction->reference_number, 'BYRGJ') && Carbon::parse($transaction->transaction_date)->format('m') == $month;
                                            });
                                        @endphp
                                        <tr>
                                            <td>{{ $user->fullname ?? 'N/A' }}</td>
                                            <td>{{ $user->jabatan ?? 'N/A' }}</td>
                                            <td>{{ number_format($user->salary, 2) }}</td>
                                            <td>{{ number_format($otherTransactions->where('source_receiver', 'Ambilan')->sum('transaction_amount'), 2) }}</td>
                                            <td>{{ number_format($otherTransactions->where('source_receiver', 'Bonus')->sum('transaction_amount'), 2) }}</td>                                          
                                            <td>{{ number_format($gajiTransactions->sum('transaction_amount'), 2) }}</td> <!-- Menampilkan total gaji berdasarkan 'BYRGJ' -->
                                            <td>
                                                @if($gajiTransactions->sum('transaction_amount') > 0)
                                                    <!-- Tampilkan ikon Download dan Kirim hanya jika total gaji lebih besar dari 0 -->
                                                    @foreach($gajiTransactions as $transaction) 
                                                        <a href="{{ route('generateSlip', ['transaksi_id' => $transaction->id]) }}" class="btn btn-primary btn-sm text-white" title="Download Slip Gaji">
                                                            <i class="bx bx-download"></i> 
                                                        </a>
                                                    @endforeach
                                                    <a href="https://wa.me/62{{ preg_replace('/^0/', '', $user->whatsapp) }}?text=Assalamualaikum%0A%0APembayaran%20Gaji%20*{{ urlencode($user->fullname) }}*%20Berhasil.%0A%0AGaji%20Pokok%20%3A%20Rp.%20{{ number_format($user->salary, 2) }}%0A%0AAmbilan%20%3A%20Rp.%20{{ number_format($otherTransactions->where('source_receiver', 'Ambilan')->sum('transaction_amount'), 2) }}%0A%0ABonus%20%3A%20Rp.%20{{ number_format($otherTransactions->where('source_receiver', 'Bonus')->sum('transaction_amount'), 2) }}%0A%0ATotal%20Gaji%20%3A%20Rp.%20{{ number_format($gajiTransactions->sum('transaction_amount'), 2) }}%0A%0A%20Slip%20Online%20%3A%20{{ route('slip.status', ['transaksi_id' => $transaction->id]) }}" target="_blank" class="btn btn-success btn-sm text-white" title="Kirim Slip Gaji">
                                                        <i class="bx bx-send"></i> 
                                                    </a>
                                                @else
                                                    <!-- Jika gaji 0, tampilkan tombol disabled atau tidak aktif -->
                                                    <button class="btn btn-secondary btn-sm" disabled>
                                                        Tidak Tersedia
                                                    </button>
                                                @endif
                                            </td>


                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>




      </div>       
    </div>
  </div>

  <!-- Add New Users -->
  <div class="modal fade" id="addUsers" tabindex="-1" aria-labelledby="addUsersLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
              <div class="modal-header">
                  <h5 class="modal-title" id="addUsersLabel">Tambah Karyawan</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <form id="addUserForm" action="{{ route('add.users') }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  <div class="modal-body">
                      <div class="mb-3">
                          <label for="name" class="form-label">Nama Lengkap</label>
                          <input type="text" class="form-control" id="name" name="name" required>
                      </div>
                      <div class="mb-3">
                          <label for="email" class="form-label">Email</label>
                          <input type="email" class="form-control" id="email" name="email" required>
                      </div>
                      <div class="mb-3">
                          <label for="username" class="form-label">Username</label>
                          <input type="text" class="form-control" id="username" name="username" required>
                      </div>
                      <div class="mb-3">
                          <label for="wa" class="form-label">WhatsApp</label>
                          <div class="input-group">
                              <span class="input-group-text">+62</span>
                              <input type="text" class="form-control" id="wa" name="wa">
                          </div>
                      </div>
                      <div class="mb-3">
                          <label for="role" class="form-label">Role</label>
                          <select class="form-select" id="role" name="role" required>
                              <option value="">Select Role</option>
                              @foreach(App\Models\Role::all() as $userRole)
                                  <option value="{{ $userRole->id }}">{{ ucwords($userRole->role) }}</option>
                              @endforeach
                          </select>
                      </div>
                      <div class="mb-3">
                          <label for="jabatan" class="form-label">Jabatan</label>
                          <select class="form-select" id="jabatan" name="jabatan" required>
                              <option value="">Select Jabatan</option>
                              <option value="direktur">Direktur</option>
                              <option value="supervisor percetakan">SPV Percetakan</option>
                              <option value="supervisor production">SPV Production</option>
                              <option value="designer">Design Grafis</option>
                              <option value="kasir">Admin / Kasir</option>
                              <option value="welder">Welder</option>
                              <option value="driver">Driver</option>                            
                              <option value="office support">Office Support</option>
                              <option value="stickerman">Stickerman</option>
                              <option value="welder">Welder</option>
                          </select>
                      </div>          
                      <div class="mb-3">
                          <label for="status" class="form-label">Status</label>
                          <select class="form-select" id="status" name="status" required>
                              <option value="">Select Status</option>
                              <option value="1">Karyawan Tetap</option>
                              <option value="0">Karyawan Harian</option>                            
                          </select>
                      </div>                                                               
                      <div class="mb-3">
                          <label for="address" class="form-label">Address</label>
                          <input type="text" class="form-control" id="address" name="address" Value="Lhokseumawe">
                      </div>
                      <div class="mb-3">
                        <label for="rekening" class="form-label">Nomor Rekening</label>
                        <input type="text" class="form-control" id="rekening" name="rekening" placeholder="BSI: xxxxxxxxxx">
                      </div>
                      <div class="mb-3">
                          <label for="salary" class="form-label">Gaji</label>
                          <div class="input-group">
                              <span class="input-group-text">Rp.</span>
                              <input type="text" class="form-control" id="salary" name="salary" oninput="formatCurrency(this, 'salary')" required>
                              <span class="input-group-text">.00</span>
                          </div>
                      </div>
                      <div class="mb-3">
                          <label for="date_of_birth" class="form-label">Date of Birth</label>
                          <input type="date" class="form-control" id="date_of_birth" name="date_of_birth">
                      </div>                
                      <div class="mb-3">
                          <label for="image" class="form-label">Image</label>
                          <input type="file" class="form-control" id="image" name="image" accept="image/*">
                      </div>
                  </div>
                  <input type="hidden" class="form-control" id="password" name="password"  value="123456" required>
                  <input type="hidden" class="form-control" id="token" name="token"  value="A6XRWxKqrVQWIf58ogY5j7sVf2M48jHiHyfUpSVED9v7F4JkYo" required>
                  <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                      <button type="submit" class="btn btn-primary">Add User</button>
                  </div>
              </form>
          </div>
      </div>
  </div>
  <!--/ Add New Users -->

  <!-- Edit user -->
    @foreach($userActive as $u)
      <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1" aria-labelledby="editUserModalLabel{{ $u->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel{{ $u->id }}">Edit Data {{ $u->fullname }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editUserForm" action="{{ route('update.dataUser') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" value="{{ $u->fullname }}" readonly>
                        </div>                             
                      <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                          <option value="0" {{ $u->status == 0 ? 'selected' : '' }}>Inactive</option>
                          <option value="1" {{ $u->status == 1 ? 'selected' : '' }}>Karywan Tetap</option>
                          <option value="2" {{ $u->status == 2 ? 'selected' : '' }}>Karywan Harian</option>
                        </select>
                       </div>                                    
                      <div class="mb-3">
                        <label for="name" class="form-label">Rekening</label>
                        <input type="text" class="form-control" id="rekening" name="rekening" value="{{ $u->rekening }}" required>
                      </div>                     
                      @if($u->status == 2)
                        <div class="mb-3">
                            <label for="masa_kerja" class="form-label">Masa Kerja</label>
                            <input type="text" class="form-control" id="masa_kerja" name="masa_kerja" value="{{ $u->masa_kerja }}">
                        </div>
                      @endif
                                    
                      <div class="mb-3">
                        <label for="gaji" class="form-label">Gaji</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp.</span>
                            <input type="text" class="form-control" id="gaji" name="gaji" oninput="formatCurrency(this, 'gaji')" value="{{ number_format($u->salary, 0, ',', '.') }}" required>
                            <span class="input-group-text">.00</span>
                        </div>
                      </div>

                     
                    </div>
                    <input type="hidden" class="form-control" id="id" name="id"  value="{{$u->id}}" required>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
      </div>
    @endforeach
  <!--/ Edit user -->

  <!-- Modal Bayar Gaji -->
<div class="modal fade" id="modalBayarGaji" tabindex="-1" aria-labelledby="modalBayarGajiLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalBayarGajiLabel">Gaji Periode {{$currentMonth}}</h5>
         
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form action="{{ route('submit.bayar.gaji') }}" method="POST">
            @csrf 
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">#No</th>
                  <th scope="col">Nama</th>
                  <th scope="col">Masa Kerja</th>
                  <th scope="col">Gaji</th>
                  <th scope="col">Ambilan</th>
                  <th scope="col">Bonus</th>
                  <th scope="col">Gaji Bersih</th>           
                </tr>
              </thead>
              <tbody>
                @unless($gajiSudahDibayar)
                @php                    
                    $userActive = $userActive->sortByDesc('salary');
                @endphp
                  @foreach($userActive as $key => $u)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ ucfirst($u->fullname) }}</td>
                        <td>
                            @if($u->status == 1)
                                Karyawan Tetap
                            @elseif($u->status == 2)
                                {{$u->masa_kerja}} Hari
                            @else
                                Unknown Status
                            @endif
                        </td>
                        <td><span class="badge bg-label-primary">Rp. {{ number_format($u->salary),0 }},-</span></td>
                        <td><span class="badge bg-label-danger">Rp. {{ number_format($u->totalAmbilan),0 }},-</span></td>
                        <td><span class="badge bg-label-info">Rp. {{ number_format($u->totalBonus),0 }},-</span></td>
                        <td>
                            <span class="badge bg-label-success">Rp. 
                                {{ $u->status == 2 ? number_format($u->salary * $u->masa_kerja - $u->totalAmbilan + $u->totalBonus, 0) : number_format($u->salary - $u->totalAmbilan + $u->totalBonus, 0) }},-
                            </span>
                        </td>
                    
                    </tr>  
                   
                    <input type="hidden" name="users[{{$key}}][id]" value="{{$u->id}}">
                    <input type="hidden" name="users[{{$key}}][salary]" value="{{ $u->status == 2 ? $u->salary * $u->masa_kerja : $u->salary }}" placeholder="Salary">
                    <input type="hidden" name="users[{{$key}}][totalAmbilan]" value="{{$u->totalAmbilan}}" placeholder="Total Ambilan">
                    <input type="hidden" name="users[{{$key}}][totalBonus]" value="{{$u->totalBonus}}" placeholder="Total Bonus">
                    <input type="hidden" name="users[{{$key}}][periode]" value="{{$periode}}" placeholder="bulan">
                  @endforeach
                @else
                  <tr>
                    <td colspan="7">Gaji Sudah Bayar</td>
                  </tr>
                @endunless
              </tbody>
              @unless($gajiSudahDibayar)
              <tfoot>
                <tr>
                  <td colspan="6" style="text-align: center;"><strong>Total Gaji:</strong></td>
                  <td><strong>Rp. {{ number_format($totalGaji) }},-</strong></td>
                </tr>
              </tfoot>
              @endunless
            </table>
          </div>
          <div class="modal-footer">                        
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>          
            @unless($gajiSudahDibayar)
                <button type="submit" class="btn btn-primary">Bayar</button>
            @endunless
          </div>    
        </form>
      </div>
    </div>
</div>
<!--/ Modal Bayar Gaji -->

<div class="modal fade" id="cetakSlip" tabindex="-1" aria-labelledby="cetakSlipLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cetakSlipLabel">Pilih Tahun dan Bulan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Form untuk memilih bulan dan tahun -->
                <form id="formCetakSlip">
                    <div class="row">
                        <!-- Tahun -->
                        <div class="col-6">
                            <label for="year" class="form-label">Tahun</label>
                            <select id="year" name="year" class="form-select">
                                <!-- Opsi Tahun akan di-generate dengan JS -->
                            </select>
                        </div>
                        
                        <!-- Bulan -->
                        <div class="col-6">
                            <label for="month" class="form-label">Bulan</label>
                            <select id="month" name="month" class="form-select">
                                <option value="1">Januari</option>
                                <option value="2">Februari</option>
                                <option value="3">Maret</option>
                                <option value="4">April</option>
                                <option value="5">Mei</option>
                                <option value="6">Juni</option>
                                <option value="7">Juli</option>
                                <option value="8">Agustus</option>
                                <option value="9">September</option>
                                <option value="10">Oktober</option>
                                <option value="11">November</option>
                                <option value="12">Desember</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="btnCetak">Cetak Slip</button>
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
    <script>
        @if(session('response'))
            var response = @json(session('response'));
            showSweetAlert(response);
        @endif
    </script>  
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Mengisi tahun dengan default tahun ini dan 10 tahun ke belakang
        const yearSelect = document.getElementById('year');
        const currentYear = new Date().getFullYear();
        
        // Menambahkan opsi tahun
        for (let i = 0; i <= 10; i++) {
            let yearOption = document.createElement('option');
            yearOption.value = currentYear - i;
            yearOption.textContent = currentYear - i;
            if (i === 0) {
                yearOption.selected = true; // Set default ke tahun ini
            }
            yearSelect.appendChild(yearOption);
        }

        // Menangani klik tombol Cetak Slip     
        document.getElementById('btnCetak').addEventListener('click', function () {
            const selectedYear = document.getElementById('year').value;
            const selectedMonth = document.getElementById('month').value;

            // Menyiapkan data untuk dikirim
            const formData = {
                year: selectedYear,
                month: selectedMonth,
            };

            // Menampilkan SweetAlert "Processing" sebelum pengiriman data
            const loadingAlert = Swal.fire({
                title: 'Processing...',
                text: 'Sedang memproses permintaan Anda...',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Mengirim data ke controller menggunakan AJAX (Fetch API)
            fetch('/check/slip/gaji', {  // Pastikan rute sudah benar
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',  // Pastikan CSRF token disertakan
                },
                body: JSON.stringify(formData),
            })
            .then(response => response.json())
            .then(data => {
                // Menutup SweetAlert "Processing"
                loadingAlert.close();

                // Cek apakah ada response sukses atau error
                if (data.success) {
                    // Menampilkan SweetAlert dengan tombol "Cetak Slip Gaji"
                    Swal.fire({
                        title: 'Berhasil!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'Cetak Slip Gaji',
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        // Menambahkan URL untuk cetak slip gaji
                        preConfirm: () => {
                            // Membuka URL di tab baru (target="_blank")
                            window.open(data.url, '_blank');
                        }
                    });
                } else {
                    // Menampilkan SweetAlert jika ada error
                    Swal.fire({
                        title: 'Gagal!',
                        text: data.message,
                        icon: 'error',
                        confirmButtonText: 'Coba Lagi'
                    });
                }
            })
            .catch(error => {
                // Menutup SweetAlert "Processing" jika terjadi error
                loadingAlert.close();

                // Menangani error jika ada masalah pada pengiriman AJAX
                Swal.fire({
                    title: 'Error!',
                    text: error.message || 'Terjadi masalah saat mengirim data.',
                    icon: 'error',
                    confirmButtonText: 'Tutup'
                });
            });
        });

    });
</script>


    
@endpush