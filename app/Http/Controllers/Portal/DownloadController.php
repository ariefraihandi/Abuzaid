<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SendInvoice;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\ItemInvoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\Label\Font\OpenSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use PDF;

class DownloadController extends Controller
{
    public function printInvoice($invoiceNumber)
    {        
        $invoiceData = Invoice::where('invoice_number', $invoiceNumber)->first();

        if (!$invoiceData) {            
            abort(404);
        }

        $customer = Customer::where('uuid', $invoiceData->customer_uuid)->first();

        $items = ItemInvoice::where('invoice_id', $invoiceNumber)->get();
        
        app()->setLocale('id');

        $formattedDate = Carbon::parse($invoiceData->created_at)->isoFormat('LL'); // Format "29 Januari 2024"

        $subtotal = $items->sum(function ($item) {
            return ($item->harga_satuan * $item->qty * $item->ukuran)-$item->discount;
        });
       
        $total = $items->sum(function ($item) {
            return $item->harga_satuan * $item->qty * $item->ukuran;
        });

        $discount = $items->sum(function ($item) {
            return $item->discount;
        });

        $totaled         = "Rp. " . number_format($total, 0) . ",-";
        $format_subtotal = "Rp. " . number_format($subtotal, 0) . ",-";
        $format_discount = "Rp. " . number_format($discount, 0) . ",-";

        $firstItem = $items->first();

        if ($firstItem) {
            $tax = $firstItem->tax . "%";
        } else {            
            $tax = "0%";
        }
        
        $panjar_amount      = $invoiceData->panjar_amount;
        $total_amount       = $invoiceData->total_amount - $invoiceData->panjar_amount;
        $format_panjar      = "Rp. " . number_format($panjar_amount, 0) . ",-";
        $format_total       = "Rp. " . number_format($total_amount, 0) . ",-";
        $background         = 'bg-report.png';
        $kopSuratImage      = public_path('assets/img/report/kop.png');                        
        $logo               = public_path('assets/img/icons/brands/logo-kecil.png');                                             
        $bgImage            = public_path('assets/img/report/' . $background);      
                    
        $builder = new Builder(
            writer: new PngWriter(),
            writerOptions: [],
            validateResult: false,
            data: 'https://apps.atjehmediatama.co.id/invoice/status/' . $invoiceNumber,  // Dynamic URL
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 150,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            logoPath: public_path('assets/img/report/amilogo.png'), // Path to the logo image
            logoResizeToWidth: 60, // Resize logo to width 50px
            logoPunchoutBackground: false, // Optional: this removes the background of the logo
        );

        $result = $builder->build();
        $qrCodeData = $result->getDataUri(); 

        $data = [
            'title'             => 'Unduh Invoice',
            'subtitle'          => '#' . $invoiceNumber,
            'bgImage'           => $bgImage,
            'kopSuratImage'     => $kopSuratImage,
            'logo'              => $logo,
            'formattedDate'     => $formattedDate,
            'totas'             => $totaled,
            'subtotal'          => $format_subtotal,
            'panjar_amount'     => $format_panjar,
            'discount'          => $format_discount,
            'total'             => $format_total,
            'tax'               => $tax,
            'invoice'           => $invoiceData,
            'customer'          => $customer,
            'items'             => $items,
            'qrCodeData'        => $qrCodeData,
        ];

        $pdf = PDF::loadView('Konten.Invoice.pdfInvoice', $data);
        return $pdf->stream('Invoice.pdf');        
    }
    
