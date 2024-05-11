<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\ItemInvoice;
use App\Models\FinancialTransaction;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\Tagihan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use DataTables;
use Jenssegers\Agent\Facades\Agent;

class KeuanganController extends Controller
{
    // public function getAllKeuangan()
        // {
        //     $keuangan = FinancialTransaction::orderBy('created_at', 'desc')->get();
        
        //     $formattedKeuangan = $keuangan->map(function ($transaction) {

        //         $invoice = Invoice::where('invoice_number', $transaction->reference_number)->first();

        //         // Jika invoice ditemukan, gunakan customer_uuid dari invoice
        //         if ($invoice) {
        //             $customer = $invoice->customer_uuid;
        //         } else {
        //             $customer = '';
        //         }

        //         return [
        //             'id'                    => $transaction->id,
        //             'reference_number'      => $transaction->reference_number,
        //             'source_receiver'       => $transaction->source_receiver,
        //             'customer'              => $customer,
        //             'status'                => $transaction->status,
        //             'transaction_amount'    => number_format($transaction->transaction_amount),
        //             'payment_method'        => $transaction->payment_method,  
        //             'created_at'            => Carbon::parse($transaction->transaction_date)->isoFormat('D MMM YY'), // Change 'transaction_date' to 'created_at'
        //             'description'           => $transaction->description,  
        //         ];
        //     });
        
        //     return response()->json(['data' => $formattedKeuangan]);
    // }

