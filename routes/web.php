<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\SalesController;
use App\Http\Controllers\Portal\CustomerController;
use App\Http\Controllers\Portal\InvoiceController;
use App\Http\Controllers\Portal\KeuanganController;
use App\Http\Controllers\Portal\GajiController;
use App\Http\Controllers\Portal\ProductController;
use App\Http\Controllers\Portal\MenuController;
use App\Http\Controllers\Portal\UserController;
use App\Http\Controllers\Portal\ReportController;
use App\Http\Controllers\Portal\OfficeController;
use App\Http\Controllers\Portal\DownloadController;
use App\Http\Controllers\Portal\kirimWhatsapp;
use App\Http\Controllers\Portal\LaporanController;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\SidebarMiddleware;

// Used Fuction
    Route::get('/',                                 [AuthController::class, 'showLoginPage'])->name('login');
    Route::get('/login',                            [AuthController::class, 'showLoginPage'])->name('login.view');
    Route::post('/login',                           [AuthController::class, 'login'])->name('login.post');
    Route::get('/logout',                           [AuthController::class, 'logout'])->name('logout');
    
    //View
        Route::middleware([AuthMiddleware::class, SidebarMiddleware::class])->group(function () {  
            Route::controller(UserController::class)->prefix('user/profile')->name('user.profile.')->group(function () {
                Route::get('/account',                              'index')                ->name('account');
                Route::get('/gaji',                                 'showPayroll')          ->name('gaji');
                Route::get('/security',                             'showSecurity')         ->name('security');
                Route::get('/setting',                              'showSetting')          ->name('setting');
            });

            Route::controller(MenuController::class)->group(function () {
                Route::get('admin/menus/menulist',                  'showMenu')             ->name('admin.menus.menulist');
                Route::get('admin/menus/submenulist',               'showsubMenu')          ->name('admin.menus.submenulist');
                Route::get('admin/menus/childmenulist',             'showchildMenu')        ->name('admin.menus.childmenulist');            
                Route::get('/admin/users/roles',                    'showRoleList')         ->name('admin.users.roles');
                Route::get('/admin/users/list',                     'showUserAdminIndex')   ->name('admin.users.list');
                Route::get('/admin/users/access',                   'showRoleAccess')       ->name('admin.users.access');            
                // Route::get('/office/activities',                    'showActivities')->name('office.activities');        
            });

            Route::controller(OfficeController::class)->group(function () {
                Route::get('office/doosmeer/customer',              'showCustumer')         ->name('office.doosmeer.customer');        
                Route::get('office/doosmeer/layanan',               'showLayanan')          ->name('office.doosmeer.layanan');        
                Route::get('office/doosmeer/orderan',               'showOrderan')          ->name('office.doosmeer.orderan');        
            });
        });
    //View

    //action
        Route::middleware([AuthMiddleware::class])->group(function () {
            Route::controller(OfficeController::class)->group(function () {
                Route::post('office/doosmeer/addcust',              'addcustDossmear')      ->name('office.doosmeer.addcust');
                Route::put('office/doosmeer/updatecust/{id}',       'updateCustumer')       ->name('office.doosmeer.updatecust');
                Route::delete('office/doosmeer/delcust/{id}',       'deleteCustumer')       ->name('office.doosmeer.delcust');
                Route::put('office/doosmeer/note/{id}',             'updateNoteCustumer')   ->name('office.doosmeer.note');

                Route::post('office/doosmeer/layanan/store',        'storeLayanan')         ->name('office.doosmeer.layanan.store');
                Route::put('office/doosmeer/layanan/{id}',          'updateLayanan')        ->name('office.doosmeer.layanan.update');
                Route::delete('office/doosmeer/layanan/{id}',       'deleteLayanan')        ->name('office.doosmeer.layanan.delete');

                
                Route::post('office/doosmeer/orderan', 'storeOrderan')->name('office.doosmeer.orderan.store');                
                Route::put('office/doosmeer/orderan/status/{id}', 'updateOrderStatus')->name('office.doosmeer.orderan.status');
                Route::put('office/doosmeer/orderan/updatestatus/{id}', 'updateStatus')->name('office.doosmeer.orderan.updateStatus');
                Route::put('office/doosmeer/orderan/print', 'print')->name('office.doosmeer.orderan.print');
                
            });

            Route::controller(MenuController::class)->group(function () {
                Route::post('users',                            'addUsers')->name('add.users');
            });
        });
    //action