    public function printSlip($transaksi_id)
    {
        // Ambil transaksi berdasarkan ID
        $transaction = FinancialTransaction::findOrFail($transaksi_id);

        // Ambil reference_number
        $referenceNumber = $transaction->reference_number;

        // Ambil user_id setelah karakter '_'
        $userId = Str::afterLast($referenceNumber, '_');

        // Cek apakah user dengan ID tersebut ada
        $user = User::find($userId);  // Mencari berdasarkan user_id
        // Jika user tidak ditemukan, cari berdasarkan old_id
        if (!$user) {
            $user = User::where('old_id', $userId)->first();  // Mencari berdasarkan old_id
        }
        app()->setLocale('id');
        $background         = 'bg-report.png';
        $kopSuratImage      = public_path('assets/img/report/kop.png');                        
        $logo               = public_path('assets/img/icons/brands/logo-kecil.png');                                             
        $bgImage            = public_path('assets/img/report/' . $background);  
        $formattedDate = Carbon::parse($transaction->transaction_date)->isoFormat('MMMM YYYY');


         $builder = new Builder(
            writer: new PngWriter(),
            writerOptions: [],
            validateResult: false,
            data: 'https://apps.atjehmediatama.co.id/slip/status/' . $transaction->id,  // Dynamic URL
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 150,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            logoPath: public_path('assets/img/report/amilogo.png'), // Path to the logo image
            logoResizeToWidth: 60, // Resize logo to width 50px
            logoPunchoutBackground: false, // Optional: this removes the background of the logo
        );

        $result = $builder->build();
        $qrCodeData = $result->getDataUri(); 

          $data = [
            'title'             => 'Unduh Slip Gaji',
            'subtitle'          => '#' . $user->fullname,
            'bgImage'           => $bgImage,
            'kopSuratImage'     => $kopSuratImage,
            'logo'              => $logo,
            'formattedDate'     => $formattedDate,
            'karyawan'          => $user,
            'transaction'       => $transaction,
          
            'qrCodeData'        => $qrCodeData,
        ];

        $pdf = PDF::loadView('Konten.Invoice.pdfSlip', $data);
        return $pdf->stream('Slip_Gaji_'. $user->fullname .'_'.$formattedDate.'.pdf');      
    }


    public function unduhInvoice(Request $request)
    {
        // Mengambil nilai invoice_number dan token dari URL
        $invoiceNumber = $request->query('invoice_number');
        $token = $request->query('token');

        // Cari data di database berdasarkan invoice_number dan token
        $invoice = SendInvoice::where('inv_number', $invoiceNumber)
                                ->where('token', $token)
                                ->first();
        
        if ($invoice) {
            $invoiceData = Invoice::where('invoice_number', $invoiceNumber)->first();

            if (!$invoiceData) {                
                abort(404);
            }

            // Retrieve customer data based on the customer_uuid in the invoice
            $customer = Customer::where('uuid', $invoiceData->customer_uuid)->first();

            // Retrieve item data based on the invoice_id in the ItemInvoice (assuming it might be multiple items)
            $items = ItemInvoice::where('invoice_id', $invoiceNumber)->get();

            // Set locale to Indonesian
            app()->setLocale('id');

            $formattedDate = Carbon::parse($invoiceData->created_at)->isoFormat('LL'); // Format "29 Januari 2024"

            $subtotal = $items->sum(function ($item) {
                return ($item->harga_satuan * $item->qty * $item->ukuran)-$item->discount;
            });
           
            $total = $items->sum(function ($item) {
                return $item->harga_satuan * $item->qty * $item->ukuran;
            });

            $discount = $items->sum(function ($item) {
                return $item->discount;
            });

            $totaled         = "Rp. " . number_format($total, 0) . ",-";
            $format_subtotal = "Rp. " . number_format($subtotal, 0) . ",-";
            $format_discount = "Rp. " . number_format($discount, 0) . ",-";

            $firstItem = $items->first();

            if ($firstItem) {
                $tax = $firstItem->tax . "%";
            } else {
                // Handle the case when no item with the given invoice_id is found
                // You can set a default tax value or handle it based on your requirements
                $tax = "0%";
            }

            $panjar_amount      = $invoiceData->panjar_amount;
            $total_amount       = $invoiceData->total_amount - $invoiceData->panjar_amount;
            $format_panjar      = "Rp. " . number_format($panjar_amount, 0) . ",-";
            $format_total       = "Rp. " . number_format($total_amount, 0) . ",-";
            $background         = 'bg-report.png';
            $kopSuratImage      = public_path('assets/img/report/kop.png');     
            $link               = public_path('assets/img/report/kop.png');                        
            $logo               = public_path('assets/img/icons/brands/logo-kecil.png');
            $stemp              = public_path('assets/img/report/stemp-ami.png');                           
            $bgImage            = public_path('assets/img/report/' . $background);        

            $builder = new Builder(
                writer: new PngWriter(),
                writerOptions: [],
                validateResult: false,
                data: 'https://apps.atjehmediatama.co.id/invoice/status/' . $invoiceNumber,  // Dynamic URL
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 150,
                margin: 10,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                logoPath: public_path('assets/img/report/amilogo.png'), // Path to the logo image
                logoResizeToWidth: 60, // Resize logo to width 50px
                logoPunchoutBackground: false, // Optional: this removes the background of the logo
            );
    
            $result = $builder->build();
            $qrCodeData = $result->getDataUri(); 

            $data = [
                'title'             => 'Unduh Invoice',
                'subtitle'          => '#' . $invoiceNumber,
                'bgImage'           => $bgImage,
                'kopSuratImage'     => $kopSuratImage,
                'logo'              => $logo,
                'stemp'             => $stemp,
                'logoPath'          => $link,
                'formattedDate'     => $formattedDate,
                'totas'             => $totaled,
                'subtotal'          => $format_subtotal,
                'panjar_amount'     => $format_panjar,
                'discount'          => $format_discount,
                'total'             => $format_total,
                'tax'               => $tax,
                'invoice'           => $invoiceData,
                'customer'          => $customer,
                'items'             => $items,
                'qrCodeData'        => $qrCodeData,
            ];

            $pdf = PDF::loadView('Konten.Invoice.pdfInvoiceSend', $data);
            return $pdf->stream('Invoice.pdf');  
        } else {
            // Jika data tidak ditemukan, Anda dapat memberikan respons sesuai
            return response()->json(['success' => false, 'message' => 'Invoice tidak ditemukan'], 404);
        }
    }

