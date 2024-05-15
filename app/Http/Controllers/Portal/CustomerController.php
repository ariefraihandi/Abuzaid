<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubsChild;
use App\Models\UserRole;
use App\Models\UserActivity;
use Jenssegers\Agent\Facades\Agent;
use App\Models\FinancialTransaction;
use DataTables;

class CustomerController extends Controller
{

    public function getAllCustomer(Request $request)
    {
        if ($request->ajax()) {
            $type = $request->input('Type');
            $status = $request->input('Status');
            $start_date = $request->input('start_date');
            $end_date = $request->input('end_date');

            // Start building the base query
            $query = Customer::query();

            if ($type) {
                $query->where('customer_type', $type);
            }


            // Apply join and grouping
            $query = $query->leftJoin('invoices', 'customers.uuid', '=', 'invoices.customer_uuid')
                ->select(
                    'customers.id',
                    'customers.uuid',
                    'customers.name',
                    'customers.customer_type',
                    'customers.email',
                    'customers.phone',
                    'customers.created_at',
                    DB::raw('MAX(invoices.created_at) as last_order_date')
                )
                ->groupBy(
                    'customers.id',
                    'customers.uuid',
                    'customers.name',
                    'customers.customer_type',
                    'customers.email',
                    'customers.phone',
                    'customers.created_at'
                );

            // Apply status filter
            if ($status) {
                $oneMonthAgo = now()->subMonth();
                if ($status === 'active') {
                    $query->having('last_order_date', '>=', $oneMonthAgo);
                } else {
                    $query->havingRaw('(last_order_date < ? OR last_order_date IS NULL)', [$oneMonthAgo]);
                }
            }

            if ($start_date && $end_date) {
                $query->whereBetween('customers.created_at', [$start_date, $end_date]);
            }
            $query->orderBy('customers.created_at', 'desc');
            $customers = $query->get();

            $counter = 0; // Initialize counter variable

            return DataTables::of($customers)
                ->addColumn('no', function ($customer) use (&$counter) {
                    $counter++;
                    return $counter;
                })
                ->addColumn('customer', function ($customer) {
                    $customerName = $customer ? $customer->name : 'Nama tidak tersedia';
                    $customerType = $customer ? $customer->customer_type : 'Tipe pelanggan tidak tersedia';
                    $customerContact = $customer ? ($customer->email ?? $customer->phone) : 'Kontak tidak tersedia';
                    $customerUUID = $customer->uuid ?? 'UUID tidak tersedia';
                    $isCompleted = Invoice::where('customer_uuid', $customer->uuid)
                        ->where('status', '!=', 2)
                        ->exists() == false;

                    if (!$isCompleted) {
                        $badge = '<span class="badge rounded-pill bg-danger badge-dot badge-notifications"></span>';
                    } else {
                        $badge = '<span class="badge rounded-pill bg-success badge-dot badge-notifications"></span>';
                    }

                    $output = '<div class="d-flex justify-content-start align-items-center customer-name">' .
                        '<div class="avatar-wrapper">' .
                        '<div class="avatar me-2 position-relative">' .
                        '<img src="' . asset('assets/img/front-pages/icons/' . $customerType . '.png') . '" alt="Avatar" class="rounded-circle">' .
                        $badge .
                        '</div>' .
                        '</div>' .
                        '<div class="d-flex flex-column">' .
                        '<span class="fw-medium">' . $customerName . '</span>' .
                        '<small class="text-muted">' . $customerContact . '</small>' .
                        '<small class="text-muted">#' . $customerUUID . '</small>' .
                        '</div>' .
                        '</div>';
                    return $output;
                })
                ->addColumn('status', function ($customer) {
                    $latestOrder = Invoice::where('customer_uuid', $customer->uuid)
                        ->orderBy('created_at', 'desc')
                        ->first();

                    $status = 'Inactive'; // Default to inactive
                    $oneMonthAgo = now()->subMonth();
                    if ($latestOrder && $latestOrder->created_at > $oneMonthAgo) {
                        $status = 'Active';
                    }

                    $statusBadge = $status == 'Active' ? 
                        '<span class="badge bg-label-success">Active</span>' : 
                        '<span class="badge bg-label-danger">Inactive</span>';

                    return '<div class="status-badge">' . $statusBadge . '</div>';
                })
                ->addColumn('action', function ($customer) {
                    $uuid = $customer->uuid;
                    $name = $customer->name;

                    return '<div class="d-flex align-items-center">' .
                        '<a href="javascript:;" class="btn-open-modal text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Buat Invoice" data-bs-target="#jenisinvoice" data-uuid="' . $uuid . '"><i class="bx bxs-cart-add mx-1"></i></a>' .
                        '<a href="javascript:;" data-bs-toggle="tooltip" class="text-body" data-bs-placement="top" title="Hapus Customer" onclick="return confirmDelete(\'/delete-customer?uuid=' . $uuid . '&name=' . urlencode($name) . '\')"><i class="bx bx-trash mx-1"></i></a>' .
                        '<a href="/customer/details/?uuid=' . $uuid . '" class="btn-open-edit-modal text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Show Profile"><i class="bx bxs-user-rectangle mx-1"></i></a>' .
                        '<a href="javascript:;" class="btn-open-edit-modal text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Customer" data-uuid="' . $uuid . '"><i class="bx bx-edit mx-1"></i></a>' .
                        '</div>';
                })
                ->addColumn('order', function ($customer) {
                    $orderCount = Invoice::where('customer_uuid', $customer->uuid)->count();
                    return $orderCount;
                })
                ->addColumn('total_spent', function ($customer) {
                    $totalSpent = Invoice::where('customer_uuid', $customer->uuid)
                        ->sum('total_amount');
                    return 'Rp. ' . number_format($totalSpent, 0, ',', '.');
                })
                ->addColumn('since', function ($customer) {
                    $createdAt = $customer->created_at;
                    $since = $createdAt->diffForHumans(); // Get human-readable time elapsed

                    return $since;
                })
                ->rawColumns(['customer', 'status', 'action'])
                ->make(true);
        }
    }
    