// Used Fuction


Route::get('/unduh/invoice',                    [DownloadController::class, 'unduhInvoice'])->name('unduh.Invoice');
Route::get('/report',                           [DownloadController::class, 'laporanPdf'])->name('laporanPdf');
Route::get('print/{invoiceNumber}',             [DownloadController::class, 'printInvoice'])->name('generatePdf');
Route::get('/send-invoice',                     [DownloadController::class, 'sendInvoice'])->name('send.Invoice');

// routes/web.php
Route::get('print-slip/{transaksi_id}',         [DownloadController::class, 'printSlip'])->name('generateSlip');
Route::get('slip/status/{transaksi_id}',        [InvoiceController::class, 'slipStatus'])->name('slip.status');


Route::get('invoice/status/{invoiceNumber}',    [InvoiceController::class, 'invoiceStatus'])->name('invoice.status');

 
    Route::get('dashboard/analytic',                [DashboardController::class, 'showPortalPage'])->name('dashboard.analytic'); //done

    Route::get('bisnis/customer',                   [CustomerController::class, 'showCustIndex'])->name('bisnis.customer'); 

    Route::get('bisnis/invoice/list',               [InvoiceController::class, 'showInvoiceIndex'])->name('bisnis.invoice.list');
    Route::get('bisnis/invoice/add',                [InvoiceController::class, 'addItem'])->name('bisnis.invoice.add');
    Route::get('bisnis/invoice/edit',               [InvoiceController::class, 'editItem'])->name('bisnis.invoice.edit');
    Route::get('/bisnis/project',                   [InvoiceController::class, 'showProject'])->name('bisnis.project');

    Route::get('office/keuangan/data',              [KeuanganController::class, 'keuanganV2'])->name('office.keuangan.data');
    Route::get('office/keuangan/edit',              [KeuanganController::class, 'editKeuangan'])->name('office.keuangan.edit');

    Route::get('office/laporan/harian',             [LaporanController::class, 'laporanHarian'])->name('office.laporan.harian');
    Route::get('office/laporan/bulanan',            [LaporanController::class, 'laporanBulanan'])->name('office.laporan.bulanan');
    Route::get('office/laporan/tahunan',            [LaporanController::class, 'laporanTahunan'])->name('office.laporan.tahunan');
    
    Route::get('office/kepegawaian/data',           [OfficeController::class, 'kepegawaianData'])->name('office.kepegawaian.data');
    Route::get('office/kepegawaian/absensi',        [OfficeController::class, 'kepegawaianAbsensi'])->name('office.kepegawaian.absensi');
    Route::get('office/kepegawaian/lembur',         [OfficeController::class, 'kepegawaianLembur'])->name('office.kepegawaian.lembur');
    Route::get('office/kepegawaian/gaji',           [OfficeController::class, 'kepegawaianGaji'])->name('office.kepegawaian.gaji');
    Route::get('office/kepegawaian/kpi',            [OfficeController::class, 'kepegawaianKPI'])->name('office.kepegawaian.kpi');


    Route::get('product/list',                      [ProductController::class, 'index'])->name('product.list');
    Route::get('/categories/daftar',                [ProductController::class, 'indexCategory'])->name('categories.daftar');

    Route::get('office/gaji',                       [GajiController::class, 'showKaryawanEditForGaji'])->name('office.gaji');        

    
    



