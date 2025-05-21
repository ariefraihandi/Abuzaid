<?php

namespace App\Http\Controllers\Portal;
 
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\ItemInvoice;
use App\Models\ProjectDetail;
use App\Models\FinancialTransaction;
use App\Models\Product;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\UserActivity;
use App\Models\SendInvoice;
use Jenssegers\Agent\Facades\Agent;
use Carbon\Carbon;
use DataTables;

class InvoiceController extends Controller
{
//Get
    public function getAllInvoices(Request $request)
    {
        if ($request->ajax()) {
            $type                       = $request->input('Type');
            $status                     = $request->input('Status');

            $start_date                 = $request->input('start_date');
            $end_date                   = $request->input('end_date');           
            
            // Tentukan jenis invoice yang akan difilter berdasarkan status
            $invoiceType = '';
            if ($type == 'Project') {
                $invoiceType = 'P';
            } elseif ($type == 'Sales') {
                $invoiceType = 'S';
            }
                    
            $query = Invoice::with('customer')->orderByDesc('created_at');
        
            // Jika jenis invoice telah ditentukan, tambahkan kondisi ke query
            if ($invoiceType != '') {
                $query->where('invoice_number', 'like', $invoiceType . '%');
            }
        
            if ($status != '') {
                if ($status == 'LUNAS') {
                    $query->whereIn('status', [2]);
                } elseif ($status == 'PANJAR') {        
                    $query->where(function($query) {
                        $query->where('status', 0)
                              ->where('panjar_amount', '>', 0)
                              ->where('total_amount', '>', 'panjar_amount')
                              ->whereDate('due_date', '>', now());
                    })
                    ->orWhere(function($query) {
                        $query->where('status', 1)
                              ->where('panjar_amount', '>', 0)
                              ->where('total_amount', '>', 'panjar_amount')
                              ->whereDate('due_date', '>', now());
                    });
                } elseif ($status == 'BELUM BAYAR') {
                    $query->where('status', 0)
                          ->where('total_amount', '>', 0) 
                          ->whereNotNull('due_date')
                          ->whereDate('due_date', '>', now());
                } elseif ($status == 'JATUH TEMPO') {
                        $query->where(function ($query) {
                            $query->where('status', 0)
                                  ->where('total_amount', '>', 'panjar_amount')
                                  ->whereNotNull('due_date')
                                  ->whereDate('due_date', '<', now());
                        })
                        ->orWhere(function ($query) {
                            $query->where('status', 1)
                                  ->whereNotNull('due_date')
                                  ->whereDate('due_date', '<', now());
                        });              
                } elseif ($status == 'DRAFT') {
                    $query->where('status', 0)
                          ->where(function ($query) {
                              $query->where('total_amount', 0)
                                    ->orWhereNull('total_amount')
                                    ->orWhereNull('due_date');
                          });
                }
            }
            
            if ($start_date && $end_date) {
                $query->whereBetween('created_at', [$start_date, $end_date]);   
            }
            
            // Ambil data sesuai dengan query yang telah dibuat
            $invoices = $query->get();
            $counter = 0; // Initialize counter variable
            return DataTables::of($invoices)
                ->addColumn('no', function ($invoice) use (&$counter) {
                    $counter++;
                    return $counter;
                })
                ->addColumn('invoice_number', function ($invoice) {
                    $invoice_number = $invoice->invoice_number;
                    $uuid = $invoice->customer_uuid;
                    $invoiceType = strtolower(substr($invoice_number, 0, 1));
                    $invoiceLabel = ($invoiceType == 's') ? 'Sales' : 'Project';
                    $link = '/invoice/add?invoiceNumber=' . $invoice_number . '&customerUuid=' . $uuid;
                    $row_output = '<a href="' . $link . '" class="invoice-link"><span class="fw-medium">#' . $invoice_number . '</span></a>';
                    return '<div class="text-center">' . $invoiceLabel . '<br>' . $row_output . '</div>';
                })
                ->addColumn('invoice_status', function ($invoice) {
                    $status = $invoice->status;
                    $due_date = $invoice->due_date;
                    $total_amount = $invoice->total_amount;
                    $panjar_amount = $invoice->panjar_amount;

                    // Determine the status description
                    $statusDescription = '';
                    $currentDate = Carbon::now();

                    if ($status == '0') {
                        // Status 0 handling
                        $dueDate = $due_date ? new Carbon($due_date) : null;

                        if ($total_amount == 0 && $dueDate) {
                            if ($dueDate < $currentDate) {
                                $statusDescription = 'Kadaluarsa';
                            } else {
                                $statusDescription = 'Draft';
                            }
                        } else if ($total_amount > 0 && $dueDate) {
                            if ($dueDate < $currentDate) {
                                $statusDescription = 'Jatuh Tempo';
                            } else {
                                $statusDescription = 'Belum Bayar';
                            }
                        } else {
                            $statusDescription = 'Unknown';
                        }
                    } else if ($status == '1') {
                        $dueDate = new Carbon($due_date);

                        if ($dueDate <= $currentDate) {
                            $statusDescription = 'Jatuh Tempo';
                        } else {
                            $statusDescription = 'Panjar';
                        }
                    } else if ($status == '2') {
                        $statusDescription = 'Lunas';
                    } else if ($status == '3') {
                        $statusDescription = 'Error';
                    } else {
                        $statusDescription = 'Unknown';
                    }

                    // Get the status badge (icon with background color) based on status description
                    $statusBadge = $this->getStatusBadge($statusDescription);

                    // Return the status badge
                    return $statusBadge;
                })
                ->addColumn('customer', function ($invoice) {
                    $customer = $invoice->customer;
                    $customerName = $customer ? $customer->name : 'Nama tidak tersedia';
                    $customerType = $customer ? $customer->customer_type : 'Tipe pelanggan tidak tersedia';
                    $invoiceName = $invoice->invoice_name;                 
                
                    $output = '<div class="d-flex justify-content-start align-items-center customer-name">' .
                    '<div class="avatar-wrapper">' .
                    '<div class="avatar me-2">' .
                    '<img src="' . asset('assets/img/front-pages/icons/' . $customerType . '.png') . '" alt="Avatar" class="rounded-circle">' .
                    '</div>' .
                    '</div>' .
                    '<div class="d-flex flex-column">' .
                    '<span class="fw-medium">' . $customerName . '</span>' .
                    '<small class="text-muted">' . $invoiceName . '</small>' .
                    '</div>' .
                    '</div>';
                    return $output;
                })
                ->addColumn('total', function ($invoice) {
                    $totalAmount = $invoice->total_amount;
                    $panjarAmount = $invoice->panjar_amount;
                    $formattedTotalAmount = number_format($totalAmount, 0, ',', '.');
                    
                    // Check if total_amount is greater than panjar_amount
                    if ($totalAmount > $panjarAmount) {
                        $sisa = $totalAmount - $panjarAmount;
                        $formattedSisa = number_format($sisa, 0, ',', '.');
                        $sisaHtml = '<small class="text-muted">Sisa: Rp. ' . $formattedSisa . '</small>';
                        return $formattedTotalAmount . '<br>' . $sisaHtml;
                    } else {                        
                        return 'Rp.' . $formattedTotalAmount;
                    }
                })
                // ->addColumn('total', function ($invoice) {
                //     $totalAmount = $invoice->total_amount;
                //     $panjarAmount = $invoice->panjar_amount;
                //     $formattedTotalAmount = number_format($totalAmount, 0, ',', '.');
                    
                //     // Mengambil riwayat pembayaran berdasarkan reference_number (invoice_number)
                //     $paymentHistory = FinancialTransaction::where('reference_number', $invoice->invoice_number)
                //                                           ->orderBy('transaction_date', 'asc') // Urutkan berdasarkan tanggal transaksi
                //                                           ->get();
                    
                //     // Menghitung total pembayaran
                //     $totalPaid = $paymentHistory->sum('transaction_amount');
                    
                //     // Menentukan warna berdasarkan perbandingan total pembayaran dan total amount
                //     $totalPaidFormatted = number_format($totalPaid, 0, ',', '.');
                //     $colorClass = 'text-warning'; // Default warna kuning (jika kurang)
                    
                //     if ($totalPaid > $totalAmount) {
                //         // Jika pembayaran lebih besar dari totalAmount
                //         $colorClass = 'text-danger'; // Merah
                //     } elseif ($totalPaid == $totalAmount) {
                //         // Jika pembayaran sama dengan totalAmount
                //         $colorClass = 'text-success'; // Hijau
                //     }
                    
                //     // Inisialisasi HTML untuk riwayat pembayaran
                //     $paymentHistoryHtml = '<ul class="list-unstyled">';
                    
                //     foreach ($paymentHistory as $transaction) {
                //         // Format jumlah transaksi dan tanggal transaksi
                //         $formattedTransactionAmount = number_format($transaction->transaction_amount, 0, ',', '.');
                //         $transactionDate = \Carbon\Carbon::parse($transaction->transaction_date)->format('d M Y');
                        
                //         // Tambahkan setiap transaksi ke dalam daftar
                //         $paymentHistoryHtml .= '<li><small class="text-muted">Tgl: ' . $transactionDate . ' | Rp. ' . $formattedTransactionAmount . '</small></li>';
                //     }
                    
                //     // Tutup tag <ul> setelah daftar pembayaran
                //     $paymentHistoryHtml .= '</ul>';
                    
                //     // Cek apakah total_amount lebih besar dari panjar_amount
                //     if ($totalAmount > $panjarAmount) {
                //         // Hitung sisa pembayaran
                //         $sisa = $totalAmount - $totalPaid;
                //         $formattedSisa = number_format($sisa, 0, ',', '.');
                //         // HTML untuk menampilkan sisa pembayaran
                //         $sisaHtml = '<p class="text-muted">Sisa: Rp. ' . $formattedSisa . '</p>';
                        
                //         // Return total amount dengan pewarnaan sesuai kondisi
                //         return '<stong class="' . $colorClass . '">' . 'Rp. ' . $formattedTotalAmount . '</stong><br>' . $sisaHtml . $paymentHistoryHtml;
                //     } else {
                //         // Return total amount dengan pewarnaan sesuai kondisi
                //         return '<strong class="' . $colorClass . '">' . 'Rp. ' . $formattedTotalAmount . '</strong><br>' . $paymentHistoryHtml;
                //     }
                // })
                
                
                
                ->addColumn('invoice_date', function ($invoice) {
                    $createdAt = $invoice->created_at;
                    $formattedCreatedAt = '<span class="d-none">' . \Carbon\Carbon::parse($createdAt)->format('Ymd') . '</span>' . \Carbon\Carbon::parse($createdAt)->format('d M Y');
                    return $formattedCreatedAt;
                })
                ->addColumn('status', function ($invoice) {
                    $totalAmount = $invoice->total_amount;
                    $panjarAmount = $invoice->panjar_amount;
                    $dueDate = \Carbon\Carbon::parse($invoice->due_date);
                    $currentDate = \Carbon\Carbon::now();
                    $badgeClass = 'bg-label-info';
                    $status = 'Draft';
                
                    if ($invoice->status == 0) {
                        if ($panjarAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-primary';
                            $status = 'Panjar';
                        } elseif ($totalAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-warning';
                            $status = 'Belum Bayar';
                        } elseif ($panjarAmount == 0 && $currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Jatuh Tempo';
                        } elseif ($currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Kadaluarsa';
                        }
                    } elseif ($invoice->status == 1) {
                        if ($panjarAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-primary';
                            $status = 'Panjar';
                        } elseif ($panjarAmount == 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-warning';
                            $status = 'Belum Bayar';
                        } elseif ($currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Jatuh Tempo';
                        }
                    } elseif ($invoice->status == 2 && $currentDate->isBefore($dueDate)) {
                        $badgeClass = 'bg-label-success';
                        $status = 'Lunas';
                    } elseif ($invoice->status == 2 && $currentDate->isAfter($dueDate)) {
                        $badgeClass = 'bg-label-success';
                        $status = 'Lunas';
                    }
                
                    return '<span class="badge ' . $badgeClass . '">' . $status . '</span>';
                })
                ->addColumn('action', function ($invoice) {
                    $invoiceNumber = $invoice->invoice_number;
                    $uuid = $invoice->customer_uuid;
                
                    return '<div class="d-flex align-items-center">' .
                                '<a href="/invoice/add?invoiceNumber=' . $invoiceNumber . '&customerUuid=' . $uuid . '" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Edit"><i class="bx bxs-message-square-edit mx-1"></i></a>' .
                                '<a href="/delete-invoice?invoiceNumber=' . $invoiceNumber . '" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Hapus" onclick="return confirmDelete(\'/delete-invoice?invoiceNumber=' . $invoiceNumber . '\')"><i class="bx bx-trash mx-1"></i></a>' .
                                '<div class="dropdown">' .
                                '<a href="javascript:;" class="btn dropdown-toggle hide-arrow text-body p-0" data-bs-toggle="dropdown"><i class="bx bx-dots-vertical-rounded"></i></a>' .
                                '<div class="dropdown-menu dropdown-menu-end">' .
                                '<a href="/print/' . $invoiceNumber .'" class="dropdown-item" target="_blank">Download</a>' .
                                '<a href="/send-invoice?invoiceNumber=' . $invoiceNumber . '&customerUuid=' . $uuid . '" class="dropdown-item">Kirim Invoice</a>' .                                
                                '</div>' .
                                '</div>' .
                            '</div>';
                })
                ->rawColumns(['invoice_number', 'invoice_status', 'customer', 'total', 'invoice_date', 'status', 'action'])
                ->make(true); 
        }
    }
   