    public function getDataKeuangan(Request $request)
    {
        if ($request->ajax()) {
            Carbon::setLocale('id');
            $stat                       = $request->input('Status');
            $start_date                 = $request->input('start_date');
            $end_date                   = $request->input('end_date');     
            
            $query                      = FinancialTransaction::orderByDesc('created_at');

            if ($stat != '') {
                $query->where('source_receiver', $stat);
            }

            if ($start_date && $end_date) {
                $query->whereBetween('transaction_date', [$start_date, $end_date]);   
            }

            $keuangan                   = $query->get();
            return DataTables::of($keuangan)
                ->addColumn('no', function () {
                    static $counter = 0;
                    $counter++;
                    return $counter;
                })
                ->addColumn('reference_number', function ($transaction) {
                    $referenceNumber = $transaction->reference_number;
                    $sourceReceiver = $transaction->source_receiver; // Ambil source_receiver dari FinancialTransaction
        
                    // Check if there's an invoice with the same invoice_number as reference_number
                    $invoice = Invoice::where('invoice_number', $referenceNumber)->first();
        
                    // If there's a matching invoice, create the link
                    if ($invoice) {
                        $customerUuid = $invoice->customer_uuid;
                        $link = '/invoice/add?invoiceNumber=' . $referenceNumber . '&customerUuid=' . $customerUuid;
                        return '<div class="text-center">' . $sourceReceiver . '<br>' . '<a href="' . $link . '" class="invoice-link" target="_blank"><span class="fw-medium">#' . $referenceNumber . '</span></a></div>';
                    } else {
                        return '<div class="text-center">' . $sourceReceiver . '<br>#' . $referenceNumber . '</div>';
                    }
                })
                ->addColumn('amount', function ($transaction) {
                    // Ambil transaction_amount dari FinancialTransaction
                    $transactionAmount = $transaction->transaction_amount;
                
                    // Format jumlah transaksi menjadi format mata uang Indonesia (Rupiah)
                    $formattedAmount = 'Rp. ' . number_format($transactionAmount, 0, ',', '.') . ',-';
                
                    return $formattedAmount;
                })
                ->addColumn('status', function ($transaction) {
                    $status = $transaction->status;
                
                    // Lakukan pengecekan kondisi untuk menentukan label status yang sesuai
                    if ($status == 1 || $status == 2 || $status == 3) {
                        return '<div class="text-center"><span class="badge bg-label-primary">Invoice</span></div>';
                    } else if ($status == 4) {
                        return '<div class="text-center"><span class="badge bg-label-danger">Operational</span></div>';
                    } else if ($status == 5) {
                        return '<div class="text-center"><span class="badge bg-label-warning">Ambilan</span></div>';
                    } else if ($status == 6) {
                        return '<div class="text-center"><span class="badge bg-label-secondary">Setoran Kas</span></div>';
                    } else if ($status == 7) {
                        return '<div class="text-center"><span class="badge bg-label-success">Top Up</span></div>';
                    } else if ($status == 8) {
                        return '<div class="text-center"><span class="badge bg-label-info">Bonus</span></div>';
                    } else if ($status == 9) {
                        return '<div class="text-center"><span class="badge bg-label-warning">Gaji</span></div>';
                    } else {
                        return '<div class="text-center"><span class="badge bg-label-secondary">' . ($status ? $status : 'Unknown') . '</span></div>';
                    }
                })
                ->addColumn('description', function ($transaction) {
                    return $transaction->description;
                })
                ->addColumn('date', function ($transaction) {              
                    $transactionDate = Carbon::createFromFormat('Y-m-d', $transaction->transaction_date)->translatedFormat('d F Y');
                    return $transactionDate;
                })
                ->addColumn('action', function ($transaction) {
                    $id = $transaction->id;                 
                    $editModalTrigger = '<a href="keuangan/edit?token=' . $id . '" class="text-body edit-transaction-btn">' .
                                            '<i class="bx bxs-message-square-edit mx-1"></i>' .
                                        '</a>';
                    $deleteConfirmation = '<a href="#" class="text-body" onclick="confirmDelete(\'/delete/trans?id=' . $id . '\', \'Transaksi: ' . $id . '\')">' .
                                            '<i class="bx bx-trash"></i>' .
                                          '</a>';
                
                    return '<div class="d-flex align-items-center">' .
                               $editModalTrigger .
                               $deleteConfirmation .
                           '</div>';
                })
                
                ->rawColumns(['reference_number', 'status', 'action'])
                ->make(true); 
        }
    }
    public function getDataKeuanganById($id)
    {
        // Ambil data transaksi berdasarkan ID
        $transaction = FinancialTransaction::find($id);

        if (!$transaction) {
            return response()->json(['error' => 'Data transaksi tidak ditemukan'], 404);
        }

        // Lakukan pemetaan data ke format yang diinginkan
        $invoice = Invoice::where('invoice_number', $transaction->reference_number)->first();
        $customerUuid = null;

        if ($invoice) {
            $customerUuid = $invoice->customer_uuid;
        }

        $formattedTransaction = [
            "id" => $transaction->id,
            "description" => $transaction->description,
            "source_receiver" => $transaction->source_receiver,
            "customerUuid" => $customerUuid,
            "reference_number" => $transaction->reference_number,
            "amount" => $transaction->transaction_amount,             
            "start_date" => $transaction->transaction_date,               
            "status" => $transaction->status,
        ];

        return response()->json($formattedTransaction);
    }
    
