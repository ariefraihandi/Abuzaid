<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">    
    <title>Slip Gaji Bulan: {{ $namaBulan }} Tahun: {{ $tahun }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        /* Tabel utama */
        table {
            width: 100%;
            border-collapse: separate; /* Menggunakan border-collapse: separate untuk memisahkan sel */
            border-spacing: 3px; /* Jarak antar kolom dan baris */
        }

        /* Kelas untuk <td> luar (outer-td) */
        .outer-td {
            width: 33.33%;  /* 3 kolom */
            height: 40%;    /* 2 baris */
            border: none;
            text-align: center;
            vertical-align: middle;
            font-size: 15px;
        }

        /* Tabel kecil dalam kotak (inner-table) menyesuaikan lebar luar */
        .inner-table {
            width: 100%;  /* Agar tabel kecil mengisi seluruh lebar outer-td */
            border-collapse: collapse;
            margin: 0 auto;  /* Menjaga tabel berada di tengah */
        }

        /* Border untuk kolom pertama (label 'Name') */
        .inner-td-name {
            width: auto;  /* Setengah dari lebar tabel kecil */
            border: 1px solid #000;  /* Border di sekitar label "Name" */
            font-weight: bold;
            padding: 5px;
            text-align: left;  /* Agar "Name" rata kiri */
        }

        /* Menambahkan padding untuk nama pengguna dan menyesuaikan ukuran teks */
        .inner-td {
            width: auto;  /* Setengah dari lebar tabel kecil */
            padding: 5px;
            font-size: 16px;
            text-align: left;  /* Agar nama rata kiri */
        }

    </style>
</head>
<body>    
    <table>
        @foreach ($data as $row)
            <tr>
                @foreach ($row as $kotak)
                    <!-- <td> luar dengan kelas .outer-td -->
                    <td class="outer-td">
                        <!-- Tabel dalam kotak untuk menampilkan nama pengguna -->
                        <table class="inner-table">
                            <tr>
                                <td class="inner-td-name" colspan="2" style="text-align: center; font-weight: bold;">
                                    Slip Gaji {{ $namaBulan }}, {{ $tahun }}<br>
                                </td>
                            </tr>
                            <tr>
                                <td class="inner-td-name">Nama</td>                                  
                                <td class="inner-td-name">{{ $kotak['nama'] }}</td>  
                            </tr>
                            <tr>
                                <td class="inner-td-name">Jabatan</td>                                  
                                <td class="inner-td-name">{{ ucwords(strtolower($kotak['jabatan'])) }}</td>
                            </tr>
                            <tr style="background-color: #007bff; color: white;">
                                <td class="inner-td-name">Gaji Pokok</td>                                  
                                <td class="inner-td-name">{{ number_format($kotak['total_gaji'], 0, ',', '.') }}</td>  
                            </tr>
                                                                              
                            <tr style="background-color: #dc3545; color: white;">
                                <td class="inner-td-name">Ambilan</td>
                                <td class="inner-td-name">{{ number_format($kotak['total_ambilan'], 0, ',', '.') }}</td>
                            </tr>

                            <tr style="background-color: #17a2b8; color: white;">
                                <td class="inner-td-name">Bonus</td>
                                <td class="inner-td-name">{{ number_format($kotak['total_bonus'], 0, ',', '.') }}</td>
                            </tr>
                            
                            <tr style="background-color: #28a745; color: white;">
                                <td class="inner-td-name">Gaji Bersih</td>
                                <td class="inner-td-name">
                                    {{ number_format($kotak['total_gaji'] + $kotak['total_bonus'] - $kotak['total_ambilan'], 0, ',', '.') }}
                                </td>  
                            </tr>                          
                        </table>
                        <br>
                        <table>
                            <tr>
                                <td>
                                    <div style="margin-left: 180px; font-size: 12px;">Lhokseumawe, {{ $kotak['transaction_date'] }}</div>
                                    <div style="margin-left: 180px; font-size: 12px;">Kasir<br><br><br><br>
                                        EKA NAZILA
                                    </div>
                                </td>
                            </tr>
                        </table>
                        
                        
                        
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>
</body>
</html>