    public function getAllInvoicesProject(Request $request)
    {
        if ($request->ajax()) {
            $type                       = $request->input('Type');
            $status                     = $request->input('Status');

            $start_date                 = $request->input('start_date');
            $end_date                   = $request->input('end_date');           
            
            // Tentukan jenis invoice yang akan difilter berdasarkan status
            $invoiceType = '';
            if ($type == 'Project') {
                $invoiceType = 'P';
            } elseif ($type == 'Sales') {
                $invoiceType = 'S';
            }
                    
            $query = Invoice::with('customer')->orderByDesc('created_at');
        
            // Jika jenis invoice telah ditentukan, tambahkan kondisi ke query
            if ($invoiceType != '') {
                $query->where('invoice_number', 'like', $invoiceType . '%');
            }
        
            if ($status != '') {
                if ($status == 'LUNAS') {
                    $query->whereIn('status', [2]); // Status 2 untuk 'LUNAS'
                } elseif ($status == 'PANJAR') {        
                    $query->where(function($query) {
                        $query->where('status', 0)
                              ->where('panjar_amount', '>', 0)
                              ->where('total_amount', '>', 'panjar_amount')
                              ->whereDate('due_date', '>', now());
                    })
                    ->orWhere(function($query) {
                        $query->where('status', 1)
                              ->where('panjar_amount', '>', 0)
                              ->where('total_amount', '>', 'panjar_amount')
                              ->whereDate('due_date', '>', now());
                    });
                } elseif ($status == 'BELUM BAYAR') {
                    $query->where('status', 0)
                          ->where('total_amount', '>', 0) 
                          ->whereNotNull('due_date')
                          ->whereDate('due_date', '>', now());
                } elseif ($status == 'JATUH TEMPO') {
                        $query->where(function ($query) {
                            $query->where('status', 0)
                                  ->where('total_amount', '>', 'panjar_amount')
                                  ->whereNotNull('due_date')
                                  ->whereDate('due_date', '<', now());
                        })
                        ->orWhere(function ($query) {
                            $query->where('status', 1)
                                  ->whereNotNull('due_date')
                                  ->whereDate('due_date', '<', now());
                        });              
                } elseif ($status == 'DRAFT') {
                    $query->where('status', 0)
                          ->where(function ($query) {
                              $query->where('total_amount', 0)
                                    ->orWhereNull('total_amount')
                                    ->orWhereNull('due_date');
                          });
                }
            }
            
            if ($start_date && $end_date) {
                $query->whereBetween('created_at', [$start_date, $end_date]);   
            }
            
            // Ambil data sesuai dengan query yang telah dibuat
            $invoices = $query->get();
            $counter = 0; // Initialize counter variable
            return DataTables::of($invoices)
                ->addColumn('no', function ($invoice) use (&$counter) {
                    $counter++; // Increment the counter for each row
                    return $counter; // Return the current value of the counter
                })
                ->addColumn('invoice_number', function ($invoice) {
                    $invoice_number = $invoice->invoice_number;
                    $uuid = $invoice->customer_uuid;
                    $invoiceType = strtolower(substr($invoice_number, 0, 1));
                    $invoiceLabel = ($invoiceType == 's') ? 'Sales' : 'Project';
                    $link = '/project?invoiceNumber=' . $invoice_number . '&customerUuid=' . $uuid;
                    $row_output = '<a href="' . $link . '" class="invoice-link"><span class="fw-medium">#' . $invoice_number . '</span></a>';
                    return '<div class="text-center">' . $invoiceLabel . '<br>' . $row_output . '</div>';
                })
                ->addColumn('invoice_status', function ($invoice) {
                    $status = $invoice->status;
                    $due_date = $invoice->due_date;
                    $total_amount = $invoice->total_amount;
                    $panjar_amount = $invoice->panjar_amount;

                    // Determine the status description
                    $statusDescription = '';
                    $currentDate = Carbon::now();

                    if ($status == '0') {
                        // Status 0 handling
                        $dueDate = $due_date ? new Carbon($due_date) : null;

                        if ($total_amount == 0 && $dueDate) {
                            if ($dueDate < $currentDate) {
                                $statusDescription = 'Kadaluarsa';
                            } else {
                                $statusDescription = 'Draft';
                            }
                        } else if ($total_amount > 0 && $dueDate) {
                            if ($dueDate < $currentDate) {
                                $statusDescription = 'Jatuh Tempo';
                            } else {
                                $statusDescription = 'Belum Bayar';
                            }
                        } else {
                            $statusDescription = 'Unknown';
                        }
                    } else if ($status == '1') {
                        $dueDate = new Carbon($due_date);

                        if ($dueDate <= $currentDate) {
                            $statusDescription = 'Jatuh Tempo';
                        } else {
                            $statusDescription = 'Panjar';
                        }
                    } else if ($status == '2') {
                        $statusDescription = 'Lunas';
                    } else if ($status == '3') {
                        $statusDescription = 'Error';
                    } else {
                        $statusDescription = 'Unknown';
                    }

                    // Get the status badge (icon with background color) based on status description
                    $statusBadge = $this->getStatusBadge($statusDescription);

                    // Return the status badge
                    return $statusBadge;
                })
                ->addColumn('customer', function ($invoice) {
                    $customer = $invoice->customer;
                    $customerName = $customer ? $customer->name : 'Nama tidak tersedia';
                    $customerType = $customer ? $customer->customer_type : 'Tipe pelanggan tidak tersedia';
                    $invoiceName = $invoice->invoice_name;                 
                
                    $output = '<div class="d-flex justify-content-start align-items-center customer-name">' .
                    '<div class="avatar-wrapper">' .
                    '<div class="avatar me-2">' .
                    '<img src="' . asset('assets/img/front-pages/icons/' . $customerType . '.png') . '" alt="Avatar" class="rounded-circle">' .
                    '</div>' .
                    '</div>' .
                    '<div class="d-flex flex-column">' .
                    '<span class="fw-medium">' . $customerName . '</span>' .
                    '<small class="text-muted">' . $invoiceName . '</small>' .
                    '</div>' .
                    '</div>';
                    return $output;
                })
                ->addColumn('total', function ($invoice) {
                    $totalAmount = $invoice->total_amount;
                    $panjarAmount = $invoice->panjar_amount;
                    $formattedTotalAmount = number_format($totalAmount, 0, ',', '.');
                    
                    // Check if total_amount is greater than panjar_amount
                    if ($totalAmount > $panjarAmount) {
                        $sisa = $totalAmount - $panjarAmount;
                        $formattedSisa = number_format($sisa, 0, ',', '.');
                        $sisaHtml = '<small class="text-muted">Sisa: Rp. ' . $formattedSisa . '</small>';
                        return $formattedTotalAmount . '<br>' . $sisaHtml;
                    } else {
                        // If total_amount is less than or equal to panjar_amount, don't display "Sisa"
                        return 'Rp.' . $formattedTotalAmount;
                    }
                })
                ->addColumn('laba', function ($invoice) {
                    $panjarAmount = $invoice->panjar_amount;
                    $projectDetailsPanjarSum = ProjectDetail::where('invoice_number', $invoice->invoice_number)->sum('jumlah');
                    $pengeluaran = $projectDetailsPanjarSum;
                    $laba = $panjarAmount - $projectDetailsPanjarSum;
                
                    $formattedPengeluaran = number_format($pengeluaran, 0, ',', '.');
                    $formattedLaba = number_format($laba, 0, ',', '.');
                
                    $pengeluaranHtml = '<small class="text-muted">Pengeluaran: Rp. ' . $formattedPengeluaran . '</small>';
                    return 'Rp. ' . $formattedLaba . '<br>' . $pengeluaranHtml;
                })                
                ->addColumn('invoice_date', function ($invoice) {
                    $createdAt = $invoice->created_at;
                    $formattedCreatedAt = '<span class="d-none">' . \Carbon\Carbon::parse($createdAt)->format('Ymd') . '</span>' . \Carbon\Carbon::parse($createdAt)->format('d M Y');
                    return $formattedCreatedAt;
                })
                ->addColumn('status', function ($invoice) {
                    $totalAmount = $invoice->total_amount;
                    $panjarAmount = $invoice->panjar_amount;
                    $dueDate = \Carbon\Carbon::parse($invoice->due_date);
                    $currentDate = \Carbon\Carbon::now();
                    $badgeClass = 'bg-label-info';
                    $status = 'Draft';
                
                    if ($invoice->status == 0) {
                        if ($panjarAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-primary';
                            $status = 'Panjar';
                        } elseif ($totalAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-warning';
                            $status = 'Belum Bayar';
                        } elseif ($panjarAmount == 0 && $currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Jatuh Tempo';
                        } elseif ($currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Kadaluarsa';
                        }
                    } elseif ($invoice->status == 1) {
                        if ($panjarAmount > 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-primary';
                            $status = 'Panjar';
                        } elseif ($panjarAmount == 0 && $currentDate->isBefore($dueDate)) {
                            $badgeClass = 'bg-label-warning';
                            $status = 'Belum Bayar';
                        } elseif ($currentDate->isAfter($dueDate)) {
                            $badgeClass = 'bg-label-danger';
                            $status = 'Jatuh Tempo';
                        }
                    } elseif ($invoice->status == 2 && $currentDate->isBefore($dueDate)) {
                        $badgeClass = 'bg-label-success';
                        $status = 'Lunas';
                    } elseif ($invoice->status == 2 && $currentDate->isAfter($dueDate)) {
                        $badgeClass = 'bg-label-success';
                        $status = 'Lunas';
                    }
                
                    return '<span class="badge ' . $badgeClass . '">' . $status . '</span>';
                })
                ->addColumn('action', function ($invoice) {
                    $invoiceNumber = $invoice->invoice_number;
                    $uuid = $invoice->customer_uuid;
                
                    return '<div class="d-flex align-items-center">' .
                                '<a href="/invoice/add?invoiceNumber=' . $invoiceNumber . '&customerUuid=' . $uuid . '" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Edit"><i class="bx bxs-message-square-edit mx-1"></i></a>' .
                                '<a href="/delete-invoice?invoiceNumber=' . $invoiceNumber . '" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Hapus" onclick="return confirmDelete(\'/delete-invoice?invoiceNumber=' . $invoiceNumber . '\')"><i class="bx bx-trash mx-1"></i></a>' .
                                '<div class="dropdown">' .
                                '<a href="javascript:;" class="btn dropdown-toggle hide-arrow text-body p-0" data-bs-toggle="dropdown"><i class="bx bx-dots-vertical-rounded"></i></a>' .
                                '<div class="dropdown-menu dropdown-menu-end">' .
                                '<a href="/print/' . $invoiceNumber .'" class="dropdown-item" target="_blank">Download</a>' .
                                '<a href="/send-invoice?invoiceNumber=' . $invoiceNumber . '&customerUuid=' . $uuid . '" class="dropdown-item">Kirim Invoice</a>' .                                
                                '</div>' .
                                '</div>' .
                            '</div>';
                })
                ->rawColumns(['invoice_number', 'invoice_status', 'customer', 'total', 'laba', 'invoice_date', 'status', 'action'])
                ->make(true); 
        }
    }