    public function getAlltagihansold()
    {
        try {
            // Ambil data tagihan beserta data pengguna yang sesuai
            $tagihans = DB::table('tagihan')
                ->join('users', 'tagihan.id_tagih', '=', 'users.id')
                ->select('tagihan.*', 'users.*')
                ->where('tagihan.status', '=', 0) 
                ->where('users.status', '!=', 0)
                ->get();

            // Loop melalui setiap tagihan untuk menambahkan data bonus dan ambilan
            foreach ($tagihans as $tagihan) {
                // Ambil bulan dari start_tagihan
                $bulanIni = Carbon::parse($tagihan->start_tagihan)->format('Y-m');

                // Hitung total bonus untuk tagihan saat ini
                $totalBonus = FinancialTransaction::where('source_receiver', 'Bonus')
                                ->where('reference_number', 'LIKE', 'bs' . $tagihan->id . '_%')
                                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni])
                                ->sum('transaction_amount');

                // Hitung total ambilan untuk tagihan saat ini
                $totalAmbilan = FinancialTransaction::where('source_receiver', 'Ambilan')
                                ->where('reference_number', 'LIKE', 'ab' . $tagihan->id . '_%')
                                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$bulanIni])
                                ->sum('transaction_amount');

                // Tambahkan data bonus dan ambilan ke objek tagihan
                $tagihan->bonus = $totalBonus;
                $tagihan->ambilan = $totalAmbilan;
            }

            return response()->json(['data' => $tagihans]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // public function getAlltagihans()
    // {
    //     try {        
    //         // Mengambil data pengguna dengan status aktif
    //         $userActive = User::where('status', 1)->get(['id', 'name', 'salary']);
    
    //         // Menghitung bulan lalu
    //         $lastMonth = Carbon::now()->subMonth()->format('Y-m');
    
    //         // Mengambil total ambilan untuk setiap pengguna pada bulan lalu
    //         foreach ($userActive as $u) {
    //             $totalAmbilan   = FinancialTransaction::where('source_receiver', 'Ambilan')
    //                             ->where('reference_number', 'LIKE', 'ab' . $u->id . '_%')
    //                             ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$lastMonth])
    //                             ->sum('transaction_amount');

    //             $totalBonus     = FinancialTransaction::where('source_receiver', 'Bonus')
    //                             ->where('reference_number', 'LIKE', 'bs' . $u->id . '_%')
    //                             ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$lastMonth])
    //                             ->sum('transaction_amount');
    
            
    //             $u->totalAmbilan = $totalAmbilan;
    //             $u->totalBonus = $totalBonus;
    //         }
    
    //         // Mengembalikan data pengguna beserta total ambilan
    //         return response()->json($userActive, 200);
    //     } catch (\Exception $e) {       
    //         // Menangani kesalahan jika terjadi
    //         return response()->json(['message' => $e->getMessage()], 500);
    //     }
    // }
    
    
//KeuanganIndex 
    public function keuanganV2(Request $request)
    {
        //Sistem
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

            $accessMenus            = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
            $accessSubmenus         = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
            $accessChildren         = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
        
            $menus                  = Menu::whereIn('id', $accessMenus)->get();
            $subMenus               = MenuSub::whereIn('id', $accessSubmenus)->get();
            $childSubMenus          = MenuSubsChild::whereIn('id', $accessChildren)->get();
            $roleData               = UserRole::where('id', $user->role)->first();
        //!Sistem        
        $starting                       = Carbon::createFromDate(2023, 12, 1);        
        $today                          = Carbon::now();
        $yesterday                      = $today->copy()->subDay();              
        $usersData                      = User::where('status', '!=', 0)->get();    

        $incomeToday                    = FinancialTransaction::getTransactionAmount($today);
        $incomeYesterday                = FinancialTransaction::getTransactionAmount($yesterday);
        $outcomeToday                   = FinancialTransaction::getOutTransactionAmount($today);
        $outcomeYesterday               = FinancialTransaction::getOutTransactionAmount($yesterday);
        $topupToday                     = FinancialTransaction::getDayliTopUpAmount($today);
        $setorToday                     = FinancialTransaction::getDayliSetorKasAmount($today);
        
        //Geting Saldo Sisa
            $incomeForSisa              = FinancialTransaction::getIncomeRangeAmount($starting, $yesterday);
            $outcomeForSisa             = FinancialTransaction::getOutTransAmountByRange($starting, $yesterday);
            $topupForSisa               = FinancialTransaction::getTopUpAmountByRange($starting, $yesterday);
            $setorKasForSisa            = FinancialTransaction::getSetorKasAmountByRange($starting, $yesterday);
            $sisaBefore                 = $incomeForSisa+$topupForSisa-$outcomeForSisa-$setorKasForSisa;        
        //!Geting Saldo Sisa
        
     

      

        $additionalData = [
            'title'                     => 'Bisnis',
            'subtitle'                  => 'Keuangan',
            'user'                      => $user,
            'usersData'                 => $usersData,
            'role'                      => $roleData,
            'menus'                     => $menus,
            'subMenus'                  => $subMenus,
            'childSubMenus'             => $childSubMenus,
            // 'gajiSudahDibayar'          => $gajiSudahDibayar,
            
            
            //Widget Data
                'incomeToday'           => $incomeToday,
                'sisaBefore'            => $sisaBefore,   
                'incomeYesterday'       => $incomeYesterday,   
                'outcomeToday'          => $outcomeToday,   
                'outcomeYesterday'      => $outcomeYesterday,   
                'topupToday'            => $topupToday,   
                'setorToday'            => $setorToday,   
            //!Widget Data
                
            ];
        return view('Konten.Keuangan.keuannganIndex', $additionalData);
    }

    public function editKeuangan(Request $request)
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
        $customerUuid               = $request->query('customerUuid');
        $transactionId              = $request->query('token');
        
        $transaction                = FinancialTransaction::where('id', $transactionId)->first(); 
        // dd($transaction);
        if (!$transaction) {
            return redirect()->route('keuangan')->with('response', [
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ]);
        }

        $referenceNumber    = $transaction->reference_number;      

        $additionalData = [
            'title'             => 'Edit Transaksi #' . $transactionId,
            'subtitle'          => 'Keuangan',
            'user'              => $user,
            'role'              => $roleData,
            'menus'             => $menus,
            'subMenus'          => $subMenus,
            'childSubMenus'     => $childSubMenus,    
            'reference_number'  => $referenceNumber,
            'transactionId'     => $transactionId,      
            'transaction'       => $transaction,
            'invoiceNumber'     => $invoiceNumber,
            'customerUuid'      => $customerUuid,
            
        ];

        return view('Konten/Keuangan/editKeuangan', $additionalData);        
    }
