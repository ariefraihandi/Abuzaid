<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Jenssegers\Agent\Facades\Agent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\UserDetail;
use App\Models\User;
use App\Models\OldUser;
use App\Models\Role;
use App\Models\UserActivity; 
use App\Models\FinancialTransaction;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubChild;
use App\Models\UserRole;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use DataTables;

class MenuController extends Controller
{
    public function showActivities(Request $request)
    {
        $accessMenus            = $request->get('accessMenus');
        $id                     = $request->session()->get('user_id');
        $user                   = User::find($id);
        $role                   = Role::where('id', $user->role_id)->first();
      

        $data = [
            'title'             => 'Office',
            'subtitle'          => 'Activities',
            'users'             => $user,
            'role'              => $role,  
            'sidebar'           => $accessMenus,
          
        ];

        return view('Konten.Menu.activities', $data);
    }     

    public function getActivities(Request $request)
    {
        $activities = UserActivity::with('user')->latest();

        return DataTables::of($activities)
            ->addColumn('fullname', function ($activity) {
                return $activity->user->fullname ?? '-';
            })
            ->addColumn('avatar', function ($activity) {
                $u = $activity->user;
                if ($u && $u->image) {
                    return '<div class="avatar me-2">
                                <img src="'.asset('assets/img/staff/' . $u->image).'" alt="Avatar" class="rounded-circle" width="40" height="40">
                            </div>';
                } elseif ($u) {
                    return '<div class="avatar me-2">
                                <span class="avatar-initial rounded-circle bg-primary">'.strtoupper(substr($u->fullname, 0, 1)).'</span>
                            </div>';
                }
                return '-';
            })
            ->rawColumns(['avatar']) // agar HTML tidak di-escape
            ->make(true);
    }


    //Menu
        public function showMenu(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::find($id);
            $role                   = Role::where('id', $user->role_id)->first();
            $menus                  = Menu::all();
            $menuSubs               = MenuSub::all();
            $menuSubChildren        = MenuSubChild::all();
            $roleList               = Role::all();

            $data = [
                'title'             => 'Menus',
                'subtitle'          => 'Menu List',
                'users'             => $user,
                'role'              => $role,  
                'sidebar'           => $accessMenus,
                'menus'             => $menus,
                'menuSubs'          => $menuSubs,
                'menuSubChildren'   => $menuSubChildren,
                'roleList'          => $roleList,
            ];

            return view('Konten.Menu.menuList', $data);
        }        

        public function addMenu(Request $request)
        {
            $user       = Auth::user();
            $device     = Agent::device();
            $platform   = Agent::platform();
            $browser    = Agent::browser();


            try {
                // Validate the request data
                $request->validate([
                    'menu_name' => 'required|string|max:255',
                    // Tambahkan aturan validasi lain jika diperlukan
                ]);

                // Mulai transaksi database
                \DB::beginTransaction();

                // Hitung jumlah menu yang ada dan gunakan sebagai nilai "order"
                $order = Menu::count() + 1;

                // Buat menu baru
                $menu = new Menu([
                    'menu_name' => $request->input('menu_name'),
                    'order' => $order,
                    'status' => $request->has('status') ? 1 : 0,
                ]);

                // Simpan menu
                $menu->save();
         
                // Buat entri akses menu baru
                $accessMenu = new AccessMenu([
                    'role_id' => 1, // Misalnya role_id 1 untuk admin
                    'menu_id' => $menu->id,
                ]);

                 
                // Simpan akses menu
                $accessMenu->save();

                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Tambah Menu',
                    'ip_address' => $request->ip(),
                    'description' => 'Menu ' . $request->input('menu_name') .  ' berhasil ditambah',
                    'device_info' => "$device $platform $browser",
                ]);
                
                $adminActivity->save();
                // Commit transaksi
                \DB::commit();

                // Flash pesan sukses ke session
                return redirect()->route('admin.menus.menulist')->with([
                    'success' => 'Menu added successfully',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                // Rollback transaksi
                \DB::rollBack();

                // Flash pesan error ke session
                return redirect()->route('admin.menus.menulist')->with([
                    'error' => 'Failed to add menu. ' . $e->getMessage(),
                    'title' => 'Error',
                ]);
            }
        }   

        public function deleteMenu(Request $request)
        {
            $user = Auth::user();
            $device = Agent::device();
            $platform = Agent::platform();
            $browser = Agent::browser();

            \DB::beginTransaction();

            try {
                // Ambil ID dari parameter permintaan
                $id = $request->input('id');
                \Log::info('Attempting to delete menu with ID: ' . $id);

                // Periksa apakah menu ada
                $menu = Menu::find($id);
                if (!$menu) {
                    throw new \Exception('Menu not found.');
                }

                // Simpan nama menu untuk log aktivitas
                $menuName = $menu->menu_name;

                // Hapus semua catatan akses menu terkait
                AccessMenu::where('menu_id', $id)->delete();
                \Log::info('Deleted access menu records for menu ID: ' . $id);

                // Dapatkan semua submenu terkait
                $subMenus = MenuSub::where('menu_id', $id)->get();
                $subMenuNames = [];  // Menyimpan nama submenu yang dihapus
                $subMenuChildNames = [];  // Menyimpan nama child submenu yang dihapus

                foreach ($subMenus as $subMenu) {
                    $subMenuId = $subMenu->id;
                    $subMenuNames[] = $subMenu->title;

                    // Hapus semua catatan akses submenu terkait
                    AccessSub::where('submenu_id', $subMenuId)->delete();
                    \Log::info('Deleted access sub menu records for submenu ID: ' . $subMenuId);

                    // Dapatkan semua submenu anak terkait
                    $subMenuChildren = MenuSubChild::where('id_submenu', $subMenuId)->get();

                    foreach ($subMenuChildren as $subMenuChild) {
                        $subMenuChildId = $subMenuChild->id;
                        $subMenuChildNames[] = $subMenuChild->title;

                        // Hapus semua catatan akses submenu anak terkait
                        AccessSubChild::where('childsubmenu_id', $subMenuChildId)->delete();
                        \Log::info('Deleted access sub child records for sub menu child ID: ' . $subMenuChildId);

                        // Hapus submenu anak
                        $subMenuChild->delete();
                        \Log::info('Deleted sub menu child with ID: ' . $subMenuChildId);
                    }

                    // Hapus submenu
                    $subMenu->delete();
                    \Log::info('Deleted submenu with ID: ' . $subMenuId);
                }

                // Hapus menu dengan ID yang ditentukan
                $menu->delete();
                \Log::info('Deleted menu with ID: ' . $id);

                // Menambahkan aktivitas admin dengan penjelasan yang lebih rinci
                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Hapus Menu: ' . $menuName,
                    'ip_address' => $request->ip(),
                    'description' => 'Menu "' . $menuName . '" beserta submenu "' . implode(', ', $subMenuNames) . '" dan child submenu "' . implode(', ', $subMenuChildNames) . '" berhasil dihapus.',
                    'device_info' => "$device $platform $browser",
                ]);

                $adminActivity->save();

                // Commit transaksi
                \DB::commit();

                return redirect()->route('admin.menus.menulist')->with([
                    'success' => 'Menu dan submenu beserta child submenu telah berhasil dihapus.',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                // Rollback transaksi
                \DB::rollBack();

                $errorMessage = 'Failed to delete menu and associated records. ' . $e->getMessage();
                \Log::error($errorMessage);

                return redirect()->route('admin.menus.menulist')->with([
                    'error' => $errorMessage,
                    'title' => 'Error',
                ]);
            }
        }

        public function editMenu(Request $request)
        {
            // Validasi input dari form
            $request->validate([
                'menu_id' => 'required|exists:menus,id', // Pastikan ID ada di database
                'menu_name' => 'required|string|max:255', // Pastikan menu_name valid
            ]);

            $user = Auth::user();
            $device = Agent::device();
            $platform = Agent::platform();
            $browser = Agent::browser();

            // Ambil data dari form
            $menuId = $request->input('menu_id');
            $menuName = $request->input('menu_name');

            // Cari menu berdasarkan ID
            $menu = Menu::find($menuId);

            if ($menu) {
                // Jika menu ditemukan, update menu_name
                $menu->menu_name = $menuName;
                $menu->save();  // Simpan perubahan

                // Mencatat aktivitas admin
                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Update Menu '. $menuName,
                    'ip_address' => $request->ip(),
                    'description' => 'Menu ' . $menuName .' berhasil diperbarui',
                    'device_info' => "$device $platform $browser",
                ]);

                $adminActivity->save();