    public function getInvoiceItems($invNumber) // For Add Item Blade
    {
        try {
            $invoice = ItemInvoice::where('invoice_id', $invNumber)->first();

            if (!$invoice) {
                return response()->json(['error' => 'Invoice not found.'], 404);
            }
            if (request()->ajax()) {
                $items = $invoice->items;
                $counter = 0;
                return DataTables::of($items)
                    ->addColumn('no', function ($item) use (&$counter) {
                        $counter++;
                        return $counter;
                    })
                    ->addColumn('deskripsi', function ($item) {
                        return $item->deskripsi; 
                    })
                    ->addColumn('action', function ($item) {
                        return '<a href="/invoice/edit?invoiceNumber=' . $item->invoice_id . '&itemId=' . $item->id . '" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Edit"><i class="bx bxs-message-square-edit mx-1"></i></a>'.
                        '<a href="javascript:;" class="btn-open-delete-confirmation text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Hapus Item" data-uuid="' . $item->id . '" onclick="return confirmDelete(\'/delete-item?itemId=' . $item->id . '\', \'Item: ' . $item->barang . '\')"><i class="bx bx-trash bx-fw"></i></a>';
                    })
                    
                    ->addColumn('ukuran', function ($item) {
                        if ($item->ukurana == 0 || $item->ukuranb == 0) {
                            return '-'; // Jika salah satu ukuran nol, kembalikan tanda strip
                        } else {
                            return $item->ukurana/100 . ' x ' . $item->ukuranb/100 . ' m²'; // Format ukuran sesuai kebutuhan
                        }
                    })
                    ->addColumn('volume', function ($item) {
                        if ($item->ukurana == 0 || $item->ukuranb == 0) {
                            return '-'; // Jika salah satu ukuran nol, kembalikan tanda strip
                        } else {
                            $volume = ($item->ukurana/100) * ($item->ukuranb/100); // Hitung volume dari ukuran
                            return $volume . ' m²'; // Format volume dengan satuan meter persegi
                        }
                    })
                    ->addColumn('qty', function ($item) {
                        return $item->qty; // Contoh kolom qty
                    })
                    ->addColumn('harga_satuan', function ($item) {
                        return 'Rp. ' . number_format($item->harga_satuan, 0, ',', '.');
                    })                    
                    ->addColumn('disc', function ($item) {
                        return 'Rp. ' . number_format($item->disc, 0, ',', '.');
                    })                                        
                    ->addColumn('sub_total', function ($item) {                 
                        $subtotal = (($item->harga_satuan * $item->qty * $item->ukuran) - $item->discount) * $item->tax + ($item->harga_satuan * $item->qty * $item->ukuran) - $item->discount;
                        return 'Rp. ' . number_format($subtotal, 0, ',', '.');
                    })                                                                  
                    ->rawColumns(['action']) // Tetapkan kolom aksi sebagai HTML mentah
                    ->make(true);
            }
        
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }    
//!Get

//View

    public function invoiceStatus($invoiceNumber)
    {
        // Ambil data invoice berdasarkan invoiceNumber
        $invoice = Invoice::where('invoice_number', $invoiceNumber)->first();

        if (!$invoice) {
            // Jika invoice tidak ditemukan, kirimkan response 404
            abort(404, 'Invoice not found');
        }

        // Cek apakah status invoice adalah 2 (Lunas)
        if ($invoice->status == 2) {
            // Cari transaksi keuangan dengan reference_number yang sama dengan invoice_number
            $financialTransaction = FinancialTransaction::where('reference_number', $invoiceNumber)
                ->where('status', 3) // Pastikan status adalah pelunasan
                ->first();

            if ($financialTransaction) {
                // Pastikan bahwa transaction_date adalah objek Carbon, jika belum, konversi ke Carbon
                $paymentDate = \Carbon\Carbon::parse($financialTransaction->transaction_date)->format('d M Y H:i');
            } else {
                // Jika tidak ada transaksi pelunasan ditemukan
                $paymentDate = 'Belum ada transaksi pelunasan';
            }
            
        } else {
            $paymentDate = null;  // Jika invoice belum lunas, tidak perlu mencari transaksi
        }

        // Menampilkan data invoice dan tanggal pembayaran (jika ada)
        return view('Konten/Invoice/status', [
            'invoice' => $invoice,
            'paymentDate' => $paymentDate,
        ]);
    }


    public function showInvoiceIndex(Request $request)
    {     
        //System
            //Check Access
                $requestedUrl   = $request->path();      
                $urlParts       = explode('/', $requestedUrl);
                $urlPart        = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub        = MenuSub::where('url', $urlPart)->first();
                
                if ($menuSub) {
                
                    $menuSubId = $menuSub->id;
                    $userRole = session('user_role');
                    $accessSub = AccessSub::where('role_id', $userRole)
                                        ->where('submenu_id', $menuSubId)
                                        ->first();
                    if (!$accessSub) {
                        return redirect()->route('user.profile')->with([
                            'response' => [
                                'success' => false,
                                'title' => 'Eror',
                                'message' => 'Anda Tidak Memiliki Akses!',
                            ],
                        ]);
                    }                  
                } else {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'URL tidak ditemukan!',
                        ],
                    ]);
                }
            //!Check Access
            // Check Subs Child Access
                $requestedUrl = $request->path();       
                $routes = Route::getRoutes();
                $matchedRouteName = null;
                        
                foreach ($routes as $route) {
                    if ($route->uri() == $requestedUrl) {
                        // Jika cocok, simpan nama rute dan keluar dari loop
                        $matchedRouteName = $route->getName();
                        break;
                    }
                }

                if ($matchedRouteName) {
                $url            = $matchedRouteName;
                $menuChildSub   = MenuSubsChild::where('url', $url)->first();         
                $userRole       = session('user_role');
                $accChildSub    = AccessSubChild::where('role_id', $userRole)
                                ->where('childsubmenu_id', $menuChildSub->id)
                                ->first();

                if (!$accChildSub) {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }       
                } else {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
                }
            //! Check Subs Child Access

            $user = Auth::user();
            if (!$user) {
            
                return redirect('/login');
            }

            $accessMenus = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
        
            // Mengambil data berdasarkan hak akses
            $menus = Menu::whereIn('id', $accessMenus)->get();
            $subMenus = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData = UserRole::where('id', $user->role)->first();
        //!System

        $invoices               = Invoice::with('customer')->whereDate('created_at', '>=', Carbon::now()->startOfYear())->whereDate('created_at', '<=', Carbon::today())->get();
        $invoicesToday          = Invoice::with('customer')->whereDate('created_at', Carbon::today())->get();
        $invoicesYesterday      = Invoice::with('customer')->whereDate('created_at', Carbon::yesterday())->get();
        $totalAmount            = Invoice::with('customer')->whereBetween('created_at', [Carbon::now()->startOfYear(), Carbon::today()])->sum('total_amount');
        $totalAmountYest        = Invoice::with('customer')->whereDate('created_at', '<=', Carbon::yesterday())->sum('total_amount');
        $invoicesDueToday       = Invoice::with('customer')->whereDate('due_date', '<=', Carbon::today())->where('status', '!=', 2)->where(function ($query) {$query->where('total_amount', '>', 0)->orWhere('panjar_amount', '>', 0);})->get();
        $invoicesDueYesterday   = Invoice::with('customer')->whereDate('due_date', '<=', Carbon::yesterday())->where('status', '!=', 2)->where(function ($query) {$query->where('total_amount', '>', 0)->orWhere('panjar_amount', '>', 0);})->get();
        $totalUnAmount          = Invoice::with('customer')->whereDate('created_at', '<=', Carbon::today())->whereRaw('(total_amount > panjar_amount)')->selectRaw('SUM(total_amount - panjar_amount) as total_unamount')->first()->total_unamount;
        $customers              = Customer::orderBy('name', 'asc')->get();
        $totalUnAmountYest      = Invoice::with('customer')->whereDate('created_at', '<=', Carbon::yesterday())->where('status', '!=', 2)->selectRaw('SUM(total_amount - panjar_amount) as total_unamount')->first()->total_unamount;


        $totalInvoices          = $invoices->count();
        $totalInvToday          = $invoicesToday->count();
        $totalInvYesterday      = $invoicesYesterday->count();
        $totalInvDueToday       = $invoicesDueToday->count();
        $totalInvDueYesterday   = $invoicesDueYesterday->count();
        $totalDueToday          = $invoicesDueToday->sum(function ($invoice) {return $invoice->total_amount - $invoice->panjar_amount;});
        $totalDueYesterday      = $invoicesDueYesterday->sum(function ($invoice) {return $invoice->total_amount - $invoice->panjar_amount;});                

        $percentageIncrease     = 0;

        if ($totalInvYesterday > 0) {
            $percentageIncrease = (($totalInvToday - $totalInvYesterday) / $totalInvYesterday) * 100;
        }

        $percentageDue          = 0;
        if ($totalInvDueYesterday > 0) {
            $percentageDue       = (($totalDueToday - $totalDueYesterday) / $totalDueYesterday) * 100;
        }
        
        $totalPercentage        = 0;
        if ($totalInvDueYesterday > 0) {
            $totalPercentage       = (($totalAmount - $totalAmountYest) / $totalAmountYest) * 100;
        }
        
        $unTotalPercentage        = 0;
        if ($totalUnAmountYest > 0) {
            $unTotalPercentage       = (($totalUnAmount - $totalUnAmountYest) / $totalUnAmountYest) * 100;
        }
        
       

        $additionalData = [
            'title'                     => 'Invoice',
            'subtitle'                  => 'List',
            'user'                      => $user,
            'role'                      => $roleData,
            'menus'                     => $menus,
            'subMenus'                  => $subMenus,
            'childSubMenus'             => $childSubMenus,
            'customers'                 => $customers,
            'invoices'                  => $invoices,
            'totalInvoices'             => $totalInvoices,
            'totalInvoicesToday'        => $totalInvToday,
            'totalInvoicesYesterday'    => $totalInvYesterday,
            'percentageIncrease'        => $percentageIncrease,
            'totalInvDueToday'          => $totalInvDueToday,
            'DueToday'                  => $totalDueToday,
            'percentageDue'             => $percentageDue,
            'totalAmount'               => $totalAmount,
            'totalPercentage'           => $totalPercentage,
            'totalUnAmount'             => $totalUnAmount,
            'unTotalPercentage'         => $unTotalPercentage,
        ];
    
        return view('Konten/Invoice/invoicelist', $additionalData);        
    }

    public function showProject(Request $request)
    {
        //System
            //Check Access
            $requestedUrl = $request->path();      
            $urlParts = explode('/', $requestedUrl);
            $urlPart = $urlParts[0]; // Ambil bagian pertama dari URL    
            $menuSub = MenuSub::where('url', $urlPart)->first();
            
            if ($menuSub) {
                $menuSubId = $menuSub->id;
                $userRole = session('user_role');
                $accessSub = AccessSub::where('role_id', $userRole)
                                        ->where('submenu_id', $menuSubId)
                                        ->first();
                if (!$accessSub) {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }                  
            } else {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'URL tidak ditemukan!',
                    ],
                ]);
            }
            //!Check Access
            // Check Subs Child Access
            $requestedUrl = $request->path();       
            $routes = Route::getRoutes();
            $matchedRouteName = null;
                    
            foreach ($routes as $route) {
                if ($route->uri() == $requestedUrl) {
                    // Jika cocok, simpan nama rute dan keluar dari loop
                    $matchedRouteName = $route->getName();
                    break;
                }
            }
        
            if ($matchedRouteName) {
                $url = $matchedRouteName;
                $menuChildSub = MenuSubsChild::where('url', $url)->first();         
                $userRole = session('user_role');
                $accChildSub = AccessSubChild::where('role_id', $userRole)
                                ->where('childsubmenu_id', $menuChildSub->id)
                                ->first();
        
                if (!$accChildSub) {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }       
            } else {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
            }
            //! Check Subs Child Access
        
            $user = Auth::user();
            if (!$user) {
                return redirect('/login');
            }
        
            $accessMenus = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
        
            // Mengambil data berdasarkan hak akses
            $menus = Menu::whereIn('id', $accessMenus)->get();
            $subMenus = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData = UserRole::where('id', $user->role)->first();
        //!System
    
        // Cek apakah ada query parameters invoiceNumber dan customerUuid
        $invoiceNumber = $request->query('invoiceNumber');
        $customerUuid = $request->query('customerUuid');
    
        if ($invoiceNumber && $customerUuid) {
            $invoice            = Invoice::where('invoice_number', $invoiceNumber)->first();
            $ProjectDetail      = ProjectDetail::where('invoice_number', $invoiceNumber)->first();
            $projectDetails     = ProjectDetail::where('invoice_number', $invoiceNumber)->get();
            $totalAmount        = intval($invoice->total_amount); 
            $panjar_amount      = intval($invoice->panjar_amount); 
            $belanjaBahan       = ProjectDetail::where('invoice_number', $invoiceNumber)
                                ->where('type', 1)
                                ->sum('jumlah');
            $upahProject        = ProjectDetail::where('invoice_number', $invoiceNumber)
                                ->where('type', 2)
                                ->sum('jumlah');

            $belanjaBahan       = intval($belanjaBahan);
            $upahProject        = intval($upahProject);
            // dd($totalAmount);
            $additionalData = [
                'title' => 'Project Detail',
                'subtitle' => 'Invoice Detail',
                'user' => $user,
                'role' => $roleData,
                'menus' => $menus,
                'subMenus' => $subMenus,
                'childSubMenus' => $childSubMenus,
                'invoiceNumber' => $invoiceNumber,
                'customerUuid' => $customerUuid,
                'invoice' => $invoice,
                'ProjectDetail' => $ProjectDetail,
                'projectDetails' => $projectDetails,
                'totalAmount' => $totalAmount,
                'panjar_amount' => $panjar_amount,
                'belanjaBahan' => $belanjaBahan,
                'upahProject' => $upahProject,
            ];
            return view('Konten/Invoice/projectDetail', $additionalData);
        } else {
            // Jika tidak ada query parameters, kirim ke view default
            $additionalData = [
                'title' => 'Project',
                'subtitle' => 'List',
                'user' => $user,
                'role' => $roleData,
                'menus' => $menus,
                'subMenus' => $subMenus,
                'childSubMenus' => $childSubMenus,
            ];
            return view('Konten/Invoice/project', $additionalData);        
        }
    }
    
    public function addItem(Request $request)
    {
        //System
        //Check Access
        $requestedUrl = $request->path();
        $urlParts = explode('/', $requestedUrl);
        $urlPart = $urlParts[0]; // Ambil bagian pertama dari URL    
        $menuSub = MenuSub::where('url', $urlPart)->first();
                    
        if ($menuSub) {
            $menuSubId = $menuSub->id;
            $userRole = session('user_role');
            $accessSub = AccessSub::where('role_id', $userRole)
                                  ->where('submenu_id', $menuSubId)
                                  ->first();
            if (!$accessSub) {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
            }                  
        } else {
            return redirect()->route('user.profile')->with([
                'response' => [
                    'success' => false,
                    'title' => 'Eror',
                    'message' => 'URL tidak ditemukan!',
                ],
            ]);
        }
    
        // Check Subs Child Access
        $requestedUrl = $request->path();
        $routes = Route::getRoutes();
        $matchedRouteName = null;
                            
        foreach ($routes as $route) {
            if ($route->uri() == $requestedUrl) {
                $matchedRouteName = $route->getName();
                break;
            }
        }
    
        if ($matchedRouteName) {
            $url = $matchedRouteName;
            $menuChildSub = MenuSubsChild::where('url', $url)->first();
            $userRole = session('user_role');
            $accChildSub = AccessSubChild::where('role_id', $userRole)
                                         ->where('childsubmenu_id', $menuChildSub->id)
                                         ->first();
    
            if (!$accChildSub) {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
            }
        } else {
            return redirect()->route('user.profile')->with([
                'response' => [
                    'success' => false,
                    'title' => 'Eror',
                    'message' => 'Anda Tidak Memiliki Akses!',
                ],
            ]);
        }
    
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }
    
        $accessMenus = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
        $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
        $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
            
        // Mengambil data berdasarkan hak akses
        $menus = Menu::whereIn('id', $accessMenus)->get();
        $subMenus = MenuSub::whereIn('id', $accessSubmenus)->get();
        $childSubMenus = MenuSubsChild::whereIn('id', $accessChildren)->get();
        $roleData = UserRole::where('id', $user->role)->first();
        //System
    
        $invoiceNumber = $request->query('invoiceNumber');
        $customerUuid = $request->query('customerUuid');
        
        $customer = Customer::where('uuid', $customerUuid)->first();
        $invoice = Invoice::where('invoice_number', $invoiceNumber)->first();
        $checkItemInvoice = ItemInvoice::where('invoice_id', $invoiceNumber)->first();
        $itemInvoice = ItemInvoice::where('invoice_id', $invoiceNumber)->get();
        $invoiceData = Invoice::where('invoice_number', $invoiceNumber)->get();
        $transaction = FinancialTransaction::where('reference_number', $invoiceNumber)->get();
        $transdetil = FinancialTransaction::all();
        $products = Product::all();
        $projectDetails = ProjectDetail::where('invoice_number', $invoiceNumber)->get();
    
        if (!$customer || !$invoice) {
            return redirect()->route('invoice.list')->with('response', [
                'success' => false,
                'message' => (!$customer ? 'Pelanggan' : 'Invoice') . ' tidak ditemukan.',
            ]);
        }
    
        $total_amount = $invoice->total_amount - $invoice->panjar_amount;
        $panjar_amount = $invoice->panjar_amount;
        $dueDate = $invoice->due_date;
        $created_at = $invoice->created_at;
    
        $formatDueDate = Carbon::createFromFormat('Y-m-d H:i:s', $dueDate)->format('Y-m-d');
        $formatCreated_at = Carbon::createFromFormat('Y-m-d H:i:s', $created_at)->format('Y-m-d');
        $format_amount = "Rp. " . number_format($total_amount, 0);
        $format_panjar = "Rp. " . number_format($panjar_amount, 0);
        $subtotal = $itemInvoice->sum(function ($item) { return $item->harga_satuan * $item->qty * $item->ukuran; });
        $discount = $itemInvoice->sum(function ($item) { return $item->discount; });
        $format_subtotal = "Rp. " . number_format($subtotal, 0);
        $format_discount = "Rp. " . number_format($discount, 0);
        $firstItem = ItemInvoice::where('invoice_id', $invoiceNumber)->first();
    
        $laba = $panjar_amount - $projectDetails->sum('jumlah');
        $format_laba = "Rp. " . number_format($laba, 0);
    
        if ($firstItem) {
            $tax = $firstItem->tax . "%";
        } else {
            $tax = "0%";
        }
    
        $additionalData = [
            'title'             => 'Add Item Invoice #' . $invoice->invoice_number,
            'subtitle'          => 'Invoice',
            'user'              => $user,
            'role'              => $roleData,
            'menus'             => $menus,
            'subMenus'          => $subMenus,
            'childSubMenus'     => $childSubMenus,
            'invoiceNumber'     => $invoiceNumber,
            'customerUuid'      => $customerUuid,
            'created_at'        => $formatCreated_at,
            'dueDate'           => $formatDueDate,
            'customerData'      => $customer,
            'invoiceData'       => $invoice,
            'invoices'          => $invoiceData,
            'checkItemInvoice'  => $checkItemInvoice,
            'itemInvoice'       => $itemInvoice,
            'transactions'      => $transaction,
            'transdetil'        => $transdetil,
            'total_amount'      => $format_amount,
            'note'              => $invoice->additional_notes,
            'projectDetails'    => $projectDetails,
            'subtotal'          => $format_subtotal,
            'discount'          => $format_discount,
            'panjar'            => $format_panjar,
            'tax'               => $tax,
            'message'           => 0, // Ubah sesuai dengan kondisi atau logika Anda
            'messageText'       => 'Pesan Anda di sini', // Ubah sesuai dengan pesan yang ingin ditampilkan
            'laba'              => $format_laba,
        ];
    
        return view('Konten/Invoice/addItem', $additionalData);
    }
    
    public function projectDetailsStore (Request $request)
    {
        try {
            // Validate the incoming request
            $request->validate([
                'keperluan' => 'required|string',
                'tanggal' => 'required|date',
                'jumlah' => 'required|string',
                'invoiceNumber' => 'required|string',
            ]);

            // Clean and format the 'jumlah' input
            $jumlah = $this->cleanNumericInput($request->input('jumlah'));

            // Create a new project detail entry
            $projectDetail = new ProjectDetail();
            $projectDetail->invoice_number = $request->input('invoiceNumber');
            $projectDetail->keperluan = $request->input('keperluan');
            $projectDetail->tanggal = $request->input('tanggal');
            $projectDetail->type = $request->input('type');
            $projectDetail->jumlah = $jumlah;
            $projectDetail->save();

            // Prepare success response
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Rincian project berhasil ditambahkan'
            ];
            
            // Redirect to the specified URL with a success message
            $url = url("/" . $request->input('url') . "?invoiceNumber=" . $request->input('invoiceNumber') . "&customerUuid=" . $request->input('customerUuid'));
            return redirect($url)->with('response', $response);
        } catch (\Exception $e) {
            // Prepare error response
            $response = [
                'success' => false,
                'title' => 'Gagal',
                'message' => 'Gagal menambahkan rincian project: ' . $e->getMessage()
            ];

            // Redirect to the specified URL with an error message
            $url = url("/" . $request->input('url') . "?invoiceNumber=" . $request->input('invoiceNumber') . "&customerUuid=" . $request->input('customerUuid'));
            return redirect($url)->with('response', $response);
        }
    }

    public function updateDetailsProject(Request $request)
    {
        $detail = ProjectDetail::find($request->id);
        $jumlah = $this->cleanNumericInput($request->input('jumlah'));
        if ($detail) {
            $detail->keperluan = $request->keperluan;
            $detail->tanggal = $request->tanggal;
            $detail->jumlah = $jumlah;
            $detail->type = $request->type;
            $detail->save();
    
            return redirect()->back()->with([
                'response' => [
                    'success' => true,
                    'title' => 'Sukses',
                    'message' => 'Detail project berhasil diperbarui.'
                ]
            ]);
        } else {
            return redirect()->back()->with([
                'response' => [
                    'success' => false,
                    'title' => 'Error',
                    'message' => 'Detail project tidak ditemukan.'
                ]
            ]);
        }
    }

    public function destroyDetilsProject(Request $request)
    {
        $id = $request->query('id');        
        $detail = ProjectDetail::find($id);
    
        if ($detail) {
            $detail->delete();
            return redirect()->back()->with([
                'response' => [
                    'success' => true,
                    'title' => 'Sukses',
                    'message' => 'Detail project berhasil dihapus.'
                ]
            ]);
        } else {
            return redirect()->back()->with([
                'response' => [
                    'success' => false,
                    'title' => 'Error',
                    'message' => 'Detail project tidak ditemukan.'
                ]
            ]);
        }
    }
    

    public function editItem(Request $request)
    {
        //System
            //Check Access
                $requestedUrl   = $request->path();      
                $urlParts       = explode('/', $requestedUrl);
                $urlPart        = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub        = MenuSub::where('url', $urlPart)->first();
                
                if ($menuSub) {
                
                    $menuSubId = $menuSub->id;
                    $userRole = session('user_role');
                    $accessSub = AccessSub::where('role_id', $userRole)
                                        ->where('submenu_id', $menuSubId)
                                        ->first();
                    if (!$accessSub) {
                        return redirect()->route('user.profile')->with([
                            'response' => [
                                'success' => false,
                                'title' => 'Eror',
                                'message' => 'Anda Tidak Memiliki Akses!',
                            ],
                        ]);
                    }                  
                } else {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'URL tidak ditemukan!',
                        ],
                    ]);
                }
            //!Check Access
            // Check Subs Child Access
                $requestedUrl = $request->path();       
                $routes = Route::getRoutes();
                $matchedRouteName = null;
                        
                foreach ($routes as $route) {
                    if ($route->uri() == $requestedUrl) {
                        // Jika cocok, simpan nama rute dan keluar dari loop
                        $matchedRouteName = $route->getName();
                        break;
                    }
                }

                if ($matchedRouteName) {
                $url            = $matchedRouteName;
                $menuChildSub   = MenuSubsChild::where('url', $url)->first();         
                $userRole       = session('user_role');
                $accChildSub    = AccessSubChild::where('role_id', $userRole)
                                ->where('childsubmenu_id', $menuChildSub->id)
                                ->first();

                if (!$accChildSub) {
                    return redirect()->route('user.profile')->with([
                        'response' => [
                            'success' => false,
                            'title' => 'Eror',
                            'message' => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }       
                } else {
                return redirect()->route('user.profile')->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Eror',
                        'message' => 'Anda Tidak Memiliki Akses!',
                    ],
                ]);
                }
            //! Check Subs Child Access

            $user = Auth::user();
            if (!$user) {
            
                return redirect('/login');
            }

            $accessMenus = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
        
            // Mengambil data berdasarkan hak akses
            $menus = Menu::whereIn('id', $accessMenus)->get();
            $subMenus = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData = UserRole::where('id', $user->role)->first();
        //!System
        
        $invoiceNumber              = $request->query('invoiceNumber');
        $itemId                     = $request->query('itemId');
        
        $itemInvoice                = ItemInvoice::where('id', $itemId)->first(); 
        if (!$itemInvoice) {
            return redirect()->route('invoice.list')->with('response', [
                'success' => false,
                'message' => (!$itemInvoice ? 'Item' : 'Invoice') . ' tidak ditemukan.',
            ]);
        }

        $invoice                    = Invoice::where('invoice_number', $invoiceNumber)->first();       
        $customerUuid               = $invoice->customer_uuid;
        // dd($itemInvoice);
        $invoiceData                = Invoice::where('invoice_number', $invoiceNumber)->get();
        $transaction                = FinancialTransaction::where('reference_number', $invoiceNumber)->get();
        $transdetil                 = FinancialTransaction::all();
        $products                   = Product::all();

      


        $additionalData = [
            'title'             => 'Edit Item #' . $itemId,
            'subtitle'          => 'Invoice',
            'user'              => $user,
            'role'              => $roleData,
            'menus'             => $menus,
            'subMenus'          => $subMenus,
            'childSubMenus'     => $childSubMenus,
            'invoiceNumber'     => $invoiceNumber,
            'itemId'            => $itemId,
            'customerUuid'      => $customerUuid,
            // 'created_at'        => $formatCreated_at,
            // 'dueDate'           => $formatDueDate,
            // 'customerData'      => $customer,

            
            'invoiceData'   => $invoice,
            // 'invoices'      => $invoiceData,
            'itemInvoice'   => $itemInvoice,
            'transactions'  => $transaction,
            // 'transdetil'    => $transdetil,
            // 'total_amount'  => $format_amount,
            // 'note'          => $invoice->additional_notes,
            // 'products'      => $products,
            // 'subtotal'      => $format_subtotal,
            // 'discount'      => $format_discount,
            // 'panjar'        => $format_panjar,
            // 'tax'           => $tax,
            // 'message'       => 0, // Ubah sesuai dengan kondisi atau logika Anda
            // 'messageText' => 'Pesan Anda di sini', // Ubah sesuai dengan pesan yang ingin ditampilkan
        ];

        return view('Konten/Invoice/editItem', $additionalData);        
    }
