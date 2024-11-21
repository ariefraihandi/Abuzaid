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
        <h4 class="py-3 mb-4"><span class="text-muted fw-light">Bisnis / {{$title}} /</span> {{$subtitle}}</h4>
        <!-- Invoice List Table -->
        <div class="card">        
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="col-12">
                        <div class="row">
                            <div class="col-4">
                                <a  style="width: 100%"  href="{{ url('/keuangan') }}" class="btn btn-secondary me-2 btn-block"> 
                                    <i class="bx bx-wallet"></i> Keuangan
                                </a>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-primary btn-block"  style="width: 100%"  data-bs-toggle="modal" data-bs-target="#addUsers">
                                    <i class="bx bx-plus"></i> Tambah User Baru
                                </button>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-warning btn-block" style="width: 100%" data-bs-toggle="modal" data-bs-target="#modalBayarGaji">
                                    <i class="bx bx-plus"></i> Bayar Gaji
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
                                                    <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column">
                                            <span class="fw-medium">{{ $u->name }}</span>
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
                      @php
                          $activeUsers = $users->filter(function($user) {
                              return $user->status == 1;
                          });
                          $inactiveUsers = $users->filter(function($user) {
                              return $user->status == 0;
                          });
                      @endphp
                  
                      {{-- Loop untuk user dengan status = 1 --}}
                      @foreach($activeUsers as $u)
                          <tr>
                              <td>
                                  <div class="d-flex justify-content-start align-items-center customer-name">
                                      <div class="avatar-wrapper">
                                          <div class="avatar me-2">
                                              @if($u->image)
                                              <img src="{{ asset('assets/img/staff/' . $u->image) }}" alt="Avatar" class="rounded-circle">
                                              @else
                                                  <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                                              @endif
                                          </div>
                                      </div>
                                      <div class="d-flex flex-column">
                                          <span class="fw-medium">{{ $u->name }}</span>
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
                      @foreach($inactiveUsers as $u)
                          <tr>
                              <td>
                                  <div class="d-flex justify-content-start align-items-center customer-name">
                                      <div class="avatar-wrapper">
                                          <div class="avatar me-2">
                                              @if($u->image)
                                              <img src="{{ asset('assets/img/staff/' . $u->image) }}" alt="Avatar" class="rounded-circle">
                                              @else
                                                  <span class="avatar-initial rounded-circle bg-primary">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                                              @endif
                                          </div>
                                      </div>
                                      <div class="d-flex flex-column">
                                          <span class="fw-medium">{{ $u->name }}</span>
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
                      @endforeach
                  </tbody>
                </table>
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
                              @foreach(App\Models\UserRole::all() as $userRole)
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
    @foreach($users as $u)
      <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1" aria-labelledby="editUserModalLabel{{ $u->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel{{ $u->id }}">Edit Data {{ $u->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editUserForm" action="{{ route('update.dataUser') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" value="{{ $u->name }}" readonly>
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
                  @foreach($userActive as $key => $u)
                    <tr>
                      <td>{{ $key + 1 }}</td>
                      <td>{{ ucfirst($u->name) }}</td>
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
@endpush