@extends('Index.app')

@push('head-script')
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/@form-validation/umd/styles/index.min.css" />
  <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" /> 
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">         
    
        <div class="card">
            <div class="card-datatable table-responsive">
                <table id="activities-table" class="datatables-users table border-top">              
                    <thead>
                        <tr>
                            <th>Avatar</th>
                            <th>Nama</th>
                            <th>Aktivitas</th>
                            <th>IP Address</th>
                            <th>Device</th>
                            <th>Deskripsi</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('footer-script')            
<script src="{{ asset('assets') }}/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endpush

@push('footer-Sec-script')
    <script>
        $(function () {
            $('#activities-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('office.activities.data') }}',
                columns: [
                    { data: 'avatar', name: 'avatar', orderable: false, searchable: false },
                    { data: 'fullname', name: 'user.fullname' },
                    { data: 'activity', name: 'activity' },
                    { data: 'ip_address', name: 'ip_address' },
                    { data: 'device_info', name: 'device_info' },
                    { data: 'description', name: 'description' },
                    { data: 'created_at', name: 'created_at' },
                ]
            });
        });
    </script>
@endpush