    public function showCustIndex(Request $request)
    {     
        //System
            //Check Access
                $requestedUrl   = $request->path();      
                $urlParts       = explode('/', $requestedUrl);
                $urlPart        = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub        = MenuSub::where('url', $urlPart)->first();
    
                // dd($menuSub);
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
        //System

        $customers = Customer::all();
        $additionalData = [
            'title'                 => 'Custumer',
            'subtitle'              => 'List',
            'customers'             => $customers,
            'menus'                 => $menus,
            'subMenus'              => $subMenus,
            'childSubMenus'         => $childSubMenus,
            'user'                  => $user,
            'role'                  => $roleData,
            'individualCount'       => Customer::countIndividualCustomers(),
            'individualToday'       => Customer::todayIndividual('individual'),
            'individualPercn'       => Customer::individualPecentage('individual'),
            'biroCustomerCount'     => Customer::countBiroCustomers(),
            'biroToday'             => Customer::todayIndividual('biro'),
            'biroPercn'             => Customer::individualPecentage('biro'),
            'instansiCount'         => Customer::countInstansiCustomers(),            
            'instToday'             => Customer::todayIndividual('instansi'),
            'instPercn'             => Customer::individualPecentage('instansi'),
            'inActiveCustumer'      => Customer::countInactiveCustomer(),
        ];   
        return view('Konten/Custumer/custumerList', $additionalData);
    }