                // Menyimpan pesan sukses
                return redirect()->route('admin.menus.menulist')->with([
                    'success' => 'Menu berhasil diperbarui',
                    'title' => 'Berhasil',
                ]);
                
            } else {
                // Jika menu tidak ditemukan, beri respon gagal
                return back()->with([
                    'error' => 'Menu tidak ditemukan!',
                    'title' => 'Gagal',
                ]);
            }
        }

        public function getDataMenu()
        {
            $menus = Menu::all();
            
            return DataTables::of($menus)
                ->addColumn('no', function () {
                    static $counter = 0;
                    $counter++;
                    return $counter;
                })
                ->addColumn('title', function ($menu) {
                    return $menu->menu_name;
                })
                ->addColumn('submenu', function ($menu) {
                    // Mengambil jumlah submenu terkait dengan menu ini
                    $submenuCount = MenuSub::where('menu_id', $menu->id)->count();
                    return '#' . $submenuCount;
                })
                ->addColumn('order', function ($menu) use ($menus) {
                    // Menghitung ulang nomor urut berdasarkan urutan yang sesuai dalam kolom 'order'
                    $index = $menu->order;
                    
                    // Mengembalikan nomor urut yang dihitung ulang beserta icon panah
                    $arrowUp = '<a href="#" onclick="moveItem(\'' . $menu->id . '\', \'up\', event)" class="text-body"><i class="fas fa-arrow-up"></i></a>';
                    $arrowDown = '<a href="#" onclick="moveItem(\'' . $menu->id . '\', \'down\', event)" class="text-body"><i class="fas fa-arrow-down"></i></a>';
                    
                    return '#' . ($index) . '  | ' . $arrowUp . ' ' . $arrowDown;
                })              
                ->addColumn('is_active', function ($menu) {
                    // Menyesuaikan badge is_active berdasarkan status menu
                    if ($menu->status == 1) {
                        return '<div class="text-center"><span class="badge bg-label-primary">Active</span></div>';
                    } else {
                        return '<div class="text-center"><span class="badge bg-label-danger">Inactive</span></div>';
                    }
                })
                ->addColumn('action', function ($menu) {
                    $id = $menu->id;
                    $menu_name = $menu->menu_name;
                    $editModalTrigger = '<a href="#" class="text-body edit-menu-btn" onclick="openEditMenuModal(' . 
                                        $id . ', \'' . $menu->menu_name . '\')">' . 
                                        '<i class="bx bxs-message-square-edit mx-1"></i>' . 
                                        '</a>';

                    $deleteConfirmation = '<a href="#" class="text-body" onclick="showDeleteConfirmation(\'' . '/delete/menu?id=' . $id . '\', \'' . 'Hapus Menu: ' . $menu_name . ' ?\')">' .
                                            '<i class="bx bx-trash"></i>' .
                                            '</a>';
                
                    return '<div class="d-flex align-items-center">' .
                            $editModalTrigger .
                            $deleteConfirmation .
                            '</div>';
                })
                ->rawColumns(['is_active', 'order', 'action'])
                ->make(true);
        }
    //Menu

    //submenu
        public function showsubMenu(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::with('details')->find($id); 
            $role                   = Role::where('id', $user->role_id)->first();
            $menus                  = Menu::all();
            $menuSubs               = MenuSub::all();
            $menuSubChildren        = MenuSubChild::all();
            $roleList               = Role::all();

            $data = [
                'title'             => 'Menus',
                'subtitle'          => 'Submenu List',
                'users'             => $user,
                'sidebar'           => $accessMenus,
                   'role'                      => $role,  
                'menus'             => $menus,
                'menuSubs'          => $menuSubs,
                'menuSubChildren'   => $menuSubChildren,
                'roleList'          => $roleList,
            ];
            
            return view('Konten.Menu.submenuList', $data);
        }         

        public function addSubmenu(Request $request)
        {
            $user       = Auth::user();
            $device     = Agent::device();
            $platform   = Agent::platform();
            $browser    = Agent::browser();

            try {
                // Validasi data permintaan untuk submenu
                $request->validate([
                    'submenu_name' => 'required|string|max:255',
                    'menu_id' => 'required|exists:menus,id', // Pastikan menu yang dipilih ada
                    'url' => 'required|string',
                    'icon' => 'required|string',
                ]);

                // Ambil menu_id dari permintaan
                $menuId = $request->input('menu_id');

                // Hitung jumlah submenu yang ada untuk menu_id tertentu
                $order = MenuSub::where('menu_id', $menuId)->count() + 1;

                // Buat submenu baru
                $submenu = new MenuSub([
                    'menu_id' => $menuId,
                    'title' => $request->input('submenu_name'),
                    'order' => $order,
                    'url' => $request->input('url'),
                    'icon' => $request->input('icon'),
                    'itemsub' => $request->has('itemsub') ? 1 : 0,
                    'is_active' => $request->has('status') ? 1 : 0, // Pastikan menggunakan nama kolom yang benar
                ]);

                // Simpan submenu
                $submenu->save();

                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Tambah Submenu',
                    'ip_address' => $request->ip(),
                    'description' => 'Menu ' . $request->input('submenu_name') .  ' berhasil ditambah',
                    'device_info' => "$device $platform $browser",
                ]);
                
                $adminActivity->save();

                // Buat catatan akses submenu baru
                $accessSub = new AccessSub([
                    'role_id' => 1, // Misalnya, role_id 1 untuk admin
                    'submenu_id' => $submenu->id,
                ]);

                // Simpan catatan akses submenu
                $accessSub->save();

                // Flash pesan sukses ke session
                return redirect()->route('admin.menus.submenulist')->with([
                    'success' => 'Submenu added successfully',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                // Flash pesan error ke session
                return redirect()->route('admin.menus.submenulist')->with([
                    'error' => 'Failed to add submenu. ' . $e->getMessage(),
                    'title' => 'Error',
                ]);
            }
        }

        public function editSubmenu(Request $request)
        {
            $user = Auth::user();
            $device = Agent::device();
            $platform = Agent::platform();
            $browser = Agent::browser();

            try {
                // Validasi data yang diterima dari formulir
                $validatedData = $request->validate([
                    'title' => 'nullable|string', 
                    'url' => 'nullable|string',
                    'icon' => 'nullable|string',
                    'itemsub' => 'nullable',  // Checkbox untuk itemsub harus true atau false
                    'is_active' => 'nullable', // pastikan is_active hanya true atau false
                    'submenu_id' => 'nullable|numeric', // Pastikan ID submenu valid
                ]);

                // Peroleh data dari formulir
                $title = $request->input('title');           
                $url = $request->input('url');               
                $icon = $request->input('icon');             

                // Menentukan nilai untuk itemsub dan is_active
                $itemsub = $request->has('itemsub') ? true : false; // Set default false jika tidak dicentang
                $is_active = $request->has('is_active') ? true : false; // Set default false jika tidak dicentang
                
                $id = $request->input('submenu_id');         

                // Lakukan operasi yang diperlukan untuk mengedit submenu
                $submenu = MenuSub::find($id);  

                // Pastikan data ditemukan
                if (!$submenu) {
                    throw new \Exception('Submenu tidak ditemukan');
                }

                // Update data submenu
                $submenu->title = $title;
                $submenu->url = $url;
                $submenu->icon = $icon;
                $submenu->itemsub = $itemsub;
                $submenu->is_active = $is_active;
                $submenu->save();    // Simpan perubahan ke database

                // Menyimpan aktivitas admin
                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Edit Submenu',
                    'ip_address' => $request->ip(),
                    'description' => "Submenu dengan ID {$submenu->id} telah diperbarui.",
                    'device_info' => "$device $platform $browser",
                ]);

                $adminActivity->save();

                // Redirect dengan response sukses
                return redirect()->route('admin.menus.submenulist')->with([          
                    'success' => 'Submenu berhasil dirubah',
                    'title' => 'Success',
                ]);
            } catch (ValidationException $e) {
                // Menangani error validasi
                return redirect()->back()->with([
                    'error' => 'Validation Error: ' . implode(', ', $e->errors()),
                    'title' => 'Error',
                ]);
            } catch (\Exception $e) {
                // Tangani kesalahan lain
                return redirect()->route('admin.menus.submenulist')->with([
                    'error' => 'Failed to edit submenu. ' . $e->getMessage(),
                    'title' => 'Error',
                ]);
            }
        }



        public function deleteSubmenu(Request $request)
        {
            \DB::beginTransaction();

            try {
                // Ambil ID submenu dari parameter query
                $subMenuId = $request->input('id');
                \Log::info('Attempting to delete submenu with ID: ' . $subMenuId);

                // Periksa apakah submenu ada
                $submenu = MenuSub::find($subMenuId);
                if (!$submenu) {
                    throw new \Exception('Submenu not found.');
                }

                // Hapus semua catatan akses submenu terkait
                AccessSub::where('submenu_id', $subMenuId)->delete();
                \Log::info('Deleted access submenu records for submenu ID: ' . $subMenuId);

                // Dapatkan semua submenu anak terkait
                $subMenuChildren = MenuSubChild::where('id_submenu', $subMenuId)->get();

                foreach ($subMenuChildren as $subMenuChild) {
                    $subMenuChildId = $subMenuChild->id;

                    // Hapus submenu anak
                    $subMenuChild->delete();
                    \Log::info('Deleted submenu child with ID: ' . $subMenuChildId);
                }

                // Hapus submenu
                $submenu->delete();
                \Log::info('Deleted submenu with ID: ' . $subMenuId);

                // Commit transaksi
                \DB::commit();

                // Flash pesan sukses ke session
                return redirect()->route('admin.menus.submenulist')->with([
                    'success' => 'Submenu and associated child menus deleted successfully',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                // Rollback transaksi
                \DB::rollBack();

                // Log dan flash pesan error ke session
                $errorMessage = 'Failed to delete submenu. ' . $e->getMessage();
                \Log::error($errorMessage);

                return redirect()->route('admin.menus.submenulist')->with([
                    'error' => $errorMessage,
                    'title' => 'Error',
                ]);
            }
        }

        public function getDatasubMenu()
        {
            $menuSubs = MenuSub::with('menu')->orderBy('menu_id')->orderBy('order')->get();

            // Generate unique colors for each menu_id
            $usedColors = [];
            $uniqueMenuIds = $menuSubs->pluck('menu_id')->unique();
            foreach ($uniqueMenuIds as $menuId) {
                $usedColors[$menuId] = $this->generateSimilarColor($usedColors);
            }

            return DataTables::of($menuSubs)
                ->addColumn('no', function ($menuSub) {
                    static $counter = 0;
                    return ++$counter;
                })
                ->addColumn('Submenu', function ($menuSub) {
                    return '<i class="' . $menuSub->icon . '"></i> ' . $menuSub->title;
                })
                ->addColumn('Menu', function ($menuSub) {
                    return $menuSub->menu ? $menuSub->menu->menu_name : 'No Menu';
                })
                ->addColumn('order', function ($menuSub) {
                    $order = '#' . $menuSub->order;
                    $arrowUp = '<a href="#" onclick="moveItem(\'' . $menuSub->id . '\', \'up\', event)" class="text-body"><i class="fas fa-arrow-up"></i></a>';
                    $arrowDown = '<a href="#" onclick="moveItem(\'' . $menuSub->id . '\', \'down\', event)" class="text-body"><i class="fas fa-arrow-down"></i></a>';

                    return $order . ' | ' . $arrowUp . ' ' . $arrowDown;
                })
                ->addColumn('url', function ($menuSub) {
                    return $menuSub->url;
                })
                ->addColumn('dropdown', function ($menuSub) {
                    return '<div class="text-center"><span class="badge bg-label-' . 
                        ($menuSub->itemsub ? 'primary">True' : 'danger">False') . 
                        '</span></div>';
                })
                ->addColumn('status', function ($menuSub) {
                    return '<div class="text-center"><span class="badge bg-label-' . 
                        ($menuSub->is_active ? 'success">Active' : 'danger">Inactive') . 
                        '</span></div>';
                })
                ->addColumn('action', function ($menuSub) {
                    $id = $menuSub->id;
                    $menuSubName        =   e($menuSub->title); // Escape untuk keamanan XSS
                    $editButton = '<a href="#" class="text-body" onclick="handleEdit(' . $id . ', \'' . $menuSub->title . '\', \'' . $menuSub->url . '\', \'' . $menuSub->itemsub . '\', \'' . $menuSub->icon . '\', \'' . $menuSub->is_active . '\')">
                    <i class="bx bxs-message-square-edit mx-1"></i></a>';

                    $deleteConfirmation =   '<a href="#" class="text-body" onclick="showDeleteConfirmation(\'' . '/delete/submenu?id=' . $id . '\', \'' . 'Hapus Submenu: ' . $menuSubName . ' ?\')">' .
                                            '<i class="bx bx-trash"></i>' .
                                            '</a>';

                    return '<div class="d-flex align-items-center">' . $editButton . $deleteConfirmation . '</div>';
                })
                ->setRowAttr([
                    'style' => function ($menuSub) use ($usedColors) {
                        return 'background-color: ' . $usedColors[$menuSub->menu_id] . ';';
                    },
                ])
                ->rawColumns(['no', 'Submenu', 'Menu', 'dropdown', 'status', 'order', 'action'])
                ->make(true);
        }
    //submenu

    //ChildSubmenu
        public function showchildMenu(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::with('details')->find($id); 
            $role                   = Role::where('id', $user->role_id)->first();
            $menus                  = Menu::all();
            $menuSubs               = MenuSub::all();
            $menuSubChildren        = MenuSubChild::all();
            $roleList               = Role::all();

            $data = [
                'title'             => 'Menus',
                'subtitle'          => 'Child Menu List',
                'users'             => $user,
                'sidebar'           => $accessMenus,
                'role'                      => $role,  
                'menus'             => $menus,
                'menuSubs'          => $menuSubs,
                'menuSubChildren'   => $menuSubChildren,
                'roleList'          => $roleList,
            ];

            return view('Konten.Menu.childmenuList', $data);
        }
        

        public function addChildSubmenu(Request $request)
        {
            \DB::beginTransaction(); // Start the database transaction

            try {
                // Validate the request data for child submenu
                $request->validate([
                    'childsubmenu_name' => 'required|string|max:255',
                    'submenu_id' => 'required|exists:menu_subs,id', // Validate if the selected submenu exists
                    'url' => 'required|string',
                ]);
               
                $submenuId              = $request->input('submenu_id');
                $order                  = MenuSubChild::where('id_submenu', $submenuId)->count() + 1;
                $user                   = Auth::user();
                $device                 = Agent::device();
                $platform               = Agent::platform();
                $browser                = Agent::browser();

                $childsubmenu = new MenuSubChild([
                    'id_submenu'    => $submenuId,
                    'title'         => $request->input('childsubmenu_name'),
                    'order'         => $order,
                    'url'           => $request->input('url'),
                    'is_active'     => $request->has('childSubmenuStatus') ? 1 : 0,
                ]);

                $childsubmenu->save();

                $adminActivity = new UserActivity([
                    'user_id'       => $user->id,
                    'activity'      => 'Tambah Child Menu',
                    'ip_address'    => $request->ip(),
                    'description'   => 'Child Menu ' . $request->input('childsubmenu_name') .  ' berhasil ditambah',
                    'device_info'   => "$device $platform $browser",
                ]);
                
                $adminActivity->save();

                // Create a new access submenu child record
                $accessSubChild = new AccessSubChild([
                    'role_id'           => 1, 
                    'childsubmenu_id' => $childsubmenu->id,
                ]);

                // Save the access submenu child record
                $accessSubChild->save();

                \DB::commit(); // Commit the transaction if all operations are successful

                // Flash success response to the session
                return redirect()->route('admin.menus.childmenulist')->with([
                    'success' => 'Child Submenu added successfully',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                \DB::rollBack(); // Rollback the transaction if any error occurs

                // Flash error response to the session
                return redirect()->route('admin.menus.childmenulist')->with([
                    'error' => 'Failed to add Child Submenu. ' . $e->getMessage(),
                    'title' => 'Error',
                ]);
            }
        }

        public function deleteChildSubMenu(Request $request)
        {
            $user       = Auth::user();
            $device     = Agent::device();
            $platform   = Agent::platform();
            $browser    = Agent::browser();

            $subMenuChildId = $request->input('id');

            try {
                // Ambil data submenu anak yang akan dihapus
                $subMenuChild = MenuSubChild::find($subMenuChildId);

                // Pastikan submenu anak ditemukan sebelum melanjutkan
                if (!$subMenuChild) {
                    throw new \Exception('Sub menu child not found');
                }

                // Hapus semua catatan akses submenu anak terkait
                AccessSubChild::where('childsubmenu_id', $subMenuChildId)->delete();                

                // Hapus submenu anak
                $subMenuChild->delete();

                // Membuat aktivitas admin dengan title dari submenu anak yang dihapus
                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Hapus Child Menu',
                    'ip_address' => $request->ip(),
                    'description' => 'Child Menu ' . $subMenuChild->title . ' berhasil dihapus',
                    'device_info' => "$device $platform $browser",
                ]);

                $adminActivity->save();

                // Flash pesan sukses ke session
                return redirect()->route('admin.menus.childmenulist')->with([
                    'success' => 'Sub menu child successfully deleted!',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                // Log error jika terjadi kesalahan
                $errorMessage = 'Error deleting sub menu child: ' . $e->getMessage();
                Log::error($errorMessage);

                // Flash pesan error ke session
                return redirect()->route('admin.menus.childmenulist')->with([
                    'error' => 'Failed to delete sub menu child. ' . $e->getMessage(),
                    'title' => 'Error',
                ]);
            }
        }

        public function getDataChildMenu()
        {
            $childmenuSubs = MenuSubChild::with('menuSub')->orderBy('id_submenu')->orderBy('order')->get();
        
            // Generate unique colors for each id_submenu
            $usedColors = [];
            $uniqueMenuIds = $childmenuSubs->pluck('id_submenu')->unique();
            foreach ($uniqueMenuIds as $menuId) {
                $usedColors[$menuId] = $this->generateSimilarColor($usedColors);
            }
        
            return DataTables::of($childmenuSubs)
                ->addColumn('no', function ($childmenuSub) {
                    static $counter = 0;
                    return ++$counter;
                })
                ->addColumn('title', function ($childmenuSub) {
                    return $childmenuSub->title;
                })
                ->addColumn('submenu', function ($childmenuSub) {
                    return $childmenuSub->menuSub ? $childmenuSub->menuSub->title : 'No SubMenu';
                })
                ->addColumn('order', function ($childmenuSub) {
                    $order = '#' . $childmenuSub->order;
                    $arrowUp = '<a href="#" onclick="moveItem(\'' . $childmenuSub->id . '\', \'up\', event)" class="text-body"><i class="fas fa-arrow-up"></i></a>';
                    $arrowDown = '<a href="#" onclick="moveItem(\'' . $childmenuSub->id . '\', \'down\', event)" class="text-body"><i class="fas fa-arrow-down"></i></a>';
        
                    return $order . ' | ' . $arrowUp . ' ' . $arrowDown;
                })
                ->addColumn('url', function ($childmenuSub) {
                    return '/' . $childmenuSub->url;
                })
                ->addColumn('status', function ($childmenuSub) {
                    $badgeClass = $childmenuSub->is_active ? 'success' : 'danger';
                    $badgeText = $childmenuSub->is_active ? 'Active' : 'Inactive';
                    return '<div class="text-center"><span class="badge bg-label-' . $badgeClass . '">' . $badgeText . '</span></div>';
                })
                ->addColumn('action', function ($childmenuSub) {
                    $id = $childmenuSub->id;
                    $childmenuSubName = e($childmenuSub->title); // Escape untuk keamanan XSS
                    $editModalTrigger = '<button type="button" class="btn btn-warning btn-sm edit-childmenu-btn" id="editChildMenuBtn_' . $id . '" data-id="' . $id . '" data-title="' . $childmenuSubName . '" data-url="' . $childmenuSub->url . '" style="border: none; background: transparent; padding: 0;">
                            <i class="bx bxs-message-square-edit"></i>
                        </button>';

                    $deleteConfirmation = '<a href="#" class="text-body" onclick="showDeleteConfirmation(\'' . '/delete/childsubmenu?id=' . $id . '\', \'' . 'Hapus Child Submenu: ' . $childmenuSubName . ' ?\')">' .
                        '<i class="bx bx-trash"></i>' .
                        '</a>';
        
                    return '<div class="d-flex align-items-center">' . $editModalTrigger . $deleteConfirmation . '</div>';
                })
                ->setRowAttr([
                    'style' => function ($childmenuSub) use ($usedColors) {
                        return 'background-color: ' . $usedColors[$childmenuSub->id_submenu] . ';';
                    },
                ])
                ->rawColumns(['no', 'status', 'order', 'action'])
                ->make(true);
        }
    //ChildSubmenu

    //Roles
        public function showRoleList(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::with('details')->find($id); 
            $role                   = Role::where('id', $user->role_id)->first();
            $menus                  = Menu::all();
            $menuSubs               = MenuSub::all();
            $menuSubChildren        = MenuSubChild::all();
            $roleList               = Role::all();

            $data = [
                'title'             => 'Users',
                'subtitle'          => 'Role List',
                'users'             => $user,
                'sidebar'           => $accessMenus,
                'role'                      => $role,  
                'menus'             => $menus,
                'menuSubs'          => $menuSubs,
                'menuSubChildren'   => $menuSubChildren,
                'roleList'          => $roleList,
            ];

            return view('Konten.Menu.roleList', $data);
        }

        public function showRoleAccess(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::with('details')->find($id);             
            $role                   = Role::where('id', $user->role_id)->first();
            $allUser                = User::all();
            $allRole                = Role::all();
            $allMenu                = Menu::all();
            $allMenuSub             = MenuSub::orderBy('menu_id')->get();
            $allChildSub            = MenuSubChild::orderBy('id_submenu')->get();

            $additionalData = [
                'title'                     => 'Users',
                'subtitle'                  => 'Access',
                'users'                     => $user,
                'sidebar'                   => $accessMenus,
                'role'                      => $role,  
                'allUser'                   => $allUser,
                'allRole'                   => $allRole,
                'allMenu'                   => $allMenu,
                'allMenuSub'                => $allMenuSub,
                'allChildSub'               => $allChildSub,
                
                   
            ];
            
            return view('Konten/User/adminUsersAccess', $additionalData);
        }

        public function changeAccess(Request $request)
        {
            try {
                // Ambil data dari permintaan
                $roleId = $request->input('roleId');
                $menuId = $request->input('menuId');
                $type = $request->input('type');
        
                // Cari nama peran berdasarkan ID
                $role = Role::find($roleId);
                
                if (!$role) {
                    return response()->json([
                        'error' => 'Role not found'
                    ], 404);
                }
                $roleName = $role->name;
                
                if ($type == 'menu') {
                    $menu = Menu::find($menuId);
                    if (!$menu) {
                        return response()->json([
                            'error' => 'Menu not found'
                        ], 404);
                    }
                    $menuName = $menu->menu_name;
        
                    $existingAccess = AccessMenu::where('role_id', $roleId)->where('menu_id', $menuId)->first();
        
                    $response = '';
        
                    if ($existingAccess) {
                        // Jika akses menu sudah ada, hapus
                        $existingAccess->delete();
                        $response = 'delete';
                    } else {
                        // Jika akses menu belum ada, tambahkan
                        $newAccess = new AccessMenu();
                        $newAccess->role_id = $roleId;
                        $newAccess->menu_id = $menuId;
                        $newAccess->save();
                        $response = 'adding';
                    }
        
                    return response()->json([
                        'response' => $response,
                        'roleName' => $roleName,
                        'menuName' => $menuName
                    ]);
                } elseif ($type === 'submenu') {
                    $submenu = MenuSub::find($menuId);
                    if (!$submenu) {
                        return response()->json([
                            'error' => 'Submenu not found'
                        ], 404);
                    }
                    $submenuName = $submenu->title;
        
                    // Cek apakah akses submenu sudah ada dalam database
                    $existingAccess = AccessSub::where('role_id', $roleId)->where('submenu_id', $menuId)->first();
        
                    $response = '';
        
                    if ($existingAccess) {
                        // Jika akses submenu sudah ada, hapus
                        $existingAccess->delete();
                        $response = 'delete';
                    } else {
                        // Jika akses submenu belum ada, tambahkan
                        $newAccess = new AccessSub();
                        $newAccess->role_id = $roleId;
                        $newAccess->submenu_id = $menuId;
                        $newAccess->save();
                        $response = 'adding';
                    }
        
                    return response()->json([
                        'response' => $response,
                        'roleName' => $roleName,
                        'menuName' => $submenuName
                    ]);
                } elseif ($type === 'childsubmenu') {
                    $childSub = MenuSubChild::find($menuId);
                    if (!$childSub) {
                        return response()->json([
                            'error' => 'Child Submenu not found'
                        ], 404);
                    }
                    $childSubName = $childSub->title;
        
                    $existingAccess = AccessSubChild::where('role_id', $roleId)->where('childsubmenu_id', $menuId)->first();
        
                    $response = '';
        
                    if ($existingAccess) {
                        // Jika akses child submenu sudah ada, hapus
                        $existingAccess->delete();
                        $response = 'delete';
                    } else {
                        // Jika akses child submenu belum ada, tambahkan
                        $newAccess = new AccessSubChild();
                        $newAccess->role_id = $roleId;
                        $newAccess->childsubmenu_id = $menuId;
                        $newAccess->save();
                        $response = 'adding';
                    }
        
                    return response()->json([
                        'response' => $response,
                        'roleName' => $roleName,
                        'menuName' => $childSubName
                    ]);
                } else {
                    return response()->json([
                        'error' => 'Invalid access type'
                    ], 400);
                }
            } catch (\Exception $e) {
                // Menangani error lain
                return response()->json([
                    'error' => 'Something went wrong: ' . $e->getMessage()
                ], 500);
            }
        }

        public function addRole(Request $request)
        {
            $request->validate([
                'role_name' => 'required|string|max:255',
            ]);

            try {
                Role::create([
                    'name' => $request->role_name,
                ]);

                return redirect()->route('admin.users.roles')->with([
                    'success' => 'Role added successfully',
                    'title' => 'Success',
                ]);
            } catch (\Exception $e) {
                return redirect()->route('admin.users.roles')->with([
                    'error' => 'An error occurred while adding the role.',
                    'title' => 'Failed',
                ]);
            }
        }

        public function deleteRole(Request $request)
        {
            // Validasi input
            $request->validate([
                'id' => 'required|exists:roles,id',
            ]);

            // Temukan role berdasarkan ID dan hapus
            $role = Role::find($request->id);
            $role->delete();

            // Redirect kembali dengan response
            return redirect()->back()->with([
                'response' => [
                    'success' => true,
                    'title' => 'Success',
                    'message' => 'Role deleted successfully',
                ],
            ]);
        }

        public function getDataRoleList(Request $request)
        {
            if ($request->ajax()) {
                $data = Role::all();
                return Datatables::of($data)
                    
                    ->addColumn('no', function ($data) {
                        static $counter = 0;
                        $counter++;
                        return $counter;
                    })
                    ->addColumn('action', function($row){
                        $id = $row->id;
                        $roleName = $row->name;

                        $editIcon = '<a href="#" class="text-body edit-role-btn" data-toggle="modal" data-target="#editRole_' . $id . '">' .
                                    '<i class="bx bxs-message-square-edit mx-1"></i>' .
                                    '</a>';
                        $deleteIcon = '<a href="#" class="text-body" onclick="showDeleteConfirmation(\'/delete/role?id=' . $id . '\', \'Hapus Role: ' . $roleName . ' ?\')">' .
                                    '<i class="bx bx-trash"></i>' .
                                    '</a>';

                        return $editIcon . $deleteIcon;
                    })
                    ->rawColumns(['action'])
                    ->make(true);
            }
        }    
    //Roles

    //Admin User List
        public function showUserAdminIndex(Request $request)
        {
            $accessMenus            = $request->get('accessMenus');
            $id                     = $request->session()->get('user_id');
            $user                   = User::with('details')->find($id); 
            $role                   = Role::where('id', $user->role_id)->first();           
            $userAll                = User::all();

            $additionalData = [
                'title'                     => 'Users',
                'subtitle'                  => 'List',
                'sidebar'                   => $accessMenus,
                'userall'                   => $userAll,
                'users'                     => $user,
                'role'                      => $role,                                   
            ];
            
            return view('Konten/User/adminUsers', $additionalData);
        }   

        public function addUsers(Request $request)
        {
            $user       = Auth::user();
            $device     = Agent::device();
            $platform   = Agent::platform();
            $browser    = Agent::browser();
            
            DB::beginTransaction();

            try {
                // Validator untuk data yang diterima dari form
                $validator = Validator::make($request->all(), [
                    'name'          => 'required|string|max:255',
                    'email'         => 'required|email|max:255|unique:users',
                    'username'      => 'required|string|max:255|unique:users',
                    'password'      => 'required|string|min:6|max:255', // Validasi password
                    'role'          => 'required|string|max:255',
                    'jabatan'       => 'required',
                    'wa'            => 'nullable|string|max:255',
                    'address'       => 'nullable|string|max:255',
                    'salary'        => 'nullable|string',
                    'date_of_birth' => 'nullable|date',
                    'status'        => 'required',
                    'rekening'      => 'nullable|string',
                    'token'         => 'required',
                    'image'         => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                ]);

                // Jika validasi gagal, kembalikan pesan error
                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator)->withInput();
                }

                // Manipulasi data jika diperlukan sebelum disimpan ke database
                $data = $request->all();
                
                // Cek apakah password ada, jika tidak ada setel ke default '123456'
                if (empty($data['password'])) {
                    $data['password'] = '123456';  // Default password
                }

                // Hash password sebelum menyimpannya
                $data['password'] = bcrypt($data['password']);

                // Set default values for fields that are not provided
                $data['salary'] = $data['salary'] ?? '0';  // Default 0 if salary is not provided
                $data['address'] = $data['address'] ?? 'Default Address';  // Default address if not provided
                $data['status'] = $data['status'] ?? '1';  // Default status as '1' (Active)
                $data['image'] = $data['image'] ?? 'default.webp';  // Default image if not uploaded
                $data['wa'] = $data['wa'] ?? '62';  // Default WA code if not provided

                // Modifikasi nilai 'wa' (WhatsApp)
                if (isset($data['wa'])) {
                    $wa = $data['wa'];

                    // Jika nomor dimulai dengan '08', biarkan tetap '08'
                    if (substr($wa, 0, 2) === '08') {
                        $data['wa'] = $wa;  // Tidak ada perubahan
                    }
                    // Jika nomor dimulai dengan '62', ubah menjadi '08'
                    elseif (substr($wa, 0, 2) === '62') {
                        $data['wa'] = '08' . substr($wa, 2);  // Mengubah '62' menjadi '08'
                    }
                    // Jika nomor dimulai dengan '8', ubah menjadi '08'
                    elseif (substr($wa, 0, 1) === '8') {
                        $data['wa'] = '08' . substr($wa, 1);  // Mengubah '8' menjadi '08'
                    }
                    // Jika nomor dimulai dengan selain '0', '8', atau '62', anggap sebagai invalid atau lakukan penyesuaian lainnya
                    else {
                        $data['wa'] = '08' . $wa;  // Asumsikan input yang tidak dikenali diawali dengan '08'
                    }
                }

                 if (isset($data['salary'])) {
                    $data['salary'] = $this->cleanNumericInput($data['salary']);
                }

                // Mengubah name menjadi fullname dan wa menjadi whatsapp
                $data['fullname'] = $data['name'];  // Menyimpan name sebagai fullname
                $data['whatsapp'] = $data['wa'];    // Menyimpan wa sebagai whatsapp

                // Menghapus nama field lama jika diperlukan
                unset($data['name']);  // Menghapus name dari array data
                unset($data['wa']);    // Menghapus wa dari array data

                // Cek apakah email sudah ada di tabel old_users
                $oldUser = OldUser::where('email', $request->email)->first();

                // Jika ada kecocokan email, ambil id dari old_users
                if ($oldUser) {
                    $data['old_id'] = $oldUser->id;  // Masukkan id dari old_users ke new user
                }

                // **Simpan gambar terlebih dahulu**
                if ($request->hasFile('image')) {
                    $image = $request->file('image');
                    
                    // Generate nama acak dengan panjang 10 karakter
                    $randomName = Str::random(10) . '.' . $image->getClientOriginalExtension();
                    
                    // Tentukan lokasi penyimpanan foto
                    $destinationPath = 'assets/img/staff'; // Lokasi yang diinginkan
                    
                    // Simpan foto di lokasi yang ditentukan
                    $image->move($destinationPath, $randomName);
                    
                    // Simpan nama file foto ke dalam array data
                    $data['image'] = $randomName;
                }

                // Menyimpan data ke tabel users
                $user = User::create($data);

                // Membuat detail user baru
                $userDetail = new UserDetail([
                    'user_id' => $user->id,
                    'birthdate' => $request->input('date_of_birth', '2000-01-01'), // Default birthdate
                    'address' => $data['address'],  // Default address
                    'image' => $user->image,
                ]);
                $userDetail->save();

                $adminActivity = new UserActivity([
                    'user_id' => $user->id,
                    'activity' => 'Tambah Karyawan', 
                    'ip_address' => $request->ip(),
                    'description' => 'Tambah Karyawan ' . $data['fullname'] . ' berhasil ditambah', 
                    'device_info' => "$device $platform $browser",
                ]);
                $adminActivity->save();

                DB::commit();

                // SweetAlert success message
                return redirect()->back()->with([
                    'response' => [
                        'success' => true,
                        'title' => 'Success',
                        'message' => 'User berhasil ditambahkan.',
                    ],
                ]);
            } catch (\Exception $e) {
                DB::rollback();

                $errorMessage = $e->getMessage();

                return redirect()->back()->withInput()->with([
                    'response' => [
                        'success' => false,
                        'title' => 'Error',
                        'message' => 'Terjadi kesalahan saat menambahkan user. Error: ' . $errorMessage,
                    ],
                ]);
            }
        }

        // public function getAllUser()
        // {
        //     $customers = User::all();

        //     $formattedCustomers = $customers->map(function ($customer) {
        //         // Mendapatkan nilai wa dari database
        //         $wa = $customer->whatsapp;
            
        //         // Jika nilai wa diawali dengan '08', hapus '0' dan tambahkan '+62'
        //         if (substr($wa, 0, 2) === '08') {
        //             $wa = '62' . substr($wa, 1);
        //         }
            
        //         // Jika nilai wa belum diawali dengan '+62' dan diawali dengan '8', tambahkan '+62'
        //         if (substr($wa, 0, 3) === '8') {
        //             $wa = '62' . $wa;
        //         }
                        
        //         $statusBadge = '';
        //         switch ($customer->status) {
        //             case 1:
        //                 $statusBadge = '<span class="badge bg-success">Karyawan Tetap</span>';
        //                 break;
        //             case 2:
        //                 $statusBadge = '<span class="badge bg-primary">Karyawan Harian</span>';
        //                 break;
        //             default:
        //                 $statusBadge = '<span class="badge bg-danger">Inactive</span>';
        //                 break;
        //         }
            
        //         return [
        //             'id'            => $customer->id,
        //             'fullname'          => $customer->fullname,
        //             'email'         => $customer->email,
        //             'username'      => $customer->username,
        //             'whatsapp'            => $wa,
        //             'status'        => $statusBadge, // Gunakan badge HTML sesuai dengan nilai status
        //             'created_at'    => $customer->created_at->format('Y-m-d H:i:s'), 
        //             'address'       => $customer->address,
        //             'role'          => $customer->role,
        //             'image'         => $customer->image,
        //             'address'       => $customer->address,
        //             'birth'         => $customer->date_of_birth,
        //         ];
        //     });
            

        //     return response()->json(['data' => $formattedCustomers]);
        // }

        public function getAllUser()
        {
            // 1. Ambil semua data user
            $customers = User::all();

            // 2. Buat urutan prioritas jabatan (gunakan huruf kecil untuk pencocokan yang aman)
            $jabatanPriority = [
                'direktur'              => 1,
                'supervisor percetakan' => 2,
                'supervisor production' => 3,
                'designer'              => 4,
                'kasir'                 => 5,
                'welder'                => 6,
                'driver'                => 7,
                'office support'        => 8,
                'stickerman'            => 9,
                'staff'                 => 10,
            ];

            // 3. Sorting Logika Bertingkat (Status -> Jabatan)
            $sortedCustomers = $customers->sort(function ($a, $b) use ($jabatanPriority) {
                
                // --- Urutan 1: Status ---
                // Asumsi: 1 = Tetap (Prioritas 1), 2 = Harian (Prioritas 2), Lainnya = Inactive (Prioritas 3)
                $statusA = ($a->status == 1) ? 1 : (($a->status == 2) ? 2 : 3);
                $statusB = ($b->status == 1) ? 1 : (($b->status == 2) ? 2 : 3);

                // Jika statusnya beda, urutkan berdasarkan status
                if ($statusA != $statusB) {
                    return $statusA <=> $statusB;
                }

                // --- Urutan 2: Jabatan ---
                // Jika statusnya SAMA, urutkan berdasarkan prioritas jabatan
                $jabatanA = strtolower($a->jabatan ?? '');
                $jabatanB = strtolower($b->jabatan ?? '');

                // Ambil nilai prioritas. Jika jabatannya kosong/tidak ada di daftar, kasih nilai 99 (taruh paling bawah)
                $priA = $jabatanPriority[$jabatanA] ?? 99;
                $priB = $jabatanPriority[$jabatanB] ?? 99;

                return $priA <=> $priB;

            })->values(); // Reset urutan index array agar JSON formatnya valid (0, 1, 2, dst)

            // 4. Formatting Data (Kode kamu yang sebelumnya)
            $formattedCustomers = $sortedCustomers->map(function ($customer) {
                // Logika WhatsApp
                $wa = $customer->whatsapp;
                if (substr($wa, 0, 2) === '08') {
                    $wa = '62' . substr($wa, 1);
                }
                if (substr($wa, 0, 3) === '8') {
                    $wa = '62' . $wa;
                }
                        
                // Logika Status Badge
                $statusBadge = '';
                switch ($customer->status) {
                    case 1:
                        $statusBadge = '<span class="badge bg-success">KARYAWAN TETAP</span>';
                        break;
                    case 2:
                        $statusBadge = '<span class="badge bg-primary">KARYAWAN HARIAN</span>';
                        break;
                    default:
                        $statusBadge = '<span class="badge bg-danger">INACTIVE</span>';
                        break;
                }

                return [
                    'id'         => $customer->id,
                    'fullname'   => $customer->fullname,
                    'email'      => $customer->email,
                    'username'   => $customer->username,
                    'whatsapp'   => $wa,
                    'status'     => $statusBadge,
                    'created_at' => $customer->created_at->format('Y-m-d'), 
                    'address'    => $customer->address ?? 'Belum ada alamat',
                    'image'      => $customer->image,
                    'salary'     => 'Rp ' . number_format($customer->salary ?? 0, 0, ',', '.'),
                    'rekening'   => $customer->rekening ?? 'Belum ada rekening',
                ];
            });

            return response()->json(['data' => $formattedCustomers]);
        }

        public function updateKaryawan(Request $request)
        {            
            // Mulai transaksi database
            DB::beginTransaction();
            
            try {
                // Validasi input jika diperlukan
                $validated = $request->validate([
                    'name' => 'required|string|max:255',
                    'email' => 'required|email|max:255',
                    'username' => 'required|string|max:255',
                    'wa' => 'nullable|string|max:255',
                    'status' => 'required|in:0,1,2',
                    'role' => 'nullable|exists:roles,id',
                    'jabatan' => 'nullable|string|max:255',
                    'rekening' => 'nullable|string|max:255',
                    'gaji' => 'nullable',
                    'date_of_birth' => 'nullable|date',
                    'created_at' => 'nullable|date',
                ]);
                
                // Temukan user berdasarkan ID
                $user = User::findOrFail($request->id);
                
                // Mencatat aktivitas admin
                $userAuth = Auth::user(); // Mendapatkan pengguna yang sedang login          
                $device                     = Agent::device();
                $platform                   = Agent::platform();
                $browser                    = Agent::browser();
                
                // Menyimpan aktivitas yang dilakukan
                $activityDescription = 'Detail Karyawan ';
                
                // Bersihkan gaji sebelum disimpan
                $salary = $this->cleanNumericInput($request->gaji);
             
                if ($request->has('name') && $request->name != $user->fullname) {
                    $activityDescription .= "Nama lengkap diubah menjadi " . $request->name . ". ";
                    $user->fullname = $request->name;
                }
                
                if ($request->has('email') && $request->email != $user->email) {
                    $activityDescription .= "Email diubah menjadi " . $request->email . ". ";
                    $user->email = $request->email;
                }
                
                if ($request->has('username') && $request->username != $user->username) {
                    $activityDescription .= "Username diubah menjadi " . $request->username . ". ";
                    $user->username = $request->username;
                }
                
                if ($request->has('wa') && $request->wa != $user->whatsapp) {
                    $activityDescription .= "WhatsApp diubah menjadi " . $request->wa . ". ";
                    $user->whatsapp = $request->wa;
                }
                
                if ($request->has('status') && $request->status != $user->status) {
                    $activityDescription .= "Status diubah menjadi " . $request->status . ". ";
                    $user->status = $request->status;
                }
                
                if ($request->has('role') && $request->role != $user->role_id) {
                    $activityDescription .= "Role diubah menjadi " . $request->role . ". ";
                    $user->role_id = $request->role;
                }
                
                if ($request->has('jabatan') && $request->jabatan != $user->jabatan) {
                    $activityDescription .= "Jabatan diubah menjadi " . $request->jabatan . ". ";
                    $user->jabatan = $request->jabatan;
                }
                
                if ($request->has('rekening') && $request->rekening != $user->rekening) {
                    $activityDescription .= "Rekening diubah menjadi " . $request->rekening . ". ";
                    $user->rekening = $request->rekening;
                }
                
                if ($request->has('gaji') && $salary != $user->salary) {
                    $activityDescription .= "Gaji diubah menjadi Rp. " . number_format($salary, 0, ',', '.') . ". ";
                    $user->salary = $salary;
                }
                
                if ($request->has('date_of_birth') && $request->date_of_birth != $user->date_of_birth) {
                    $activityDescription .= "Tanggal lahir diubah menjadi " . $request->date_of_birth . ". ";
                    $user->date_of_birth = $request->date_of_birth;
                }
                
                if ($request->has('created_at') && $request->created_at != $user->created_at->toDateString()) {
                    $activityDescription .= "Tanggal bergabung diubah menjadi " . $request->created_at . ". ";
                    $user->created_at = $request->created_at;
                }

                // Simpan perubahan data pengguna
                $user->save();

                // Simpan aktivitas admin ke dalam tabel UserActivity
                $adminActivity = new UserActivity([
                    'user_id'       => $userAuth->id,
                    'activity'      => 'Edit Karyawan',
                    'ip_address'    => $request->ip(),
                    'description'   => $activityDescription,
                    'device_info'   => "$device $platform $browser",
                ]);

                $adminActivity->save();

                // Commit transaksi setelah semua berhasil
                DB::commit();
                
                // Respons sukses
                $response = [
                    'success' => true,
                    'title' => 'Success',
                    'message' => 'Detail Karyawan ' . $user->fullname . ' berhasil diubah.',
                ];
                
                return redirect()->back()->with('response', $response);
            
            } catch (\Exception $e) {
                // Rollback transaksi jika terjadi error
                DB::rollBack();
                
                // Respons error
                $response = [
                    'success' => false,
                    'title' => 'Error',
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                ];
               return redirect()->back()->with('response', $response);
            }
        }
    //Admin User List

    //Move
        public function moveMenu(Request $request)
        {
            // Mendapatkan data menu berdasarkan ID yang dikirimkan
            $menu = Menu::findOrFail($request->menu_id);

            // Mendapatkan menu yang akan ditukar urutannya
            if ($request->direction === 'up') {
                $menuToSwhatsapppWith = Menu::where('order', '<', $menu->order)
                                    ->orderBy('order', 'desc')
                                    ->first();
            } elseif ($request->direction === 'down') {
                $menuToSwhatsapppWith = Menu::where('order', '>', $menu->order)
                                    ->orderBy('order', 'asc')
                                    ->first();
            }

            // Jika ada menu untuk ditukar urutannya
            if ($menuToSwhatsapppWith) {
                // Tukar urutan menu
                $tempOrder = $menu->order;
                $menu->order = $menuToSwhatsapppWith->order;
                $menuToSwhatsapppWith->order = $tempOrder;

                // Simpan perubahan urutan kedua menu
                $menu->save();
                $menuToSwhatsapppWith->save();

                return response()->json(['success' => true]);
            }

            // Jika tidak ada menu untuk ditukar urutannya
            return response()->json(['success' => false, 'message' => 'No menu to swhatsappp with.']);
        }

        public function moveSubmenu(Request $request)
        {
            $id = $request->input('id');
            $direction = $request->input('direction');

            // Find the submenu by ID
            $submenu = MenuSub::find($id);

            if (!$submenu) {
                return response()->json(['success' => false, 'message' => 'Submenu not found.'], 404);
            }

            $menuId = $submenu->menu_id;
            $currentOrder = $submenu->order;

            if ($direction == 'up') {
                // Find the submenu with the order just above the current submenu
                $previousSubmenu = MenuSub::where('menu_id', $menuId)
                    ->where('order', '<', $currentOrder)
                    ->orderBy('order', 'desc')
                    ->first();

                if ($previousSubmenu) {
                    // Swhatsappp the orders
                    $submenu->order = $previousSubmenu->order;
                    $previousSubmenu->order = $currentOrder;

                    $submenu->save();
                    $previousSubmenu->save();
                }
            } elseif ($direction == 'down') {
                // Find the submenu with the order just below the current submenu
                $nextSubmenu = MenuSub::where('menu_id', $menuId)
                    ->where('order', '>', $currentOrder)
                    ->orderBy('order', 'asc')
                    ->first();

                if ($nextSubmenu) {
                    // Swhatsappp the orders
                    $submenu->order = $nextSubmenu->order;
                    $nextSubmenu->order = $currentOrder;

                    $submenu->save();
                    $nextSubmenu->save();
                }
            }

            // Return a success response
            return response()->json(['success' => true]);
        }

        public function moveChildSubmenu(Request $request)
        {
            $id = $request->input('id');
            $direction = $request->input('direction');

            $childSubmenu = MenuSubChild::find($id);
            if (!$childSubmenu) {
                return response()->json(['success' => false, 'message' => 'Child submenu not found']);
            }

            $currentOrder = $childSubmenu->order;

            if ($direction == 'up') {
                $previousChildSubmenu = MenuSubChild::where('id_submenu', $childSubmenu->id_submenu)
                    ->where('order', '<', $currentOrder)
                    ->orderBy('order', 'desc')
                    ->first();

                if ($previousChildSubmenu) {
                    $childSubmenu->order = $previousChildSubmenu->order;
                    $previousChildSubmenu->order = $currentOrder;

                    $childSubmenu->save();
                    $previousChildSubmenu->save();
                }
            } elseif ($direction == 'down') {
                $nextChildSubmenu = MenuSubChild::where('id_submenu', $childSubmenu->id_submenu)
                    ->where('order', '>', $currentOrder)
                    ->orderBy('order', 'asc')
                    ->first();

                if ($nextChildSubmenu) {
                    $childSubmenu->order = $nextChildSubmenu->order;
                    $nextChildSubmenu->order = $currentOrder;

                    $childSubmenu->save();
                    $nextChildSubmenu->save();
                }
            }

            return response()->json(['success' => true]);
        }
    //!Move


    // Submenus
    // public function getAllSubmenus()
    // {
    //     try {
    //         $submenus = MenuSub::join('menus', 'menus.id', '=', 'menu_subs.menu_id')
    //             ->select('menu_subs.*', 'menus.menu_name')
    //             ->get();

    //         return response()->json(['data' => $submenus]);
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }

    // public function showSubmenusIndex(Request $request)
    // {    
    //     //Check Access
    //         $requestedUrl = $request->path();      
    //         $urlParts = explode('/', $requestedUrl);
    //         $urlPart = $urlParts[0]; // Ambil bagian pertama dari URL    
    //         $menuSub = MenuSub::where('url', $urlPart)->first();
            
    //         if ($menuSub) {
            
    //             $menuSubId = $menuSub->id;
    //             $userRole = session('user_role');
    //             $accessSub = AccessSub::where('role_id', $userRole)
    //                                 ->where('submenu_id', $menuSubId)
    //                                 ->first();
    //             if (!$accessSub) {
    //                 return redirect()->route('user.profile')->with([
    //                     'response' => [
    //                         'success' => false,
    //                         'title' => 'Eror',
    //                         'message' => 'Anda Tidak Memiliki Akses!',
    //                     ],
    //                 ]);
    //             }                  
    //         } else {
    //             return redirect()->route('user.profile')->with([
    //                 'response' => [
    //                     'success' => false,
    //                     'title' => 'Eror',
    //                     'message' => 'URL tidak ditemukan!',
    //                 ],
    //             ]);
    //         }
    //     //!Check Access

    //     // Check Subs Child Access
    //         $requestedUrl = $request->path();       
    //         $routes = Route::getRoutes();
    //         $matchedRouteName = null;
                    
    //         foreach ($routes as $route) {
    //             if ($route->uri() == $requestedUrl) {
    //                 // Jika cocok, simpan nama rute dan keluar dari loop
    //                 $matchedRouteName = $route->getName();
    //                 break;
    //             }
    //         }

    //         if ($matchedRouteName) {
    //         $url            = $matchedRouteName;
    //         $menuChildSub   = MenuSubChild::where('url', $url)->first();         
    //         $userRole       = session('user_role');
    //         $accChildSub    = AccessSubChild::where('role_id', $userRole)
    //                         ->where('childsubmenu_id', $menuChildSub->id)
    //                         ->first();

    //         if (!$accChildSub) {
    //             return redirect()->route('user.profile')->with([
    //                 'response' => [
    //                     'success' => false,
    //                     'title' => 'Eror',
    //                     'message' => 'Anda Tidak Memiliki Akses!',
    //                 ],
    //             ]);
    //         }       
    //         } else {
    //         return redirect()->route('user.profile')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Eror',
    //                 'message' => 'Anda Tidak Memiliki Akses!',
    //             ],
    //         ]);
    //         }
    //     //! Check Subs Child Access
        
    //     $user = Auth::user();
    //     if (!$user) {
          
    //         return redirect('/');
    //     }

    //     $menu           = Menu::all();
    //     $menusub        = MenuSub::all();
    //     $menuchild      = MenuSubChild::all();
    //     $role           = UserRole::all();
    //     $menuCount      = $menu->count();
    //     $menusubCount   = $menusub->count();
    //     $menuchildCount = $menuchild->count();
    //     $roleCount      = $role->count();

    //     $accessMenus    = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
    //     $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
    //     $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
    
    //     $menus          = Menu::whereIn('id', $accessMenus)->get();
    //     $subMenus       = MenuSub::whereIn('id', $accessSubmenus)->get();
    //     $childSubMenus  = MenuSubChild::whereIn('id', $accessChildren)->get();
    //     $roleData       = UserRole::where('id', $user->role)->first();
      
    //     $additionalData = [
    //         'title'                 => 'Submenu',
    //         'subtitle'              => 'List',
    //         'user'                  => $user,
    //         'role'                  => $roleData,
    //         'menus'                 => $menus,
    //         'subMenus'              => $subMenus,
    //         'childSubMenus'         => $childSubMenus,
    //         'menu'                  => $menu,
    //         'menusub'               => $menusub,
    //         'menuchild'             => $menuchild,
    //         'menuCount'             => $menuCount,
    //         'menusubCount'          => $menusubCount,
    //         'menuchildCount'        => $menuchildCount,
    //         'roleCount'             => $roleCount,
    //     ];   
    //     return view('Konten/Menu/menu-submenu', $additionalData);
    // }

    // public function addSubmenu(Request $request)
    // {
    //     try {
    //         // Validate the request data for submenu
    //         $request->validate([
    //             'submenu_name' => 'required|string|max:255',
    //             'menu_id' => 'required|exists:menus,id', // Validate if the selected menu exists
    //             'url' => 'required|string',
    //             'icon' => 'required|string',
    //         ]);

    //           // Fetch the last order value from the database and increment it
    //           $lastOrder = MenuSub::max('order');
    //           $order = $lastOrder + 1;
    
    //         // Create a new submenu
    //         $submenu = new MenuSub([
    //             'menu_id' => $request->input('menu_id'),
    //             'title' => $request->input('submenu_name'),
    //             'order' => $order,
    //             'url' => $request->input('url'),
    //             'icon' => $request->input('icon'),
    //             'itemsub' => $request->has('itemsub') ? 1 : 0,
    //             'status' => $request->has('status') ? 1 : 0,
    //         ]);
    
    //         // Save the submenu
    //         $submenu->save();

    //         $userMenu = new AccessSub([
    //             'role_id' => 1,
    //             'submenu_id' => $submenu->id, 
    //         ]);

    //         // Save the user_menu record
    //         $userMenu->save();
    
    //         // Flash success response to the session
    //         return redirect()->route('menu.submenu')->with([
    //             'response' => [
    //                 'success' => true,
    //                 'title' => 'Success',
    //                 'message' => 'Submenu added successfully',
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         // Flash error response to the session
    //         return redirect()->route('menu.submenu')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Error',
    //                 'message' => 'Failed to add submenu. ' . $e->getMessage(),
    //             ],
    //         ]);
    //     }
    // }

    // public function deleteSubmenu(Request $request)
    // {
    //     try {
    //         // Retrieve the ID from the query parameters
    //         $id = $request->input('id');
    
    //         // Delete the menu with the specified ID
    //         MenuSub::where('id', $id)->delete();
    
    //         // Delete the associated access menu records
    //         AccessSub::where('submenu_id', $id)->delete();
    
    //         $successMessage = 'Submenu Berhasil Dihapus';
    
    //         return redirect()->route('menu.submenu')->with([
    //             'response' => [
    //                 'success' => true,
    //                 'title' => 'Success',
    //                 'message' => $successMessage,
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         $errorMessage = 'Failed to delete menu and associated access menu records. ' . $e->getMessage();
    
    //         return redirect()->route('menu.submenu')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Error',
    //                 'message' => $errorMessage,
    //             ],
    //         ]);
    //     }
    // }
    


    

    // Child Submenus
    // public function getAllChildSubmenus()
    // {
    //     try {
    //         $childmenus = MenuSubChild::all();

    //         return response()->json(['data' => $childmenus]);
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }
    
    // public function showChildSubmenusIndex(Request $request)
    // {     
    //     //Check Access
    //         $requestedUrl = $request->path();      
    //         $urlParts = explode('/', $requestedUrl);
    //         $urlPart = $urlParts[0]; // Ambil bagian pertama dari URL    
    //         $menuSub = MenuSub::where('url', $urlPart)->first();
            
    //         if ($menuSub) {
            
    //             $menuSubId = $menuSub->id;
    //             $userRole = session('user_role');
    //             $accessSub = AccessSub::where('role_id', $userRole)
    //                                 ->where('submenu_id', $menuSubId)
    //                                 ->first();
    //             if (!$accessSub) {
    //                 return redirect()->route('user.profile')->with([
    //                     'response' => [
    //                         'success' => false,
    //                         'title' => 'Eror',
    //                         'message' => 'Anda Tidak Memiliki Akses!',
    //                     ],
    //                 ]);
    //             }                  
    //         } else {
    //             return redirect()->route('user.profile')->with([
    //                 'response' => [
    //                     'success' => false,
    //                     'title' => 'Eror',
    //                     'message' => 'URL tidak ditemukan!',
    //                 ],
    //             ]);
    //         }
    //     //!Check Access
    //     // Check Subs Child Access
    //         $requestedUrl = $request->path();       
    //         $routes = Route::getRoutes();
    //         $matchedRouteName = null;
                    
    //         foreach ($routes as $route) {
    //             if ($route->uri() == $requestedUrl) {
    //                 // Jika cocok, simpan nama rute dan keluar dari loop
    //                 $matchedRouteName = $route->getName();
    //                 break;
    //             }
    //         }

    //         if ($matchedRouteName) {
    //         $url            = $matchedRouteName;
    //         $menuChildSub   = MenuSubChild::where('url', $url)->first();         
    //         $userRole       = session('user_role');
    //         $accChildSub    = AccessSubChild::where('role_id', $userRole)
    //                         ->where('childsubmenu_id', $menuChildSub->id)
    //                         ->first();

    //         if (!$accChildSub) {
    //             return redirect()->route('user.profile')->with([
    //                 'response' => [
    //                     'success' => false,
    //                     'title' => 'Eror',
    //                     'message' => 'Anda Tidak Memiliki Akses!',
    //                 ],
    //             ]);
    //         }       
    //         } else {
    //         return redirect()->route('user.profile')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Eror',
    //                 'message' => 'Anda Tidak Memiliki Akses!',
    //             ],
    //         ]);
    //         }
    //     //! Check Subs Child Access

    //     $user = Auth::user();
    //     if (!$user) {
          
    //         return redirect('/');
    //     }
        
    //     $menu           = Menu::all();
    //     $menusub        = MenuSub::all();
    //     $menuchild      = MenuSubChild::all();
    //     $role           = UserRole::all();
    //     $menuCount      = $menu->count();
    //     $menusubCount   = $menusub->count();
    //     $menuchildCount = $menuchild->count();
    //     $roleCount      = $role->count();

    //     $accessMenus    = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
    //     $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
    //     $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
    
    //     // Mengambil data berdasarkan hak akses
    //     $menus          = Menu::whereIn('id', $accessMenus)->get();
    //     $subMenus       = MenuSub::whereIn('id', $accessSubmenus)->get();
    //     $childSubMenus  = MenuSubChild::whereIn('id', $accessChildren)->get();
    //     $roleData       = UserRole::where('id', $user->role)->first();

    //     $additionalData = [
    //         'title'                 => 'Submenu',
    //         'subtitle'              => 'List',
    //         'user'                  => $user,
    //         'role'                  => $roleData,
    //         'menus'                 => $menus,
    //         'subMenus'              => $subMenus,
    //         'childSubMenus'         => $childSubMenus,
    //         'menu'                  => $menu,
    //         'menusub'               => $menusub,
    //         'menuchild'             => $menuchild,
    //         'menuCount'             => $menuCount,
    //         'menusubCount'          => $menusubCount,
    //         'menuchildCount'        => $menuchildCount,
    //         'roleCount'             => $roleCount,
    //     ];   
    //     return view('Konten/Menu/menu-submenuchild', $additionalData);
    // }

    // public function addChildSubmenu(Request $request)
    // {
    //     try {
    //         // Validate the request data for submenu
    //         $request->validate([
    //             'childsubmenu_name' => 'required|string|max:255',
    //             'submenu_id' => 'required', // Validate if the selected menu exists
    //             'url' => 'required|string',
    //         ]);
    
    //         // Fetch the last order value from the database and increment it
    //         $lastOrder = MenuSubChild::max('order');
    //         $order = $lastOrder + 1;
    
    //         // Create a new submenu
    //         $childsubmenu = new MenuSubChild([
    //             'id_submenu' => $request->input('submenu_id'),
    //             'title' => $request->input('childsubmenu_name'),
    //             'order' => $order,
    //             'url' => $request->input('url'),
    //             'is_active' => $request->has('childSubmenuStatus') ? 1 : 0,
    //         ]);
    
    //         // Save the submenu
    //         $childsubmenu->save();
    
    //         $userMenu = new AccessSubChild([
    //             'role_id' => 1,
    //             'childsubmenu_id' => $childsubmenu->id, // Fix the typo here
    //         ]);
    
    //         // Save the user_menu record
    //         $userMenu->save();
    
    //         // Flash success response to the session
    //         return redirect()->route('menu.child')->with([
    //             'response' => [
    //                 'success' => true,
    //                 'title' => 'Success',
    //                 'message' => 'Child Submenu added successfully',
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         // Flash error response to the session
    //         return redirect()->route('menu.child')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Error',
    //                 'message' => 'Failed to add Child Submenu. ' . $e->getMessage(),
    //             ],
    //         ]);
    //     }
    // }

    // public function deleteChildSubmenu(Request $request)
    // {
    //     try {
    //         // Retrieve the ID from the query parameters
    //         $id = $request->input('id');
    
    //         // Delete the menu with the specified ID
    //         MenuSubChild::where('id', $id)->delete();
    
    //         // Delete the associated access menu records
    //         AccessSubChild::where('childsubmenu_id', $id)->delete();
    
    //         $successMessage = 'Submenu Berhasil Dihapus';
    
    //         return redirect()->route('menu.child')->with([
    //             'response' => [
    //                 'success' => true,
    //                 'title' => 'Success',
    //                 'message' => $successMessage,
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         $errorMessage = 'Failed to delete menu and associated access menu records. ' . $e->getMessage();
    
    //         return redirect()->route('menu.child')->with([
    //             'response' => [
    //                 'success' => false,
    //                 'title' => 'Error',
    //                 'message' => $errorMessage,
    //             ],
    //         ]);
    //     }
    // }

    
    
    
    // Role 
  

      
    
    
    public function getAllRole()
    {
        try {
            $role = UserRole::all();

            return response()->json(['data' => $role]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function showRoleIndex(Request $request)
    {       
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
            $url            = $matchedRouteName;
            $menuChildSub   = MenuSubChild::where('url', $url)->first();         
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
          
            return redirect('/');
        }
        
        $menu           = Menu::all();
        $menusub        = MenuSub::all();
        $menuchild      = MenuSubChild::all();
        $role           = UserRole::all();
        $menuCount      = $menu->count();
        $menusubCount   = $menusub->count();
        $menuchildCount = $menuchild->count();
        $roleCount      = $role->count();
      
        $accessMenus    = AccessMenu::where('user_id', $user->role)->pluck('menu_id');
        $accessSubmenus = AccessSub::where('role_id', $user->role)->pluck('submenu_id');
        $accessChildren = AccessSubChild::where('role_id', $user->role)->pluck('childsubmenu_id');
    
        // Mengambil data berdasarkan hak akses
        $menus          = Menu::whereIn('id', $accessMenus)->get();
        $subMenus       = MenuSub::whereIn('id', $accessSubmenus)->get();
        $childSubMenus  = MenuSubChild::whereIn('id', $accessChildren)->get();
        $roleData       = UserRole::where('id', $user->role)->first();

        $additionalData = [
            'title'                 => 'Menu',
            'subtitle'              => 'Role',
            'user'                  => $user,
            'role'                  => $roleData,
            'menus'                 => $menus,
            'subMenus'              => $subMenus,
            'childSubMenus'         => $childSubMenus,
            'menu'                  => $menu,
            'menusub'               => $menusub,
            'menuchild'             => $menuchild,
            'menuCount'             => $menuCount,
            'menusubCount'          => $menusubCount,
            'menuchildCount'        => $menuchildCount,
            'roleCount'             => $roleCount,            
        ];   
        return view('Konten/Menu/menu-subrole', $additionalData);
    }


    private function generateSimilarColor($usedColors)
    {
        // Daftar whatsapprna serupa
        $similarColors = [
            '#b2b4ff69',
            '#9395d669',
            '#d4d69369',
            '#d6a69369',
            '#93d6a469'
        ];
    
        // Filter whatsapprna yang belum digunakan
        $availableColors = array_diff($similarColors, $usedColors);
    
        // Jika semua whatsapprna sudah digunakan, kembalikan whatsapprna acak
        if (empty($availableColors)) {
            return $similarColors[array_rand($similarColors)];
        }
    
        // Pilih whatsapprna dari whatsapprna yang tersedia
        return $availableColors[array_rand($availableColors)];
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