//KeuanganIndex


    public function addNewTransaction(Request $request)
    {
        try {
            // Validasi request sesuai kebutuhan Anda
            $request->validate([
                'transactionAmount' => 'required',
                'description' => 'required|string',
                'paymentMethod' => 'required|string',
                'status' => 'required|integer',
                'transactionDate' => 'required|date',
                'lunas' => 'in:on',
            ]);

            // Membersihkan nilai transactionAmount
            $cleanedAmount = $this->cleanNumericInput($request->input('transactionAmount'));

            // Mengatur nilai source_receiver berdasarkan status
            $sourceReceiver = $this->getSourceReceiver($request->input('status'));

    
            if ($request->input('status') == 5) {
                $referenceNumber = 'ab' . $request->input('karyawan') . '_' . Str::random(3); // Menambahkan ID pengguna ke reference number
            } elseif ($request->input('status') == 8) {
                $referenceNumber = 'bs' . $request->input('karyawan') . '_' . Str::random(3); // Menambahkan ID pengguna ke reference number
            } else {
                $referenceNumber = Str::random(5);
            }


            // Lakukan operasi penyimpanan atau manipulasi data sesuai kebutuhan

            // Contoh menyimpan data ke database
            $newTransaction = new FinancialTransaction([
                'transaction_amount' => $cleanedAmount,
                'description' => $request->input('description'),
                'payment_method' => $request->input('paymentMethod'),
                'status' => $request->input('status'),
                'source_receiver' => $sourceReceiver,
                'reference_number' => $referenceNumber,
                'transaction_date' => $request->input('transactionDate'),
                'lunas' => $request->input('lunas') ? 1 : 0,
            ]);

            $newTransaction->save();

            if ($request->input('status') == 5) {
                $adminActv  = 'Approval Ambilan';
                $userActv   = 'Request Ambilan';
                $adminType  = 'ab_approval';                
                $userType   = 'ab_request';
            } elseif ($request->input('status') == 8) {
                $adminActv  = 'Approval Bonus';
                $userActv   = 'Get Bonus';
                $adminType  = 'bs_approval';                
                $userType   = 'bs_get';
            } elseif ($request->input('status') == 4) {
                $adminActv  = 'Tambah Transaksi Operational';           
                $userActv  = '';   
            } elseif ($request->input('status') == 6) {
                $adminActv  = 'Tambah Transaksi Setor Kas'; 
                $userActv  = '';
                $userType   = ''; // Definisikan $userType di sini
            } elseif ($request->input('status') == 7) {
                $adminActv  = 'Tambah Transaksi  TopUp'; 
                $adminType  = 'tu_inputation';   
                $userActv  = '';
                $userType   = ''; // Definisikan $userType di sini
            } else {
                // Tambahkan logika untuk jenis transaksi lainnya jika diperlukan
            }

            $user               = Auth::user();
            $device             = Agent::device();
            $platform           = Agent::platform();
            $browser            = Agent::browser();
            $rupiah             = number_format($cleanedAmount, 0);
            $description        = $request->input('description');

            $adminActivity = new UserActivity([
                'user_id' => $user->id,
                'activity' => $adminActv, // Aktivitas admin
                'ip_address' => $request->ip(), 
                'device_info' => "$device; $platform; $browser",
                'description'=> 'Jumlah Rp ' . $rupiah . ',- Untuk ' . $description,
            ]);

            $adminActivity->save();
            
            if ($userActv != null) {
                $userActivity = new UserActivity([
                    'user_id' => $request->input('karyawan'),
                    'activity' => $userActv,
                    'ip_address' => $request->ip(), 
                    'device_info' => "$device; $platform; $browser",
                    'description'=> 'Jumlah Rp ' . $rupiah . ',- Untuk ' . $description,
                ]);
                $userActivity->save();
            }
            
            
            $response = [
                'title' => 'Berhasil',
                'success' => true,
                'message' => 'Transaksi berhasil disimpan.',
            ];
            return back()->with('response', $response)->withInput();
            //    return response()->json(['message' => 'Transaction added successfully'], 200);
        } catch (\Exception $e) {
            // Tangani error jika terjadi
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    // public function editTransaction(Request $request)
    // {

    //     // dd($request);
    //     $request->validate([
    //         'tanggalTransaksi' => 'required|date',
    //         'id' => 'required|exists:financial_transactions,id',
    //     ]);

    //     try {
    //         // Retrieve the transaction based on the provided ID
    //         $transaction = FinancialTransaction::findOrFail($request->input('id'));
    //         $amount = $this->cleanNumericInput($request->input('amount'));
    //         $transaction->update([
    //             'transaction_date' => $request->input('tanggalTransaksi'),
    //             'transaction_amount' => $amount,
    //         ]);
    //             // dd($amount, $request->input('transactionDate'));
    //         $invoiceId = $request->input('invoice_number');
    //         $invoice = Invoice::where('invoice_number', $invoiceId)->first();

    //         // Update panjar amount only if invoice is found
    //         if ($invoice) {
    //             $remainingItems = FinancialTransaction::where('reference_number', $invoiceId)->get();
    //             $panjarAmount = 0;

    //             foreach ($remainingItems as $remainingItem) {
    //                 // Calculate total amount by summing up transaction amounts
    //                 $panjarAmount += $remainingItem->transaction_amount;
    //             }

    //             // Update the total amount for the invoice
    //             $invoice->panjar_amount = $panjarAmount;
    //             $invoice->save();
    //         }

    //         $response = [
    //             'success' => true,
    //             'title' => 'Berhasil',
    //             'message' => 'Transaksi Berhasil Diupdate'
    //         ];

    //         return redirect()->back()->with('response', $response);
    //     } catch (\Exception $e) {
    //         // Handle the exception if the update fails
    //         $response = [
    //             'success' => false,
    //             'title' => 'Error',
    //             'message' => $e->getMessage(),
    //         ];

    //         return redirect()->back()->with('response', $response);
    //     }
    // }

    public function editTransaction(Request $request)
    {
        $request->validate([
            'transaction_date' => 'required|date', // Sesuaikan nama field dengan form Anda
            'id' => 'required|exists:financial_transactions,id',
        ]);

        try {
            // Retrieve the transaction based on the provided ID
            $transaction = FinancialTransaction::findOrFail($request->input('id'));
            
            $transactionAmount = $this->cleanNumericInput($request->input('transaction_amount'));
            // Update transaction data
            $transaction->update([
                'transaction_date' => $request->input('transaction_date'), // Sesuaikan nama field dengan form Anda
                'transaction_amount' => $transactionAmount,
                'payment_method' => $request->input('payment_method'), // Pastikan sesuai dengan nama field pada form Anda
            ]);

            // Update invoice panjar amount if needed
            $invoiceNumber = $request->input('invoiceNumber');
            $invoice = Invoice::where('invoice_number', $invoiceNumber)->first();

            if ($invoice) {
                $panjarAmount = FinancialTransaction::where('reference_number', $invoiceNumber)->sum('transaction_amount');
                $invoice->panjar_amount = $panjarAmount;
                $invoice->save();
            }

            // Determine redirect URL based on customerUuid
            $redirectUrl = '';
            if (!empty($request->input('customerUuid'))) {
                // Jika customerUuid tidak kosong
                $redirectUrl = route('invoice.add', [
                    'invoiceNumber' => $invoiceNumber,
                    'customerUuid' => $request->input('customerUuid')
                ]);
            } else {
                // Jika customerUuid kosong
                $redirectUrl = route('keuangan');
            }

            // Set success response
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Transaksi berhasil diperbarui.'
            ];

                $user                       = Auth::user();
                $device                     = Agent::device();
                $platform                   = Agent::platform();
                $browser                    = Agent::browser();

                // Buat aktivitas pengguna
                $userActivity = new UserActivity();
                $userActivity->user_id = $user->id;
                $userActivity->activity = 'Edit Transaksi #' . $transaction->id;
                $userActivity->ip_address = $request->ip();
                $userActivity->device_info = "$device $platform $browser";
                $userActivity->description = "Transaksi #$transaction->id Reference Number #$transaction->reference_number Diedit";
                $userActivity->save();


            // Redirect back with success response and appropriate URL
            return redirect($redirectUrl)->with('response', $response);
        } catch (\Exception $e) {
            // Set error response
            $response = [
                'success' => false,
                'title' => 'Error',
                'message' => $e->getMessage(),
            ];

            
            return redirect()->back()->with('response', $response);
        }
    }


    public function delTrans(Request $request)
    {
        $id = $request->query('id');
    
        try {
            // Ambil data transaksi berdasarkan id
            $transaction = FinancialTransaction::findOrFail($id);
            
            // Hapus transaksi
            $transaction->delete();
    
            // Cari faktur terkait
            $invoice = Invoice::where('invoice_number', $transaction->reference_number)->first();       
    
            if ($invoice) {
                $remainingItems = FinancialTransaction::where('reference_number', $invoice->invoice_number)->get();
                $panjarAmount = 0;

                foreach ($remainingItems as $remainingItem) {
                    // Calculate total amount by summing up transaction amounts
                    $panjarAmount += $remainingItem->transaction_amount;
                }

                if ($panjarAmount == 0) {
                    // Jika status sebelumnya adalah 2 (lunas) atau 1 (sebagian lunas), ubah menjadi 0 (belum lunas)
                    $invoice->status = 0;
                } else {
                    // Jika masih ada sisa panjar, ubah status menjadi 1 (sebagian lunas)
                    $invoice->status = 1;
                }
                
                $invoice->panjar_amount = $panjarAmount;
                $invoice->save();
            }

            $user                       = Auth::user();
            $device                     = Agent::device();
            $platform                   = Agent::platform();
            $browser                    = Agent::browser();

            // Buat aktivitas pengguna
            $userActivity = new UserActivity();
            $userActivity->user_id = $user->id;
            $userActivity->activity = 'Hapus Transaksi #' . $transaction->id;
            $userActivity->ip_address = $request->ip();
            $userActivity->device_info = "$device $platform $browser";
            $userActivity->description = "Transaksi #$transaction->id Reference Number #$transaction->reference_number Dihapus";
            $userActivity->save();


            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Transaksi berhasil dihapus'
            ];
    
            return redirect()->back()->with('response', $response);
        } catch (\Exception $e) {
            // Tangani exception jika terjadi kesalahan
            $response = [
                'success' => false,
                'title' => 'Error',
                'message' => $e->getMessage(),
            ];
    
            return redirect()->back()->with('response', $response);
        }
    }

    public function submitBayarGaji(Request $request)
    {
        try {
            // Lakukan validasi data yang diterima dari formulir
            $validatedData              = $request->validate([
                'users.*.id'            => 'required|numeric',
                'users.*.salary'        => 'required|numeric',
                'users.*.totalAmbilan'  => 'required|numeric',
                'users.*.totalBonus'    => 'required|numeric',
                 'users.*.periode'      => 'required', 
            ]);
            
            // Lakukan iterasi untuk setiap entri yang telah divalidasi
            foreach ($validatedData['users'] as $userData) {
                
                $user                   = User::findOrFail($userData['id']);
                $salaryFormatted        = number_format($userData['salary'], 0);
                $totalAmbilanFormatted  = number_format($userData['totalAmbilan'], 0);
                $totalBonusFormatted    = number_format($userData['totalBonus'], 0);
                $periode                = $userData['periode'];
    
                $transaction = new FinancialTransaction();
    
                $transaction->transaction_date      = now(); // Tanggal saat ini
                $transaction->source_receiver       = 'Gaji';
                $transaction->description           = "Pembayaran Gaji {$user->name} || Gaji Pokok: Rp.{$salaryFormatted},- || Ambilan: Rp.{$totalAmbilanFormatted},- || Bonus: Rp.{$totalBonusFormatted},-";
                $transaction->transaction_amount    = $userData['salary'] - $userData['totalAmbilan'] + $userData['totalBonus'];
                $transaction->payment_method        = 'Transfer';
                $transaction->reference_number     = 'BYRGJ' . sprintf('%02d', $periode) . date('Y') . '_' . $user->id;
                $transaction->status                = 4; // Atur status sesuai kebutuhan aplikasi Anda
                $transaction->lunas                 = 1; // Atur lunas sesuai kebutuhan aplikasi Anda
    
                // Simpan transaksi ke dalam database
                $transaction->save();
            }
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Pembayaran gaji berhasil diproses!'
            ];

            return redirect()->back()->with('response', $response);
        } catch (ValidationException $e) {
            // Jika terjadi kesalahan validasi, tangkap dan tampilkan pesan gagal validasi
            return back()->withInput()->withErrors($e->errors());
        } catch (Exception $e) {
            // Jika terjadi kesalahan lainnya, tangkap dan tampilkan pesan gagal
        $response = [
            'success' => false,
            'title' => 'Error',
            'message' => 'Gagal melakukan pembayaran gaji: ' . $e->getMessage(),
        ];

        return redirect()->back()->with('response', $response);
        }
    }

    private function getSourceReceiver($status)
    {
        switch ($status) {
            case 4:
                return 'Operational';
            case 5:
                return 'Ambilan';
            case 6:
                return 'Setoran Kas';
            case 7:
                return 'Top Up';
            case 8:
                return 'Bonus';
            default:
                return '';
        }
    }

    private function determineJenisLaporan($startDate, $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $diffDays = $start->diffInDays($end);

        if ($diffDays === 0) {
            return 'Harian';
        } else if ($diffDays > 0 && $diffDays <= 7) {
            return 'Mingguan';
        } else if ($diffDays > 7 && $diffDays <= 30) {
            return 'Bulanan';
        } else {
            return 'Tahunan';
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
}