Route::middleware([AuthMiddleware::class])->group(function () {

    Route::controller(MenuController::class)->group(function() {
        Route::get('/getdata/menu',         'getDataMenu')->name('menu.getData');
        Route::post('/add-menu',            'addMenu')->name('menu.add');
        Route::post('/edit-menu',           'editMenu')->name('menu.edit');
        Route::get('/delete/menu',          'deleteMenu')->name('delete.menu');

        Route::get('/getdata/submenu',      'getDatasubMenu')->name('getDatasubMenu');
        Route::post('/add-submenu',         'addSubmenu')->name('add.submenu');
        Route::post('/edit-submenu',        'editSubmenu')->name('edit.submenu');        
        
        Route::get('/getdata/childmenu',    'getDataChildMenu')->name('getDataChildMenu');
        Route::get('/delete/childsubmenu',  'deleteChildSubMenu')->name('delete.ChildSubmenu');
        
        Route::get('/get-all-user',         'getAllUser')->name('getAll.User');
        
        Route::post('/update/karyawan',     'updateKaryawan')->name('update.karyawan');
        Route::post('/change-access',       'changeAccess')->name('change.access');
        
        Route::get('/getdata/rolelist',     'getDataRoleList')->name('roleList.getData');
        Route::post('/add-role',            'addRole')->name('role.add');
        Route::post('/role/edit',           'editRole')->name('role.edit');
        Route::get('/delete-role',          'deleteRole')->name('delete.role');
        
        Route::post('/move-menu',           'moveMenu')->name('move.menu');
        Route::post('/move-submenu',        'moveSubmenu')->name('move.submenu');
        Route::post('/move-childsubmenu',   'moveChildSubmenu')->name('moveChildSubmenu');
        
        Route::get('/office/activities/data',   'getActivities')->name('office.activities.data');      

       
    });    

    Route::post('perizinan.store',              [OfficeController::class, 'perizinanStore'])->name('perizinan.store');
    Route::post('overtime.store',               [OfficeController::class, 'overtimeStore'])->name('office.overtime.store');
    Route::get('office/kepegawaian/lembur/delete/{id}', [OfficeController::class, 'deleteOvertime']);

    Route::post('add-invoice',              [InvoiceController::class, 'store'])->name('add.invoice');
    Route::get('delete-invoice',            [InvoiceController::class, 'deleteInvoice'])->name('deleteInvoice');
    Route::get('/get-items/{invNumber}',    [InvoiceController::class, 'getInvoiceItems'])->name('get.invoice.items');
    Route::post('item-invoices',            [InvoiceController::class, 'itemStore'])->name('addItemInvoice');
    Route::get('delete-item/',              [InvoiceController::class, 'deleteItem'])->name('delete.invoice');
    Route::post('updateItem/',              [InvoiceController::class, 'updateItem'])->name('updateItem'); //NF
    Route::post('bayarInvoice',             [InvoiceController::class, 'bayarInvoice'])->name('bayarInvoice');    
    Route::get('/get-all-invoice-project',  [InvoiceController::class, 'getAllInvoicesProject'])->name('getAllInvoicesProject');
    Route::post('/project/details',         [InvoiceController::class, 'projectDetailsStore'])->name('project.details.store');
    Route::post('keuangan',                 [KeuanganController::class, 'addNewTransaction'])->name('addNewTransaction');
    Route::get('getDataKeuangan',           [KeuanganController::class, 'getDataKeuangan'])->name('getDataKeuangan');
    Route::post('/edit-transaction',        [KeuanganController::class, 'editTransaction'])->name('editTransaction');

    Route::controller(ProductController::class)->group(function () {
        Route::post('/add-product',                     'create')->name('addProduct');
        Route::get('/get-product/{id}',                 'getProduct')->name('get.product');
        Route::get('/get-products',                     'getProducts')->name('get.products');
        Route::post('/updateproduct',                   'updateProduct')->name('updateProduct');
        Route::delete('/delete-product/{id}',           'deleteProduct')->name('deleteProduct');
        
        Route::post('/categories',                      'storeCategory')->name('addCategory');
        Route::post('/updateCategory',                  'updateCategory')->name('updateCategory');
        Route::get('/categories/del/{id}',              'deleteCategory')->name('deleteCategory');
    });

    Route::controller(UserController::class)->group(function () {
        Route::post('/upload-avatar',       'uploadAvatar')->name('upload.avatar');
        Route::post('/change-password',     'changePassword')->name('change.password');
        Route::post('/update/user',         'updateDetail')->name('update.user');
        Route::post('/update/dataUser',     'updateData')->name('update.dataUser');     
        Route::post('/attendance/store',    'storeAttendance')->name('attendance.store');   
    });

    Route::get('/delete-customer',          [CustomerController::class, 'deleteCustomer'])->name('deleteCustomer');
    Route::post('custumer',                 [CustomerController::class, 'addCustomer'])->name('add.customer');
    Route::post('edit/customer',            [CustomerController::class, 'editcustomer'])->name('edit.customer');
    Route::get('/get-customer/{uuid}',      [CustomerController::class, 'getCustomerByUUID'])->name('get-customer');

});

