<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Status</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.css" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .invoice-header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .invoice-header::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
            animation: shine 3s infinite;
        }
        
        @keyframes shine {
            0% { transform: rotate(30deg) translate(-10%, -10%); }
            50% { transform: rotate(30deg) translate(10%, 10%); }
            100% { transform: rotate(30deg) translate(-10%, -10%); }
        }
        
        .status-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-top: -30px;
            position: relative;
            z-index: 10;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .status-icon {
            font-size: 60px;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .status-unpaid { color: #dc3545; }
        .status-partial { color: #ffc107; animation: pulse 1.5s infinite; }
        .status-paid { color: #28a745; }
        
        .badge-status {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            display: inline-block;
        }
        
        .invoice-info {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: 500;
            color: #666;
        }
        
        .info-value {
            font-weight: 600;
            text-align: right;
        }
        
        .amount-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            text-align: center;
        }
        
        .total-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 10px 0;
        }
        
        .remaining-amount {
            font-size: 1.8rem;
            font-weight: 600;
            color: #e74c3c;
            margin: 15px 0 5px;
        }
        
        .amount-label {
            font-size: 1rem;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-pay {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(106, 17, 203, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-pay:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(106, 17, 203, 0.4);
        }
        
        .btn-download {
            background: white;
            border: 1px solid #6a11cb;
            color: #6a11cb;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 30px;
            transition: all 0.3s ease;
        }
        
        .btn-download:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        
        .watermark {
            position: absolute;
            opacity: 0.05;
            font-size: 15rem;
            font-weight: 900;
            color: #6a11cb;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
            user-select: none;
        }
        
        /* Style untuk modal pembayaran */
        .bank-account {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .copy-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #6a11cb;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .copy-btn:hover {
            background: #2575fc;
        }
        
        .bank-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .account-number {
            font-family: monospace;
            font-size: 1.1rem;
            color: #2575fc;
            margin-bottom: 5px;
        }
        
        .account-name {
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="invoice-container">
            <!-- Header dengan animasi shine -->
            <div class="invoice-header">
                <h1 class="mb-0">INVOICE</h1>
                <p class="mb-3">Status Pembayaran</p>
                <div class="watermark">INVOICE</div>
            </div>
            
            <!-- Status card dengan animasi -->
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="status-card text-center">
                            <!-- Ikon status dengan animasi berbeda berdasarkan status -->
                            @if($invoice->status == 0)
                                <div class="status-icon status-unpaid">
                                    <i class="fas fa-times-circle"></i>
                                </div>
                                <h3 class="mb-3">Invoice Belum Dibayar</h3>
                                <span class="badge-status bg-danger bg-opacity-10 text-danger">BELUM DIBAYAR</span>
                            @elseif($invoice->status == 1)
                                <div class="status-icon status-partial">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <h3 class="mb-3">Pembayaran Sebagian</h3>
                                <span class="badge-status bg-warning bg-opacity-10 text-warning">PANJAR</span>
                            @elseif($invoice->status == 2)
                                <div class="status-icon status-paid">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h3 class="mb-3">Pembayaran Lunas</h3>
                                <span class="badge-status bg-success bg-opacity-10 text-success">LUNAS</span>
                            @endif
                            
                            <!-- Informasi dasar invoice -->
                            <div class="invoice-info">
                                <div class="info-row">
                                    <span class="info-label">Nomor Invoice</span>
                                    <span class="info-value">#{{ $invoice->invoice_number }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Tanggal Dibuat</span>
                                    <span class="info-value">{{ $invoice->created_at->format('d F Y H:i') }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Nama Invoice</span>
                                    <span class="info-value">{{ $invoice->invoice_name }}</span>
                                </div>
                                @if($invoice->status == 2)
                                <div class="info-row">
                                    <span class="info-label">Tanggal Pelunasan</span>
                                    <span class="info-value">{{ $paymentDate }}</span>
                                </div>
                                @endif
                            </div>
                            
                            <!-- Jumlah tagihan -->
                            <div class="amount-card">
                                <div class="amount-label">Total Tagihan</div>
                                <div class="total-amount">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</div>
                                
                                @if($invoice->status == 1)
                                    <div class="amount-label" style="margin-top: 25px;">Sisa Pembayaran</div>
                                    <div class="remaining-amount">Rp {{ number_format($invoice->total_amount - $invoice->panjar_amount, 0, ',', '.') }}</div>
                                    <small class="text-muted">(Telah dibayar Rp {{ number_format($invoice->panjar_amount, 0, ',', '.') }})</small>
                                @endif
                            </div>
                            
                            <!-- Tombol aksi -->
                            <div class="action-buttons">
                                @if($invoice->status != 2)
                                    <button class="btn btn-pay" data-bs-toggle="modal" data-bs-target="#paymentModal">
                                        <i class="fas fa-credit-card me-2"></i> Bayar Sekarang
                                    </button>
                                @endif
                                <a href="{{ route('generatePdf', ['invoiceNumber' => $invoice->invoice_number]) }}" class="btn btn-download">
                                    <i class="fas fa-download me-2"></i> Download Invoice
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pembayaran -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">Informasi Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-4">Silakan transfer ke salah satu rekening berikut:</p>
                    
                    <!-- Rekening 1 -->
                    <div class="bank-account">
                        <button class="copy-btn" onclick="copyToClipboard('6666605053', 'Bank Syariah Indonesia')">
                            <i class="fas fa-copy"></i> Salin
                        </button>
                        <div class="bank-name">Bank Syariah Indonesia (BSI)</div>
                        <div class="account-number">6666605053</div>
                        <div class="account-name">A.N. CV ATJEH MEDIATAMA INDONESIA</div>
                    </div>
                    
                    <!-- Rekening 2 -->
                    <div class="bank-account">
                        <button class="copy-btn" onclick="copyToClipboard('62002209116621', 'Bank Aceh Syariah')">
                            <i class="fas fa-copy"></i> Salin
                        </button>
                        <div class="bank-name">Bank Aceh Syariah</div>
                        <div class="account-number">62002209116621</div>
                        <div class="account-name">A.N. Dedy Maulana</div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i> Setelah melakukan pembayaran, harap konfirmasi dengan mengirim bukti transfer Kepada Admin Kami ke WhatsApp 
                        <a href="https://wa.me/628116856605" target="_blank" rel="noopener noreferrer">+62 811-6856-605</a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets') }}/vendor/libs/sweetalert2/sweetalert2.js"></script>
    
    <script>
        function copyToClipboard(text, bankName) {
            navigator.clipboard.writeText(text).then(function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disalin!',
                    text: 'Nomor rekening ' + bankName + ' telah disalin',
                    timer: 2000,
                    showConfirmButton: false
                });
            }, function(err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Menyalin',
                    text: 'Silakan coba lagi atau salin manual',
                    timer: 2000,
                    showConfirmButton: false
                });
            });
        }
    </script>
</body>
</html>
                        