    public function sendInvoice(Request $request)
    {
        $invoiceNumber  = $request->query('invoiceNumber');
        $customerUuid   = $request->query('customerUuid');

        // Cari data customer berdasarkan UUID
        $customer       = Customer::where('uuid', $customerUuid)->first();
        $invoice        = Invoice::where('invoice_number', $invoiceNumber)->first();

        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 404);
        }
        
        if (!$invoice) {
            return response()->json(['error' => 'Customer not found'], 404);
        }

        // Ambil nomor HP dari kolom phone
        $phoneNumber = $customer->phone;

        // Lakukan perubahan format nomor HP jika diperlukan
        if (substr($phoneNumber, 0, 1) === '0') {
            $phoneNumber = '62' . substr($phoneNumber, 1);
        } elseif (substr($phoneNumber, 0, 1) === '8') {
            $phoneNumber = '62' . $phoneNumber;
        }

        // Buat generate random string 20 angka untuk token
        $token = Str::random(20);

        // Buat pesan untuk dikirim melalui WhatsApp
        $message = "Assalamualaikum Bapak/Ibu *" . $customer->name . ".*\n\nKami berharap Bapak/Ibu dalam keadaan baik-baik saja.\n\nKami ingin menginformasikan bahwa:\n\nkami telah mengirimkan sebuah Tagihan Invoice dengan nomor *#" . $invoiceNumber . ".* \n\nJumlah tagihan jatuh tempo adalah sebesar *Rp. " . number_format($invoice->total_amount - $invoice->panjar_amount, 0) . ",-*.\n\nInvoice dapat diunduh melalui link berikut:\n\n" . url('/unduh/invoice?invoice_number=' . $invoiceNumber . '&token=' . $token) . "\n\nPesan Dikirim Otomatis Melalui atjehmediatama.co.id";

        // Simpan data pengiriman invoice ke database
        $sendInvoice = new SendInvoice();
        $sendInvoice->uuid = $customerUuid;
        $sendInvoice->phone = $phoneNumber;
        $sendInvoice->message = $message;
        $sendInvoice->inv_number = $invoiceNumber;
        $sendInvoice->token = $token;
        $sendInvoice->save();

        // Lakukan redirect ke WhatsApp dengan pesan yang telah dibuat
        $waUrl = 'https://wa.me/' . $phoneNumber . '?text=' . urlencode($message);
        $redirectBackUrl = redirect()->back()->getTargetUrl();
        
        // Mengembalikan respons dalam bentuk JavaScript
        return "<script>window.open('$waUrl', '_blank');window.location.href = '$redirectBackUrl';</script>";
        
    }
    
   
    public function laporanPdf(Request $request)
    {
        try {
            Carbon::setLocale('id');
            $startDate = $request->input('startDate');
            $endDate = $request->input('endDate');

            if (!$startDate || !$endDate) {
                $startDate = now()->startOfDay();
                $endDate = now()->endOfDay();
                $startDa = now()->startOfDay();
                $endDa = now()->endOfDay();
            } else {
                $startDate = Carbon::parse($startDate)->startOfDay();
                $endDate = Carbon::parse($endDate)->endOfDay();
                $startDa = Carbon::parse($startDate)->startOfDay();
                $endDa = Carbon::parse($endDate)->endOfDay();
            }

            $diffInDays = $endDate->diffInDays($startDate);
            $jenis = '';

            if ($diffInDays == 0) {
                $jenis          = 'Harian';
                $starting       = Carbon::createFromDate(2023, 12, 1);
                $yesterday      = $startDate->copy()->subDay();
                $dayName        = $this->getIndonesianDayName($startDate);
                $tanggal        = $startDate->translatedFormat('d F Y');
                $kopSuratImage  = public_path('assets/img/report/kop.png');   
                $bgImage        = public_path('assets/img/report/bg-report.png');         
                $coverLaporan   = public_path('assets/img/report/newCover.jpg');  

                $invoiceData    = Invoice::getInv($startDate, $endDate);
                $incomeData     = FinancialTransaction::getIncomeForReport($startDate, $endDate);
                $sumIncome      = FinancialTransaction::getIncomeForReport($startDate, $endDate)->sum('transaction_amount');
                $outcomeData    = FinancialTransaction::getOutcomeByRange($startDate, $endDate);
                $sumOutcome     = FinancialTransaction::getOutcomeByRange($startDate, $endDate)->sum('transaction_amount');
                $topupData      = FinancialTransaction::getTopupDataByRange($startDate, $endDate);
                $sumTopup       = FinancialTransaction::getTopupDataByRange($startDate, $endDate)->sum('transaction_amount');
                $setorData      = FinancialTransaction::getSetorDataByRange($startDate, $endDate);
                $sumSetor       = FinancialTransaction::getSetorDataByRange($startDate, $endDate)->sum('transaction_amount');

                //Geting Saldo Sisa
                    $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
                    $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
                    $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
                    $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
                    $sisaBefore         = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
                //!Geting Saldo Sisa

                $invoiceTot     = Invoice::getInv($startDate, $endDate)->sum('total_amount');                
                $invoicePan     = Invoice::whereBetween('created_at', [$startDate, $endDate])->sum('panjar_amount');
                $invoiceBon     = Invoice::getBon($startDate, $endDate);        
                $view           ='harian';     
                // dd($sisaBefore);
                $data = [
                    //Config
                        'title'             => 'Laporan ' . $jenis,
                        'subtitle'          => 'Pdf',
                        'jenis'             => $jenis,
                        'dayName'           => $dayName,
                        'tanggal'           => $tanggal,
                        
                        'coverLaporan'      => $coverLaporan,
                        'bgImage'           => $bgImage,
                        'kopSuratImage'     => $kopSuratImage,
                    //!Config
                    //Invoice    
                        'invoiceData'       => $invoiceData,
                        'invoiceTot'        => $invoiceTot,
                        'invoicePan'        => $invoicePan,
                        'invoiceBon'        => $invoiceBon,
                    //!Invoice    
                    //Income
                        'incomeData'        => $incomeData,
                        'sumIncome'         => $sumIncome,
                    //!Income
                    //Outcome
                        'outcomeData'       => $outcomeData,
                        'sumOutcome'        => $sumOutcome,
                    //!Outcome
                    //Topup
                        'topupData'         => $topupData,
                        'sumTopup'          => $sumTopup,
                    //!Topup
                    //Setor
                        'setorData'         => $setorData,
                        'sumSetor'          => $sumSetor,
                    //!Setor
                    //Sisa
                        'sisaBefore'          => $sisaBefore,
                    //!Sisa
                ];   
             
            } elseif ($diffInDays > 0 && $diffInDays <= 6) {
                $jenis          = 'Mingguan';
                $dayName        = '';
                $dateStart      = $startDate->day;   
                $dateEnd        = $endDate->translatedFormat('d F Y');
                $tanggal        = $dateStart . ' s.d ' . $dateEnd;
                $invoiceData    = Invoice::getInv($startDate, $endDate);
                $invoiceTot     = Invoice::getInv($startDate, $endDate)->sum('total_amount');
                $invoicePan     = Invoice::whereBetween('created_at', [$startDate, $endDate])->sum('panjar_amount');
                $invoiceBon     = Invoice::getBon($startDate, $endDate);
            } elseif ($diffInDays >= 28 && $diffInDays <= 31) {
                $jenis          = 'Bulanan';           
                $starting       = Carbon::createFromDate(2023, 12, 1);
                $yesterday      = $startDate->copy()->subDay();
                $dayName        = $this->getIndonesianDayName($startDate);
                $tanggal        = $startDate->translatedFormat('F Y');
                $lastMonth      = $startDate->copy()->subMonth()->locale('id')->monthName;            

                $kopSuratImage  = public_path('assets/img/report/kop.png');   
                $bgImage        = public_path('assets/img/report/bg-report.png');         
                $coverLaporan   = public_path('assets/img/report/newCover.jpg');  

                $invoiceData    = Invoice::getInv($startDate, $endDate);
             
                $incomeData     = FinancialTransaction::getIncomeForReport($startDate, $endDate);
                $sumIncome      = FinancialTransaction::getIncomeForReport($startDate, $endDate)->sum('transaction_amount');
                $outcomeData    = FinancialTransaction::getOutcomeByRange($startDate, $endDate);
                $sumOutcome     = FinancialTransaction::getOutcomeByRange($startDate, $endDate)->sum('transaction_amount');
                $topupData      = FinancialTransaction::getTopupDataByRange($startDate, $endDate);
                $sumTopup       = FinancialTransaction::getTopupDataByRange($startDate, $endDate)->sum('transaction_amount');
                $setorData      = FinancialTransaction::getSetorDataByRange($startDate, $endDate);
                $sumSetor       = FinancialTransaction::getSetorDataByRange($startDate, $endDate)->sum('transaction_amount');

                //Geting Saldo Sisa
                    $incomeForSisa      = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
                    $outcomeForSisa     = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
                    $topupForSisa       = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
                    $setorKasForSisa    = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
                    $sisaBefore         = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;          
                //!Geting Saldo Sisa

                $invoiceTot     = Invoice::getInv($startDate, $endDate)->sum('total_amount');                
                $invoicePan     = Invoice::whereBetween('created_at', [$startDate, $endDate])->sum('panjar_amount');
                $invoiceBon     = Invoice::getBon($startDate, $endDate);        
                $dates          = $this->generateDateRange($startDate, $endDate);
                $keuangan       = $this->generateDateForkeuangan($startDa, $endDa);
                $view           ='bulanan';          
                $data = [
                    //Config
                        'title'             => 'Laporan ' . $jenis,
                        'subtitle'          => 'Pdf',
                        'jenis'             => $jenis,
                        'dayName'           => $dayName,
                        'tanggal'           => $tanggal,
                        'dates'             => $dates,
                        'lasrMonth'         => $lastMonth,
                        
                        'coverLaporan'      => $coverLaporan,
                        'bgImage'           => $bgImage,
                        'kopSuratImage'     => $kopSuratImage,
                    //!Config
                    //Invoice    
                        'invoiceData'       => $invoiceData,
                        'invoiceTot'        => $invoiceTot,
                        'invoicePan'        => $invoicePan,
                        'invoiceBon'        => $invoiceBon,                       
                    //!Invoice    
                    //Keuangan
                        'keuangan'          => $keuangan,
                        'sumIncome'         => $sumIncome,
                        'sumOutcome'        => $sumOutcome,
                        'sumTopup'          => $sumTopup,
                        'sumSetor'          => $sumSetor,
                        'sisaBefore'        => $sisaBefore,
                    //!Keuangan                       
                ];   
             
            } elseif ($diffInDays >= 364) {
                $jenis          = 'Tahunan';
                $dayName        = '';
                $tahun          = $startDate->year;
                $tanggal        = $tahun;    
                $view           ='tahunan';    
                $kopSuratImage  = public_path('assets/img/report/kop.png');   
                $bgImage        = public_path('assets/img/report/bg-report.png');         
                $coverLaporan   = public_path('assets/img/report/newCover.jpg');                  
                $dataTahunan    = $this->generateDataTahunan($startDate, $endDate);
                $tanAwalTahun   = $startDate->copy()->startOfYear();
                $tanAkhirTahun  = $endDate->copy()->endOfYear();
                $totalIncome    = FinancialTransaction::getIncomeRangeAmount($tanAwalTahun, $tanAkhirTahun);
                $totalOutcome   = FinancialTransaction::getOutTransAmountByRange($tanAwalTahun, $tanAkhirTahun);
                $totalMargin    = $totalIncome-$totalOutcome;
                $totalPesen     = round(($totalOutcome != 0) ? (($totalIncome - $totalOutcome) / $totalOutcome) * 100 : 0);
                // dd($tanggalAwalTahun, $tanggalAkhirTahun);
                $data = [
                    //Config
                        'title'             => 'Laporan ' . $jenis,
                        'subtitle'          => 'Pdf',
                        'jenis'             => $jenis,
                        'dayName'           => $dayName,
                        'tanggal'           => $tanggal,                                                                    
                        'coverLaporan'      => $coverLaporan,
                        'bgImage'           => $bgImage,
                        'kopSuratImage'     => $kopSuratImage,
                    //!Config
                    //Data
                        'dataTahunan'       => $dataTahunan,
                        'totalIncome'       => $totalIncome,
                        'totalOutcome'      => $totalOutcome,
                        'totalMargin'       => $totalMargin,
                        'totalPesen'        => $totalPesen,
                    //!Data

                ];
            } else {
                $jenis          = 'Keuangan';
                $dayName        = '';
                $dateStart      = $startDate->day;   
                $dateEnd        = $endDate->translatedFormat('d F Y');
                $tanggal        = $dateStart . ' s.d ' . $dateEnd;
                $invoiceData    = Invoice::getInv($startDate, $endDate);
                $invoiceTot     = Invoice::getInv($startDate, $endDate)->sum('total_amount');
                $invoicePan     = Invoice::getInvPJ($startDate, $endDate)->sum('panjar_amount');
                $invoiceBon     = Invoice::getBon($startDate, $endDate);
            }                        
            
            $pdf = PDF::loadView("Konten.Keuangan.Laporan.$view", $data);                
            return $pdf->stream('Laporan.pdf');

          
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function generateDateRange(Carbon $start, Carbon $end) {
        $dates = [];
    
        while ($start->lte($end)) {
            $startDate = $start->copy();
            $endDate = $start->copy()->endOfDay();
            $invoiceData = Invoice::getInv($startDate, $endDate);
    
            $dates[] = [
                'start' => $startDate,
                'end' => $endDate,
                'invoiceData' => $invoiceData,
            ];
    
            $start->addDay();
        }
    
        return $dates;
    }

    public function generateDateForkeuangan(Carbon $start, Carbon $end) {
        // Inisialisasi tanggal starting di luar loop
        $starting = Carbon::createFromDate(2023, 12, 1);
    
        $tanggals = [];
    
        // Iterasi melalui setiap tanggal dalam rentang
        while ($start->lte($end)) {
            // Tetapkan yesterday, startDate, dan endDate untuk setiap tanggal
            $yesterday = $start->copy()->subDay()->endOfDay();
            $startDate = $start->copy();
            $endDate = $start->copy()->endOfDay();
    
            // Dapatkan data pendapatan untuk tanggal saat ini
            $income         = FinancialTransaction::getIncomeRangeAmount($startDate, $endDate);
            $outcome        = FinancialTransaction::getOutTransAmountByRange($startDate, $endDate);
            $topup          = FinancialTransaction::getTopUpAmountByRange($startDate, $endDate);
            $setorKas       = FinancialTransaction::getSetorKasAmountByRange($startDate, $endDate);
            
            $incomeSisa     = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
            $outcomeSisa    = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
            $topupSisa      = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
            $setorKasSisa   = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
            $saldoLampau    = $incomeSisa+$topupSisa-$outcomeSisa-$setorKasSisa;
            $sisakas        = $saldoLampau+$income+$topup-$outcome-$setorKas;
    
            // Tambahkan data ke dalam array tanggals
            $tanggals[] = [
                'starting'      => $starting, 
                'yesterday'     => $yesterday,
                'start'         => $startDate,
                'end'           => $endDate,
                'income'        => $income,
                'outcome'       => $outcome,
                'topup'         => $topup,
                'setorKas'      => $setorKas,
                'sisakas'   => $sisakas,
                'saldoLampau'   => $saldoLampau,
            ];
    
            // Lanjutkan ke tanggal berikutnya
            $start->addDay();
        }
    
        // Kembalikan array dari tanggal-tanggal yang telah diinisialisasi
        return $tanggals;
    }
    
    public function generateDataTahunan(Carbon $start, Carbon $end)
    {
        $dataTahunan = array();
        $currentDate = $start->copy();

        while ($currentDate->lte($end)) {
            $bulan          = $this->bulanIndonesia($currentDate->month);
            $tanggalAwal    = $currentDate->copy()->startOfMonth()->toDateString();
            $tanggalAkhir   = $currentDate->copy()->endOfMonth()->toDateString();

            $pendapatan     = FinancialTransaction::getIncomeRangeAmount($tanggalAwal, $tanggalAkhir);
            $pengeluaran    = FinancialTransaction::getOutTransAmountByRange($tanggalAwal, $tanggalAkhir);

            $margin         = $pendapatan - $pengeluaran;
            $persentase     = round(($pengeluaran != 0) ? (($pendapatan - $pengeluaran) / $pengeluaran) * 100 : 0);

            $dataTahunan[] = array(
                'bulan'         => $bulan,
                'tanggal_awal'  => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'pendapatan'    => $pendapatan,
                'pengeluaran'   => $pengeluaran,
                'margin'        => $margin,
                'persentase'    => $persentase
            );

            // Pindah ke bulan berikutnya
            $currentDate->addMonth();
        }

        return response()->json($dataTahunan)->getData();
    }

    

    private function bulanIndonesia($bulan)
    {
        $daftarBulan = array(
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        );

        return $daftarBulan[$bulan];
    }

    public function getIndonesianDayName($date) {
        $dayNameEnglish = $date->format('l'); // Mendapatkan nama hari dalam bahasa Inggris
        $dayNameLower = strtolower($dayNameEnglish); // Mengonversi nama hari menjadi huruf kecil
        $dayNamesIndonesian = [
            'monday' => 'Senin',
            'tuesday' => 'Selasa',
            'wednesday' => 'Rabu',
            'thursday' => 'Kamis',
            'friday' => 'Jumat',
            'saturday' => 'Sabtu',
            'sunday' => 'Minggu'
        ];
        return $dayNamesIndonesian[$dayNameLower]; // Mendapatkan nama hari dalam bahasa Indonesia
    }
    
    
}