Route::middleware(['auth'])->group(function () {
    // Route::get('dashboard/a',                 [DashboardController::class, 'dashv'])->name('dashboard'); //done
    
    

    //custumer fix route
        Route::get('/get-all-customers',        [CustomerController::class, 'getAllCustomer'])->name('getAllCustomer');
        
        Route::get('customer/details/',         [CustomerController::class, 'showCustDetails'])->name('customer.details');
        
    //!custumer fix route

    //invoice fix route
        Route::get('/get-all-invoice',          [InvoiceController::class, 'getAllInvoices'])->name('getAllInvoices');
        
        
        
        
            
        
        
        
        Route::post('/update-invoice-dates',[InvoiceController::class, 'updateInvoiceDates'])->name('updateInvoiceDates');
    //!!invoice fix route


    //item fix route        
        
        
        
        
        
        Route::get('/edit-items/{itemId}',      [InvoiceController::class, 'getItemById'])->name('get.items.byId');
        Route::get('itemData/{ItemId}',         [InvoiceController::class, 'getInvoiceItemData'])->name('getId.Item');
        
        Route::post('/project/update',          [InvoiceController::class, 'updateDetailsProject'])->name('project.details.update');
        Route::get('project/details/delete',    [InvoiceController::class, 'destroyDetilsProject'])->name('project.details.delete');




    //!!item fix route

    // fix keuangan
        Route::get('get-keua',                      [KeuanganController::class, 'getAllKeuangan'])->name('dataKeuangan');
        
        Route::get('/getDataKeuanganById/{id}',     [KeuanganController::class, 'getDataKeuanganById'])->name('getDataKeuanganById');        
        
        
        
        
        Route::get('/delete/trans',                 [KeuanganController::class, 'delTrans'])->name('delTransaction');   
        Route::post('/submit-bayar-gaji',           [KeuanganController::class, 'submitBayarGaji'])->name('submit.bayar.gaji');        
        Route::get('keuangan/tagihan',              [KeuanganController::class, 'showTagihanIndex'])->name('keuangan.tagihan');
    // !!fix keuangan

    //Karyawan For Gaji
        
        Route::get('slip/gaji',                     [GajiController::class, 'showSlipForGaji'])->name('slip.gaji');        
        Route::post('/check/slip/gaji',             [GajiController::class, 'checkSlipGaji'])->name('checkSlipGaji');
    //!Karyawan For Gaji

    //menus
    Route::get('/get-all-menus',                    [MenuController::class, 'getAllMenus'])->name('getAll.Menus');
    
    
    Route::get('/delete-menu',                      [MenuController::class, 'deleteMenu'])->name('delete.menu');
    

    //submenus
    Route::get('/get-all-submenus',                 [MenuController::class, 'getAllSubmenus'])->name('getAll.Submenus');
    
    
    
    Route::get('/delete-submenu',                   [MenuController::class, 'deleteSubmenu'])->name('delete.submenu');

    //child Submenu
    Route::get('/get-all-child',                    [MenuController::class, 'getAllChildSubmenus'])->name('getAll.childSubmenus');
    
    Route::post('/add-childsubmenu',                [MenuController::class, 'addChildSubmenu'])->name('add.ChildSubmenu');
    Route::get('/delete-childsubmenu',              [MenuController::class, 'deleteChildSubmenu'])->name('delete.childsubmenu');

    //menu role
    Route::get('/get-all-role',                     [MenuController::class, 'getAllRole'])->name('getAll.role');
    Route::get('menu/role',                         [MenuController::class, 'showRoleIndex'])->name('menu.role');
    

    
    
    //!!user

    //Send Report
    Route::post('send-report',                      [ReportController::class, 'sendReport'])->name('send.report');
    Route::post('cari-report',                      [ReportController::class, 'cariReport'])->name('cari.report');
    //!Send Report

    // users Administrator
    
    
    
    Route::get('/delete/user',                      [UserController::class, 'deleteUser'])->name('delete.user');
    
    
    //!! users Administrator

    Route::get('/send-message',                     [kirimWhatsapp::class, 'kirimPesan'])->name('kirim.Pesan');

    
});