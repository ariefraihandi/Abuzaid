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
        
        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Total Karyawan</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $stats['total'] }}</h4>
                                    <small class="text-primary">Orang</small>
                                </div>
                                <small>Seluruh Divisi</small>
                            </div>
                            <span class="badge bg-label-primary rounded p-2">
                                <i class="bx bx-group bx-sm"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Karyawan Tetap</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $stats['tetap'] }}</h4>
                                    <small class="text-success">Aktif</small>
                                </div>
                                <small>Kontrak Permanen</small>
                            </div>
                            <span class="badge bg-label-success rounded p-2">
                                <i class="bx bx-user-check bx-sm"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Karyawan Harian</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ $stats['harian'] }}</h4>
                                    <small class="text-warning">Freelance</small>
                                </div>
                                <small>Update Hari Ini</small>
                            </div>
                            <span class="badge bg-label-warning rounded p-2">
                                <i class="bx bx-user-voice bx-sm"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>Total Jabatan</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 me-2">{{ count($stats['jabatan']) }}</h4>
                                </div>
                                <small>Kategori Posisi</small>
                            </div>
                            <span class="badge bg-label-danger rounded p-2">
                                <i class="bx bx-briefcase-alt-2 bx-sm"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

         <div class="card">
            <div class="card-datatable table-responsive">
                <table id="dataTable" class="table border-top">
                    <thead>
                        <tr>
                            <th class="text-center">No.</th>
                            <th class="text-left">Karyawan</th>
                            <th class="text-center">Username</th>
                            <th class="text-left">Gaji & Rekening</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Since</th>
                            <th class="text-center cell-fit">Actions</th>
                        </tr>
                    </thead>
                </table>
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
                                  <option value="{{ $userRole->id }}">{{ ucwords($userRole->name) }}</option>  <!-- Gunakan 'name' sebagai teks -->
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
                                <option value="2">Karyawan Harian</option>                            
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
    @foreach($userall as $usersatuan)
      <div class="modal fade" id="editUserModal{{ $usersatuan->id }}" tabindex="-1" aria-labelledby="editUserModalLabel{{ $usersatuan->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel{{ $usersatuan->id }}">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editUserForm" action="{{ route('update.karyawan') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" value="{{ $usersatuan->fullname }}" required>
                        </div>
                        <div class="mb-3">
                          <label for="email" class="form-label">Email</label>
                          <input type="email" class="form-control" id="email" name="email" value="{{ $usersatuan->email }}" required>
                      </div>
                      <div class="mb-3">
                          <label for="username" class="form-label">Username</label>
                          <input type="text" class="form-control" id="username" name="username" value="{{ $usersatuan->username }}" required>
                      </div>
                      <div class="mb-3">
                          <label for="wa" class="form-label">WhatsApp</label>
                          <div class="input-group">
                              <span class="input-group-text">+62</span>
                              <input type="text" class="form-control" id="wa" name="wa" value="{{ $usersatuan->whatsapp }}" required>
                          </div>
                      </div>
                      <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="0" {{ $usersatuan->status == 0 ? 'selected' : '' }}>Inactive</option>
                            <option value="1" {{ $usersatuan->status == 1 ? 'selected' : '' }}>Karyawan Tetap</option>
                            <option value="2" {{ $usersatuan->status == 2 ? 'selected' : '' }}>Karyawan Harian</option>
                        </select>
                      </div>
                    
                      <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="">Select Role</option>
                            @foreach(App\Models\Role::all() as $roles) <!-- Mengubah nama variabel menjadi 'roles' -->
                                <option value="{{ $roles->id }}" 
                                    @if($usersatuan->role_id == $roles->id) selected @endif>
                                    {{ ucwords($roles->name) }}
                                </option>
                            @endforeach
                        </select>
                      </div>

                      <div class="mb-3">
                        <label for="jabatan" class="form-label">Jabatan</label>
                        <select class="form-select" id="jabatan" name="jabatan" required>
                            <option value="">Select Jabatan</option>
                            <option value="direktur" @if($usersatuan->jabatan == 'direktur') selected @endif>Direktur</option>
                            <option value="supervisor percetakan" @if($usersatuan->jabatan == 'supervisor percetakan') selected @endif>SPV Percetakan</option>
                            <option value="supervisor production" @if($usersatuan->jabatan == 'supervisor production') selected @endif>SPV Production</option>
                            <option value="designer" @if($usersatuan->jabatan == 'designer') selected @endif>Design Grafis</option>
                            <option value="kasir" @if($usersatuan->jabatan == 'kasir') selected @endif>Admin / Kasir</option>
                            <option value="welder" @if($usersatuan->jabatan == 'welder') selected @endif>Welder</option>
                            <option value="driver" @if($usersatuan->jabatan == 'driver') selected @endif>Driver</option>
                            <option value="office support" @if($usersatuan->jabatan == 'office support') selected @endif>Office Support</option>
                            <option value="stickerman" @if($usersatuan->jabatan == 'stickerman') selected @endif>Stickerman</option>
                            <option value="admin" @if($usersatuan->jabatan == 'admin') selected @endif>Admin</option>
                        </select>
                      </div>    
                      <div class="mb-3">
                        <label for="rekening" class="form-label">Rekening</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="rekening" name="rekening" value="{{ $usersatuan->rekening }}">
                        </div>
                    </div>                                    
                      <div class="mb-3">
                        <label for="gaji" class="form-label">Gaji</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp.</span>
                            <input type="text" class="form-control" id="gaji" name="gaji" oninput="formatCurrency(this, 'gaji')" value="{{ number_format($usersatuan->salary, 0, ',', '.') }}" required>
                            <span class="input-group-text">.00</span>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label for="date_of_birth" class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="{{$usersatuan->date_of_birth}}">
                      </div>      
                      <div class="mb-3">
                        <label for="created_at" class="form-label">Join Since</label>
                        <input type="date" class="form-control" id="created_at" name="created_at" value="{{ date('Y-m-d', strtotime($usersatuan->created_at)) }}">
                    </div>
                     
                    </div>
                    <input type="hidden" class="form-control" id="id" name="id"  value="{{$usersatuan->id}}" required>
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

@endsection

@push('footer-script')
  <script src="{{ asset('assets') }}/vendor/libs/moment/moment.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
  <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
  <script src="{{ asset('assets') }}/js/admin-user.js"></script>
  <script>
    @if(session('response'))
        var response = @json(session('response'));
        showSweetAlert(response);
    @endif
  </script>  
@endpush