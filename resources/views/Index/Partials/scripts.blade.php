    <script src="{{ asset('assets') }}/vendor/libs/jquery/jquery.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/popper/popper.js"></script>
    <script src="{{ asset('assets') }}/vendor/js/bootstrap.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/hammer/hammer.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/i18n/i18n.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="{{ asset('assets') }}/vendor/js/menu.js"></script>
    
    @stack('footer-script')
    
    <script src="{{ asset('assets') }}/js/main.js"></script>
   
    @stack('footer-Sec-script')
    

    {{-- SweetAlert2   --}}
    @if (session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: '{{ session('title', 'Sukses!') }}', // Default title 'Sukses!'
            text: '{{ session('success') }}',
        });
    </script>
    @endif

    @if (session('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: '{{ session('title', 'Gagal!') }}', // Default title 'Gagal!'
            text: '{{ session('error') }}',
        });
    </script>
    @endif

    @if ($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: '{{ session('title', 'Terjadi Kesalahan!') }}',
            html: '<ul style="text-align: left;">' +
                @foreach ($errors->all() as $error)
                    '<li>{{ $error }}</li>' +
                @endforeach
                '</ul>',
        });
    </script>
    @endif
{{--! SweetAlert2   --}}