    public function showCustDetails(Request $request)
    {
        //System
            //Check Access
                $requestedUrl           = $request->path();      
                $urlParts               = explode('/', $requestedUrl);
                $urlPart                = $urlParts[0]; // Ambil bagian pertama dari URL    
                $menuSub                = MenuSub::where('url', $urlPart)->first();

                // dd($menuSub);
                if ($menuSub) {
                    $menuSubId          = $menuSub->id;
                    $userRole           = session('user_role');
                    
                    $accessSub          = AccessSub::where('role_id', $userRole)
                                        ->where('submenu_id', $menuSubId)
                                        ->first();
                    if (!$accessSub) {
                        return redirect()->route('user.profile')->with([
                            'response'      => [
                                'success'   => false,
                                'title'     => 'Eror',
                                'message'   => 'Anda Tidak Memiliki Akses!',
                            ],
                        ]);
                    }                  
                } else {
                    return redirect()->route('user.profile')->with([
                        'response'      => [
                            'success'   => false,
                            'title'     => 'Eror',
                            'message'   => 'URL tidak ditemukan!',
                        ],
                    ]);
                }
            //!Check Access
            // Check Subs Child Access
                $requestedUrl           = $request->path();       
                $routes                 = Route::getRoutes();
                $matchedRouteName = null;
                        
                foreach ($routes as $route) {
                    if ($route->uri() == $requestedUrl) {
                        // Jika cocok, simpan nama rute dan keluar dari loop
                        $matchedRouteName = $route->getName();
                        break;
                    }
                }

                if ($matchedRouteName) {
                $url                    = $matchedRouteName;
                $menuChildSub           = MenuSubsChild::where('url', $url)->first();         
                $userRole               = session('user_role');
                $accChildSub            = AccessSubChild::where('role_id', $userRole)
                                        ->where('childsubmenu_id', $menuChildSub->id)
                                        ->first();

                if (!$accChildSub) {
                    return redirect()->route('user.profile')->with([
                        'response'      => [
                            'success'   => false,
                            'title'     => 'Eror',
                            'message'   => 'Anda Tidak Memiliki Akses!',
                        ],
                    ]);
                }       
                } else {
                return redirect()->route('user.profile')->with([
                    'response'          => [
                        'success'       => false,
                        'title'         => 'Eror',
                        'message'       => 'Anda Tidak Memiliki Akses!',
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

        $uuid                       = $request->query('uuid');
        $customer                   = Customer::where('uuid', $uuid)->first();
        if (!$customer) {
            return redirect()->back();
        }
        $invoices                   = Invoice::where('customer_uuid', $uuid)->get();
        // dd($uuid);

        $additionalData = [
            'title'                 => 'Custumer',
            'subtitle'              => 'Details',            
            'menus'                 => $menus,
            'subMenus'              => $subMenus,
            'childSubMenus'         => $childSubMenus,
            'user'                  => $user,
            'role'                  => $roleData,
            'customer'              => $customer,
            'invoices'              => $invoices,
        ];   
        return view('Konten/Custumer/custumerDetails', $additionalData);
    }

    public function getAllCustomers()
    {
        try {
            $customers = Customer::all();            
            $customers->each(function ($customer) {

                $totalSpent = Invoice::where('customer_uuid', $customer->uuid)->sum('total_amount');
                $customer->total_spent = $totalSpent;

                $totalOrders = Invoice::where('customer_uuid', $customer->uuid)->count();
                $customer->total_orders = $totalOrders;

                $lastMonth = Carbon::now()->subMonth(1);
                $hasOrderLastMonth = Invoice::where('customer_uuid', $customer->uuid)
                    ->where('created_at', '>=', $lastMonth)
                    ->exists();

                $customer->active = $hasOrderLastMonth ? 'Active' : 'Inactive';
                
                // Check if any invoice with status 0 or 1 exists for the customer
                $isCompleted = !Invoice::where('customer_uuid', $customer->uuid)
                    ->whereIn('status', [0, 1])
                    ->exists();

                $customer->is_completed = $isCompleted;
                
            });

            return response()->json(['data' => $customers]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getCustomerByUUID($uuid)
    {
        $customer = Customer::where('uuid', $uuid)->first();

        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 404);
        }

        return response()->json(['data' => $customer]);
    }
    
    public function addCustomer(Request $request)
    {
        try {
            $request->validate([
                'name'          => 'required',
                'phone'         => 'required|numeric|unique:customers,phone', // Add unique validation rule
                'email'         => 'nullable|email',
            ], [
                'phone.unique' => 'Customer sudah terdaftar. Silakan cek kembali.',
            ]);

            $data = [
                'name'          => $request->input('name'),
                'email'         => $request->input('email'),
                'phone'         => $request->input('phone'),
                'country'       => $request->input('country'),
                'address'       => $request->input('address'),
                'customer_type' => $request->input('customer_type'),
                'country_code'  => $request->input('country_code'),
            ];

            $newCustomer = Customer::createCustomer($data);           
            if ($newCustomer) {
                $user                       = Auth::user();
                $device                     = Agent::device();
                $platform                   = Agent::platform();
                $browser                    = Agent::browser();

                $userActivity               = new UserActivity();
                $userActivity->user_id      = $user->id;
                $userActivity->activity     = 'Tambah Customer';
                $userActivity->ip_address   = $request->ip();
                $userActivity->device_info  = "$device $platform $browser";

                // Define name and customer_type from input data
                $name = $request->input('name');
                $customer_type = $request->input('customer_type');
                if ($customer_type == 1) {
                    $customer_type = 'Individual';
                } elseif ($customer_type == 2) {
                    $customer_type = 'Biru';
                } elseif ($customer_type == 3) {
                    $customer_type = 'Instansi';
                } else {
                    $customer_type = 'Undifined';
                }
                $userActivity->description = "Penambahan $name Sebagai Customer $customer_type";

                $userActivity->save();
                $response = [
                    'success' => true,
                    'title' => 'Berhasil',
                    'message' => 'Customer berhasil ditambahkan.'
                ];

                return redirect()->route('customer.list')->with('response', $response);
            } else {
                throw new \Exception('Gagal menambahkan customer.');
            }
        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'title' => 'Gagal',
                'message' => $e->getMessage()
            ];
            return redirect()->back()->with('response', $response);
        }
    }

    public function editcustomer(Request $request)
    {
        // Validate the request data
        $request->validate([
            'name' => 'required',
            'phone' => 'required',
            'email' => 'email',
            'address' => 'string',
            'uuid' => 'required',
        ]);

        // Get the data from the request
        $name                   = $request->input('name');
        $phone                  = $request->input('phone');
        $email                  = $request->input('email');
        $address                = $request->input('address');
        $uuid                   = $request->input('uuid');

        // Find the customer by UUID
        $customer               = Customer::where('uuid', $uuid)->first();
    
        // Update the customer data
        if ($customer) {
            $customer->name     = $name;
            $customer->phone    = $phone;
            $customer->email    = $email;
            $customer->address  = $address;
            $customer->save();
            
            $user               = Auth::user();
            $device             = Agent::device();
            $platform           = Agent::platform();
            $browser            = Agent::browser();

            $userActivity                   = new UserActivity();
            $userActivity->user_id          = $user->id;
            $userActivity->activity         = 'Edit Customer'; // Aktivitas edit
            $userActivity->ip_address       = $request->ip();
            $userActivity->device_info      = "$device $platform $browser";
            $userActivity->description      = "Perubahan data Customer: $name";
            $userActivity->save();

        
            $response = [
                'success' => true,
                'title' => 'Berhasil',
                'message' => 'Data Customer berhasil dirubah.',
            ];
        
            return redirect()->back()->with('response', $response);
        } else {
            $response = [
                'success' => false,
                'title' => 'Gagal',
                'message' => 'Perubahan Data Gagal.',
            ];
        
            return redirect()->back()->with('response', $response);
        }
    }

    public function deleteCustomer(Request $request)
    {
        $uuid = $request->input('uuid');

        try {
            // Find the customer
            $customer = Customer::where('uuid', $uuid)->first();

            if (!$customer) {
                throw new \Exception('Customer not found');
            }

            // Get all invoices associated with the customer
            $invoices = Invoice::where('customer_uuid', $uuid)->get();

            $deletedItemTotalCount = 0;
            $deletedInvoiceTotalCount = 0;
            $deletedTransactionTotalCount = 0;

            foreach ($invoices as $invoice) {
                $invoiceNumber = $invoice->invoice_number;

                // Delete related items
                $deletedItemCount = ItemInvoice::where('invoice_id', $invoiceNumber)->delete();
                $deletedItemTotalCount += $deletedItemCount;

                // Delete the invoice
                $deletedInvoiceCount = Invoice::where('invoice_number', $invoiceNumber)->delete();
                $deletedInvoiceTotalCount += $deletedInvoiceCount;

                // Delete related financial transactions
                $deletedTransactionCount = FinancialTransaction::where('reference_number', $invoiceNumber)->delete();
                $deletedTransactionTotalCount += $deletedTransactionCount;
            }

            // Delete the customer
            $customer->delete();

            $user                       = Auth::user();
            $device                     = Agent::device();
            $platform                   = Agent::platform();
            $browser                    = Agent::browser();
            $userActivity               = new UserActivity();
            $userActivity->user_id      = $user->id;
            $userActivity->activity     = 'Hapus Customer'; // Aktivitas hapus pelanggan
            $userActivity->ip_address   = $request->ip();
            $userActivity->device_info  = "$device $platform $browser";
            $userActivity->description  = "Customer '{$customer->name}' dihapus."; // Deskripsi aktivitas
            $userActivity->save();

            $deletedItemsInfo = $deletedItemTotalCount > 0 ? "$deletedItemTotalCount items" : "No Items";
            $deletedInvoiceInfo = $deletedInvoiceTotalCount > 0 ? "$deletedInvoiceTotalCount Invoice" : "No Invoice";
            $deletedTransactionInfo = $deletedTransactionTotalCount > 0 ? "$deletedTransactionTotalCount Transactions" : "No Transactions";

            $successMessage = " Data lain yang dihapus: $deletedInvoiceInfo, $deletedItemsInfo, $deletedTransactionInfo";

            $response = [
                'success' => true,
                'title' => "Berhasil",
                'message' => "Customer '{$customer->name}' deleted successfully.{$successMessage}",
            
            ];

            return redirect()->route('customer.list')->with('response', $response);
        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'title' => "Gagal",
                'message' => $e->getMessage(),
            ];
            return redirect()->back()->with('response', $response);
        }
    }   
}
