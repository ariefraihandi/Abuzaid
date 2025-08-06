<!DOCTYPE html>
<html xmlns:v-on="http://www.w3.org/1999/xhtml"
      xmlns:v-bind="http://www.w3.org/1999/xhtml"
      xmlns:v-pre="http://www.w3.org/1999/xhtml">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{$title}} {{$subtitle}}</title>
        <link rel="icon" type="image/x-icon" href="{{ asset('assets') }}/img/favicon/fav-icon.png" />
        <style>
            body {
            font-family: Arial, sans-serif;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            /* border: 1px solid #ddd; */
            padding: 8px;
            text-align: left;
        }
        th {
            /* background-color: #f2f2f2; */
        }
        .page-break {
            page-break-after: always;
        }
        .image-container {
            margin-top: 45px;
            margin-bottom: 10px;
        }
        body {
            position: relative;
        }
        h3 {
            text-align: center;
            font-family: Arial, sans-serif;
            font-size: 18px; /* Misalnya, ukuran font 18 piksel */
        }
        
        .bg-image {
            position: absolute;
            top: 0;
            left: 0;
            /* width: 100%;
            height: 100%; */
            z-index: -1;
            opacity: 1;
        }
        </style>
    </head>
    <body style="margin: 0;">  
            <img src="{{ $kopSuratImage }}" alt="Kop Surat" class="kop-surat-image" style="position: absolute; top: -45px; left: -45px; width: 115%; z-index: -1;">
        <img src="{{ $bgImage }}" alt="Background" class="bg-image" style="position: fixed; top: 0;  width: 114%; left: -45px; top: -45px;">
        <div style="position: relative;">       
        </div>
        <br>
        <br>  
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <h3>SLIP GAJI</h3>     
        <h3>{{$formattedDate}}</h3>     

        <div>
            <table id="dataTable" style="border-collapse: collapse; width: 100%; border: 1px solid black;">
                <thead style="background-color: #BA0000; color: #E8B014;">
                    <tr>
                        <th style="border: 1px solid black; text-align: center; font-size: 12px; width: 30%;">DESKRIPSI</th>
                        <th style="border: 1px solid black; text-align: center; font-size: 12px; width: 70%;">DETAIL</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="border: 1px solid black; font-size: 12px;">Nama</td>
                        <td style="border: 1px solid black; font-size: 12px;">{{ $karyawan->fullname ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid black; font-size: 12px;">Jabatan</td>
                        <td style="border: 1px solid black; font-size: 12px;">{{ $karyawan->jabatan ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid black; font-size: 12px;">Gaji Pokok</td>
                        <td style="border: 1px solid black; font-size: 12px;">Rp. {{ number_format($karyawan->salary) }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid black; font-size: 12px;">Keterangan</td>
                        <td style="border: 1px solid black; font-size: 12px;">{{ $transaction->description }}</td>
                    </tr>
                   
                    <tr>
                        <td style="border: 1px solid black; font-size: 12px;">Total Gaji</td>
                        <td style="border: 1px solid black; font-size: 12px;">Rp. {{ number_format($transaction->transaction_amount) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td style="border: 1px solid black; font-size: 15px; text-align: right;" colspan="1"><strong>TOTAL:</strong></td>
                        <td style="border: 1px solid black; background-color: #BA0000; color: #ffffff; font-size: 15px;">
                            <strong>Rp. {{ number_format($transaction->transaction_amount) }}</strong>
                        </td>
                    </tr>
                </tfoot>                
            </table>
        </div>

        </div>
        <br>
        <div class="table-responsive">
            <table id="dataTable" style="border: none; width: 100%;">
                <thead>
                    <tr>
                        <td style="width: 33.33%;"></td>
                        <td style="width: 33.33%;"></td>
                        <td style="width: 33.33%; font-size: 14px; text-align: center;">
                            Lhokseumawe<br><strong>Aceh Mediatama Indonesia</strong>
        
                            <!-- Menampilkan QR Code di atas nama kasir -->
                            <div >
                                <img src="{{ $qrCodeData }}" alt="QR Code" style="width: 100px; height: auto;">
                            </div>
        
                            <span style="text-decoration: underline;">DEDY MAULANA</span><br>Direktur
                        </td>
                    </tr>
                </thead>
            </table>
        </div>
        
        
        
    </body>
</html>