//!View

    public function store(Request $request)
    {
        try {
            // Validate the request
            $request->validate([
                'customer_uuid' => 'required',
                'invoiceName' => 'required',
                'type' => 'required',
                // Add other validation rules as needed
            ]);

            // Check if the customer exists based on the provided UUID
            $customer = Customer::where('uuid', $request->input('customer_uuid'))->first();
            // dd($customer->name);
            if (!$customer) {
                // Handle the error, maybe redirect the user or show an error message
                return redirect()->back()->with('error', 'Customer not found.');
            }

            // Create a new invoice number
            $prefix = ($request->input('type') == 'Sales') ? 'S' : 'P';
            $invoiceNumber = $prefix . (Invoice::max('id') + 1000);

            // Set total_amount default to 0
            $totalAmount = 0;

            // Set due_date one week from the invoice creation date
            $dueDate = now()->addWeek();

            // Create an instance of the Invoice model
            $invoice = new Invoice([
                'customer_uuid' => $request->input('customer_uuid'),
                'invoice_number' => $invoiceNumber,
                'invoice_name' => $request->input('invoiceName'),
                'type' => $request->input('type'),
                'status' => '0',
                'total_amount' => $totalAmount,
                'due_date' => $dueDate,
                'payment_method' => '0',
                'additional_notes' => 'Mohon diperhatikan, kami tidak menyediakan layanan tukar atau pengembalian. Kami berharap produk ini memenuhi harapan Anda. Selamat menikmati pembelian Anda!',
            ]);

            $invoice->save();
            $customerUuid                   = $request->input('customer_uuid');

            $user                           = Auth::user();
            $device                         = Agent::device();
            $platform                       = Agent::platform();
            $browser                        = Agent::browser();

            $userActivity                   = new UserActivity();
            $userActivity->user_id          = $user->id;
            $userActivity->activity         = "Tambah Invoice: #$invoiceNumber";
            $userActivity->ip_address       = $request->ip();
            $userActivity->device_info      = "$device $platform $browser";
            $userActivity->description      = "Invoice: #$invoiceNumber, Customer : $customer->name Dibuat";
            $userActivity->save();
            
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Invoice Berhasil Dibuat, Silahkan Tambahkan Item'
            ];
    
            return redirect()
                ->to('invoice/add?invoiceNumber=' . $invoiceNumber . '&customerUuid=' . $customerUuid)
                ->with('response', $response);
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();
            $response = [
                'success' => false,
                'title' => 'Error',
                'message' => implode(', ', $errors),
            ];
            return back()->with('response', $response)->withInput();
        }
    }
   
    public function itemStore(Request $request)
    {
        // dd($request->all());
        $validatedData = validator($request->all(), [
            'kode_barang'       => 'required|string',
            'barang'            => 'required|string',
            'deskripsi'         => 'required|string',
            'ukurana'           => 'required|string',
            'ukuranb'           => 'required|string',
            'qty'               => 'required|integer',
            'harga_satuan'      => 'required',
            'discount'          => 'required',
            'tax'               => 'required|numeric',
            'invoice_id'        => 'required|string',
        ]);

        // If validation fails, throw an exception
        if ($validatedData->fails()) {
            throw new \Exception($validatedData->errors()->first());
        }

        $invoiceNumber = $request->input('invoice_id');
        $customerUuid = $request->input('uuid');

        try {         
    
            \DB::beginTransaction();
    
            try {
                $hargaSatuan    = $this->cleanNumericInput($request->input('harga_satuan'));
                $discount       = $this->cleanNumericInput($request->input('discount'));
                $ukuranaInput           = $this->bulatkanUkuran($request->input('ukurana'));
                $ukuranbInput           = $this->bulatkanUkuran($request->input('ukuranb'));
    
                $volume = ($ukuranaInput / 100) * ($ukuranbInput / 100);
    
                $item = new ItemInvoice([
                    'kode_barang'   => $request->input('kode_barang'),
                    'barang'        => $request->input('barang'),
                    'deskripsi'     => $request->input('deskripsi'),
                    'ukuran'        => $volume,
                    'ukurana'       => $request->input('ukurana'),
                    'ukuranb'       => $request->input('ukuranb'),
                    'bulata'        => $request->input('ukurana'),
                    'bulatb'        => $request->input('ukuranb'),
                    'qty'           => $request->input('qty'),
                    'harga_satuan'  => $hargaSatuan,
                    'discount'      => $discount,
                    'tax'           => $this->cleanNumericInput($request->input('tax')),
                    'invoice_id'    => $request->input('invoice_id'),
                ]);
                // dd($item);
    
                $item->save();
    
                // Update total amount in the associated invoice
                $invoice = Invoice::where('invoice_number', $request->input('invoice_id'))->first();
    
                if (!$invoice) {
                    throw new \Exception('Invoice not found.');
                }
                
                $totalAmountWithTax = 0;
                
                // Ambil semua item invoice yang terkait dengan invoice
                $items = ItemInvoice::where('invoice_id', $request->input('invoice_id'))->get();
                


                foreach ($items as $item) {
                    // Hitung subtotal untuk setiap item, termasuk pajak
                    $subtotal = (($item->harga_satuan * $item->qty * $item->ukuran - $item->discount ) * ($item->tax / 100)) + (($item->harga_satuan * $item->qty * $item->ukuran) - $item->discount);
                    $totalAmountWithTax += $subtotal;
                }
                
                if ($invoice->status == 2) {                   
                    $invoice->status = 1;
                    $invoice->total_amount = $totalAmountWithTax;
                    $invoice->save();
                } else {
                    $invoice->total_amount = $totalAmountWithTax;                    
                    $invoice->save();
                }
                    
                $user                           = Auth::user();
                $device                         = Agent::device();
                $platform                       = Agent::platform();
                $browser                        = Agent::browser();

                $userActivity                   = new UserActivity();
                $userActivity->user_id          = $user->id;
                $userActivity->activity         = "Tambah Item #$item->id";
                $userActivity->ip_address       = $request->ip();
                $userActivity->device_info      = "$device $platform $browser";
                $userActivity->description      = "Item #$item->id ke Invoice #$invoiceNumber Ditambah";
                $userActivity->save();
                \DB::commit();
    
                $response = [
                    'success' => true,
                    'title' => 'Berhasil',
                    'message' => 'Item Berhasil Ditambahkan'
                ];            
    
                $url = url("/invoice/add?invoiceNumber=$invoiceNumber&customerUuid=$customerUuid");
    
                return redirect($url)->with('response', $response);
            } catch (\Exception $e) {
                \DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Failed to create item', 'error' => $e->getMessage()], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to create item', 'error' => $e->getMessage()], 500);
        }
    }

    public function deleteItem(Request $request)
    {
        try {
            $itemId = $request->input('itemId');

            if (!$itemId) {
                throw new \Exception('Item not found');
            }

            DB::beginTransaction();

            $item = ItemInvoice::find($itemId);

            if (!$item) {
                throw new \Exception('Item not found');
            }

            $item->delete();

            $invoiceId = $item->invoice_id;
            $remainingItems = ItemInvoice::where('invoice_id', $invoiceId)->get();

            $totalAmount = 0;
            foreach ($remainingItems as $remainingItem) {
                $taxMultiplier = $remainingItem->tax / 100;
                $taxAmount = ($taxMultiplier != 0) ? $remainingItem->harga_satuan * $remainingItem->qty * $remainingItem->ukuran * $taxMultiplier : 0;
                $subtotal = ($remainingItem->harga_satuan * $remainingItem->qty * $remainingItem->ukuran) - $remainingItem->discount + $taxAmount;

                $totalAmount += $subtotal;
            }

            $invoice = Invoice::where('invoice_number', $invoiceId)->first();

            if (!$invoice) {
                throw new \Exception('Invoice not found');
            }

            $invoice->total_amount = $totalAmount;
            $invoice->save();

            $user                           = Auth::user();
            $device                         = Agent::device();
            $platform                       = Agent::platform();
            $browser                        = Agent::browser();

            $userActivity                   = new UserActivity();
            $userActivity->user_id          = $user->id;
            $userActivity->activity         = "Hapus Item: #$itemId";
            $userActivity->ip_address       = $request->ip();
            $userActivity->device_info      = "$device $platform $browser";
            $userActivity->description      = "Item: #$itemId, Invoice : $invoiceId Dihapus";
            $userActivity->save();

            DB::commit(); // Commit the transaction

            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Item Berhasil Dihapus'
            ];

            return redirect()->back()->with('response', $response);
        } catch (\Exception $e) {
            DB::rollBack(); // Rollback the transaction in case of an error

            $errorMessage = $e->getMessage();

            return redirect()->back()->with('error', $errorMessage);
        }
    }

    public function updateItem(Request $request)
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'id' => 'required',
            ]);
            
            $item                   = ItemInvoice::findOrFail($request->id);

            $oldHargaSatuan         = $item->harga_satuan;
            $oldQty                 = $item->qty;
            $oldDiscount            = $item->discount;
            $oldTax                 = $item->tax;
            $oldInvoiceId           = $item->invoice_id;

            $hargaSatuan            = $this->cleanNumericInput($request->input('harga_satuan'));            
            $discount               = $this->cleanNumericInput($request->input('discount'));
            $tax                    = $this->cleanNumericInput($request->input('tax'));
            $ukuranaInput           = $this->bulatkanUkuran($request->input('ukurana'));
            $ukuranbInput           = $this->bulatkanUkuran($request->input('ukuranb'));

            $volume = ($ukuranaInput / 100) * ($ukuranbInput / 100);
            $item->fill([
                'kode_barang'       => $request->input('kode_barang'),
                'barang'            => $request->input('barang'),
                'deskripsi'         => $request->input('deskripsi'),
                'bulata'            => $request->input('ukurana'),
                'ukuran'            => $volume,
                'bulatb'            => $request->input('ukuranb'),
                'ukurana'           => $request->input('ukurana'),
                'ukuranb'           => $request->input('ukuranb'),
                'qty'               => $request->input('qty'),
                'harga_satuan'      => $hargaSatuan,
                'discount'          => $discount,
                'tax'               => $tax,
            ]);

            $item->save();

            $remainingItems = ItemInvoice::where('invoice_id', $item->invoice_id)->get();

            $totalAmount = 0;

            foreach ($remainingItems as $remainingItem) {
                $taxMultiplier = $remainingItem->tax / 100;
                $taxAmount = ($taxMultiplier != 0) ? $remainingItem->harga_satuan * $remainingItem->qty * $remainingItem->ukuran * $taxMultiplier : 0;

                // Calculate subtotal for each item
                $subtotal = ($remainingItem->harga_satuan * $remainingItem->qty * $remainingItem->ukuran) - $remainingItem->discount + $taxAmount;

                $totalAmount += $subtotal;
            }

            $invoice = Invoice::where('invoice_number', $item->invoice_id)->first();

            if (!$invoice) {
                throw new \Exception('Invoice not found');
            }

            $invoice->total_amount = $totalAmount;
            $invoice->save();

            $user                           = Auth::user();
            $device                         = Agent::device();
            $platform                       = Agent::platform();
            $browser                        = Agent::browser();

            $userActivity                   = new UserActivity();
            $userActivity->user_id          = $user->id;
            $userActivity->activity         = "Edit Item: #$item->id";
            $userActivity->ip_address       = $request->ip();
            $userActivity->device_info      = "$device $platform $browser";
            $userActivity->description      = "Item: #$item->id, Invoice : $item->invoice_id Diedit";
            $userActivity->save();

            DB::commit();

            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Item Berhasil Diupdate'
            ];

            $invoiceNumber  = $request->input('invoice_id');
            $customerUuid   = $request->input('uuid');
            return redirect()->back()->with('response', $response);

        } catch (\Exception $e) {
            // Rollback transaksi
            DB::rollBack();

            $response = [
                'success' => false,
                'title' => 'Gagal',
                'message' => 'Item Gagal Diupdate: ' . $e->getMessage()
            ];
            
            return redirect()->back()->with('response', $response);
        }
    }

    public function updateInvoiceDates(Request $request)
    {
        // Validasi request sesuai kebutuhan Anda
        $request->validate([
            'invoice_id' => 'required|exists:invoices,invoice_number',
            'new_date' => 'required|date',
            'date_type' => 'required|in:created_at,due_date',
        ]);

        // Dapatkan data dari request
        $invoiceId = $request->input('invoice_id');
        $newDate = $request->input('new_date');
        $dateType = $request->input('date_type');

        // Temukan invoice berdasarkan ID
        $invoice = Invoice::where('invoice_number', $invoiceId)->first();

        if ($invoice) {
            // Tambahkan waktu saat mengupdate tanggal
            $newDateTime = Carbon::parse($newDate);
            $newDateTime->setTime(now()->hour, now()->minute, now()->second);
        
            // Update tanggal sesuai dengan date_type
            $invoice->{$dateType} = $newDateTime;
            $invoice->save();

            $user                           = Auth::user();
            $device                         = Agent::device();
            $platform                       = Agent::platform();
            $browser                        = Agent::browser();

            $userActivity                   = new UserActivity();
            $userActivity->user_id          = $user->id;
            $userActivity->activity         = "Edit Invoice: #$invoiceId";
            $userActivity->ip_address       = $request->ip();
            $userActivity->device_info      = "$device $platform $browser";
            $userActivity->description      = "Tanggal Invoice : $invoiceId Diedit";
            $userActivity->save();
        
            return response()->json(['success' => true, 'title' => 'Berhasil', 'message' => 'Tanggal berhasil diubah']);
        } else {
            return response()->json(['success' => false, 'title' => 'Gagal !', 'message' => 'Invoice tidak ditemukan']);
        }
    }

    public function deleteInvoice(Request $request)
    {
        $invoiceNumber = $request->input('invoiceNumber');
     
        try {
            $deletedItemCount = ItemInvoice::where('invoice_id', $invoiceNumber)->delete();
            $deletedInvoiceCount = Invoice::where('invoice_number', $invoiceNumber)->delete();
            $deletedTransaction = FinancialTransaction::where('reference_number', $invoiceNumber)->delete();
    
            $deletedItemsInfo = $deletedItemCount > 0 ? "$deletedItemCount items" : "No Items";
            $deletedInvoiceInfo = $deletedInvoiceCount > 0 ? "$deletedInvoiceCount Invoice" : "No Invoice";
            $deletedTransactionInfo = $deletedTransaction > 0 ? "$deletedTransaction Transactions" : "No Transactions";
    
            $successMessage = "Deleted successfully: $deletedInvoiceInfo, $deletedItemsInfo, $deletedTransactionInfo";
    
            if ($deletedItemCount || $deletedInvoiceCount || $deletedTransaction) {
                $user                           = Auth::user();
                $device                         = Agent::device();
                $platform                       = Agent::platform();
                $browser                        = Agent::browser();
    
                $userActivity                   = new UserActivity();
                $userActivity->user_id          = $user->id;
                $userActivity->activity         = "Hapus Invoice: #$invoiceNumber";
                $userActivity->ip_address       = $request->ip();
                $userActivity->device_info      = "$device $platform $browser";
                $userActivity->description      = "Invoice : $invoiceNumber Dihapus";
                $userActivity->save();

                $response = [
                    'success' => true,
                    'title' => 'Success',
                    'message' => $successMessage,
                ];
                return redirect()->route('invoice.list')->with('response', $response);
            } else {
                throw new \Exception('Failed to delete Invoice & Item');
            }
        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'title' => 'Error',
                'message' => $e->getMessage(),
            ];
            return redirect()->back()->with('response', $response);
        }
    }
    
    public function bayarInvoice(Request $request)
    {        
        try {
            $request->validate([
                'total_amount' => 'required',
                'invoice_number' => 'required|exists:invoices,invoice_number',
            ]);
            
            DB::beginTransaction();

            $invoice = Invoice::where('invoice_number', $request->input('invoice_number'))->firstOrFail();

            $totalAmountInput = $this->cleanNumericInput($request->input('total_amount_input'));
            $totalAmountDisplay = $this->cleanNumericInput($request->input('total_amount'));

            // dd($totalAmountInput,  $totalAmountDisplay);
            $method = $request->input('methode');

            $sisa = $totalAmountInput - $totalAmountDisplay;
            // dd($sisa, $totalAmountInput, $totalAmountDisplay);
            if ($sisa < 0) {
                if ($invoice->panjar_amount == 0) {
                    // dd('a');
                    $invoice->status = 1;
                    $invoice->payment_method = $method;
                    $invoice->panjar_amount = $totalAmountInput;

                    $financialTransaction = new FinancialTransaction();

                    $financialTransaction->transaction_date = Carbon::now()->toDateString();
                    $financialTransaction->source_receiver = "Tagihan Invoice";
                    $financialTransaction->description = "Pembayaran Panjar Invoice Nomor " . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer');
                    $financialTransaction->transaction_amount = $totalAmountInput;
                    $financialTransaction->payment_method = ($method == 1) ? 'Cash' : 'Transfer';
                    $financialTransaction->reference_number = $invoice->invoice_number;
                    $financialTransaction->status = 1;
                    $financialTransaction->lunas = 1;

                    $financialTransaction->save();
                    $bayar                          = number_format($totalAmountInput, 0);
                    $user                           = Auth::user();
                    $device                         = Agent::device();
                    $platform                       = Agent::platform();
                    $browser                        = Agent::browser();
        
                    $userActivity                   = new UserActivity();
                    $userActivity->user_id          = $user->id;
                    $userActivity->activity         = "Bayar Invoice: #$invoice->invoice_number";
                    $userActivity->ip_address       = $request->ip();
                    $userActivity->device_info      = "$device $platform $browser";                    
                    $userActivity->description      = "Panjar Invoice #" . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer') . " sebesar Rp.$bayar dibayar.";

                    $userActivity->save();


                    $response = [
                        'success' => true,
                        'message' => 'Pembayaran Panjar Berhasil',
                    ];
                } else {
                    $invoice->status = 1;
                    $invoice->payment_method = $method;
                    $invoice->panjar_amount += $totalAmountInput;

                    $financialTransaction = new FinancialTransaction();

                    $financialTransaction->transaction_date = Carbon::now()->toDateString();
                    $financialTransaction->source_receiver = "Tagihan Invoice";
                    $financialTransaction->description = "Pembayaran Partial Invoice Nomor " . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer');
                    $financialTransaction->transaction_amount = $totalAmountInput;
                    $financialTransaction->payment_method = ($method == 1) ? 'Cash' : 'Transfer';
                    $financialTransaction->reference_number = $invoice->invoice_number;
                    $financialTransaction->status = 2;
                    $financialTransaction->lunas = 1;

                    $financialTransaction->save();
                    $bayar                          = number_format($totalAmountInput, 0);
                    $user                           = Auth::user();
                    $device                         = Agent::device();
                    $platform                       = Agent::platform();
                    $browser                        = Agent::browser();
        
                    $userActivity                   = new UserActivity();
                    $userActivity->user_id          = $user->id;
                    $userActivity->activity         = "Bayar Invoice: #$invoice->invoice_number";
                    $userActivity->ip_address       = $request->ip();
                    $userActivity->device_info      = "$device $platform $browser";                    
                    $userActivity->description      = "Sebagian Tagian Invoice #" . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer') . " sebesar Rp.$bayar dibayar.";
                    $userActivity->save();

                    $response = [
                        'success' => true,
                        'message' => 'Pembayaran Partial Berhasil',
                    ];
                }
            } 
            
            if ($sisa >= 0) {
                // dd('c');
                $invoice->status = 2;
                $invoice->payment_method = $method;
                $invoice->panjar_amount += $totalAmountInput;

                $financialTransaction = new FinancialTransaction();

                $financialTransaction->transaction_date = Carbon::now()->toDateString();
                $financialTransaction->source_receiver = "Tagihan Invoice";                
                $financialTransaction->description = "Pelunasan Invoice Nomor " . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer');
                $financialTransaction->transaction_amount = $totalAmountDisplay;
                $financialTransaction->payment_method = ($method == 1) ? 'Cash' : 'Transfer';
                $financialTransaction->reference_number = $invoice->invoice_number;
                $financialTransaction->status = 3;
                $financialTransaction->lunas = 1;

                $financialTransaction->save();
                $bayar                          = number_format($totalAmountInput, 0);
                $user                           = Auth::user();
                $device                         = Agent::device();
                $platform                       = Agent::platform();
                $browser                        = Agent::browser();
    
                $userActivity                   = new UserActivity();
                $userActivity->user_id          = $user->id;
                $userActivity->activity         = "Bayar Invoice: #$invoice->invoice_number";
                $userActivity->ip_address       = $request->ip();
                $userActivity->device_info      = "$device $platform $browser";                
                $userActivity->description      = "Pelunasan Invoice #" . $invoice->invoice_number . " dengan metode pembayaran " . ($method == 1 ? 'Cash' : 'Transfer') . " sebesar Rp.$bayar dibayar.";
                $userActivity->save();

                $response = [
                    'success' => true,
                    'message' => 'Pelunasan Invoice Berhasil',
                ];
            }

            $invoice->save();

            DB::commit();

            // Redirect kembali ke halaman sebelumnya
            return redirect()->back()->with('response', $response);
        } catch (\Exception $e) {
            // Rollback transaksi jika terjadi kesalahan
            DB::rollBack();

            $response = [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ];

            // Redirect kembali ke halaman sebelumnya dengan pesan kesalahan
            return redirect()->back()->with('response', $response);
        }
    }

    public function bulatkanUkuran($ukuran)
    {
        // Pastikan bahwa $ukuran adalah angka
        if (!is_numeric($ukuran)) {
            throw new \InvalidArgumentException('Invalid input format. Expected a number.');
        }

        // Jika angka kurang dari atau sama dengan 100, bulatkan ke 100
        if ($ukuran <= 0) {
            return 100;
        } else {
            return $ukuran;
        }
    }


    private function cleanNumericInput($input)
    {
        // Menghapus titik (.) dan koma (,)
        $cleanedInput = str_replace(['.', ','], '', $input);

        // Menghapus dua digit nol di belakang koma
        $cleanedInput = preg_replace('/,00$/', '', $cleanedInput);

        return $cleanedInput;
    }
   
    private function getStatusBadge($statusDescription)
    {
        switch ($statusDescription) {
            case 'Draft':
                return '<span class="badge badge-center rounded-pill bg-label-info w-px-30 h-px-30"><i class="bx bxs-save bx-xs"></i></span>'; // Icon dan warna untuk Draft
            case 'Jatuh Tempo':
                return '<span class="badge badge-center rounded-pill bg-label-danger w-px-30 h-px-30"><i class="bx bx-info-circle bx-xs"></i></span>'; // Icon dan warna untuk Jatuh Tempo
            case 'Belum Bayar':
                return '<span class="badge badge-center rounded-pill bg-label-warning w-px-30 h-px-30"><i class="bx bx-hourglass bx-xs"></i></span>'; // Icon dan warna untuk Belum Bayar
            case 'Panjar':
                return '<span class="badge badge-center rounded-pill bg-label-primary w-px-30 h-px-30"><i class="bx bx-adjust bx-xs"></i></span>'; // Icon dan warna untuk Panjar
            case 'Lunas':
                return '<span class="badge badge-center rounded-pill bg-label-success w-px-30 h-px-30"><i class="bx bx-badge-check bx-xs"></i></span>'; // Icon dan warna untuk Lunas
            case 'Error':
                return '<span class="badge badge-center rounded-pill bg-label-danger w-px-30 h-px-30"><i class="bx bx-down-arrow-circle bx-xs"></i></span>'; // Icon dan warna untuk Error
            case 'Kadaluarsa':
                return '<span class="badge badge-center rounded-pill bg-label-danger w-px-30 h-px-30"><i class="bx bx-message-alt-x bx-xs"></i></span>'; // Icon dan warna untuk Kadaluarsa
            default:
                return '<span class="badge badge-center rounded-pill bg-label-secondary w-px-30 h-px-30"><i class="bx bx-question-mark bx-xs"></i></span>'; // Icon dan warna default
        }
    }
    
}
