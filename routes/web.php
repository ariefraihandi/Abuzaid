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
use App\Http\Controllers\Portal\DownloadController;
use App\Http\Controllers\Portal\kirimWhatsapp;
use App\Http\Controllers\Portal\LaporanController;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\SidebarMiddleware;


Route::get('/',                         [AuthController::class, 'showLoginPage'])->name('login');
Route::get('/login',                    [AuthController::class, 'showLoginPage'])->name('login.view');
Route::post('/login',                   [AuthController::class, 'login'])->name('login.post');
Route::get('/register',                 [AuthController::class, 'showRegisForm'])->name('register');
Route::post('/register',                [AuthController::class, 'register'])->name('register.post');
Route::get('/logout',                   [AuthController::class, 'logout'])->name('logout');
Route::get('/unduh/invoice',            [DownloadController::class, 'unduhInvoice'])->name('unduh.Invoice');
Route::get('/report',                   [DownloadController::class, 'laporanPdf'])->name('laporanPdf');
Route::get('print/{invoiceNumber}',     [DownloadController::class, 'printInvoice'])->name('generatePdf');
Route::get('/send-invoice',             [DownloadController::class, 'sendInvoice'])->name('send.Invoice');

Route::get('invoice/status/{invoiceNumber}', [InvoiceController::class, 'invoiceStatus'])->name('invoice.status');

Route::middleware([AuthMiddleware::class, SidebarMiddleware::class])->group(function () {    
    Route::get('/admin/users/roles',                [MenuController::class, 'showRoleList'])->name('admin.users.roles');
    Route::get('admin/menus/menulist',              [MenuController::class, 'showMenu'])->name('admin.menus.menulist');
    Route::get('admin/menus/submenulist',           [MenuController::class, 'showsubMenu'])->name('admin.menus.submenulist');
    
    Route::get('admin/menus/childmenulist',         [MenuController::class, 'showchildMenu'])->name('admin.menus.childmenulist');

    Route::get('/admin/users/list',                            [MenuController::class, 'showUserAdminIndex'])->name('admin.users.list');

    Route::get('/delete/childsubmenu',              [MenuController::class, 'deleteChildSubMenu'])->name('delete.ChildSubmenu');
    Route::post('/admin/update/childsubmenu',       [MenuController::class, 'updateChildSubMenu'])->name('childmenu.update');
    
    
    
    Route::controller(UserController::class)->prefix('user/profile')->name('user.profile.')->group(function () {
        Route::get('/account',  'index')        ->name('account');
        Route::get('/gaji',     'showPayroll')  ->name('gaji');
        Route::get('/setting',  'showSetting')  ->name('setting');
        Route::get('/security', 'showSecurity') ->name('security');
    });

});

Route::middleware([AuthMiddleware::class])->group(function () {
    Route::get('/getdata/menu',                             [MenuController::class, 'getDataMenu'])->name('menu.getData');
    Route::get('/getdata/submenu',                          [MenuController::class, 'getDatasubMenu'])->name('getDatasubMenu');
    Route::get('/getdata/rolelist',                         [MenuController::class, 'getDataRoleList'])->name('roleList.getData');
    Route::get('/getdata/childmenu',                        [MenuController::class, 'getDataChildMenu'])->name('getDataChildMenu');
    Route::get('/delete/menu',                              [MenuController::class, 'deleteMenu'])->name('delete.menu');
    Route::post('/edit-menu',                       [MenuController::class, 'editMenu'])->name('menu.edit');

    Route::post('/add-menu',                        [MenuController::class, 'addMenu'])->name('menu.add');
    
    Route::post('/add-role',                        [MenuController::class, 'addRole'])->name('role.add');
    Route::get('/delete-role',                      [MenuController::class, 'deleteRole'])->name('delete.role');
    Route::post('/role/edit',                       [MenuController::class, 'editRole'])->name('role.edit');

Route::post('users',                            [MenuController::class, 'addUsers'])->name('add.users');
    Route::controller(UserController::class)->group(function () {
        Route::post('/upload-avatar', 'uploadAvatar')->name('upload.avatar');
        Route::post('/change-password', 'changePassword')->name('change.password');
        Route::post('/update/user', 'updateDetail')->name('update.user');
    });

});
Route::middleware(['auth'])->group(function () {
    // Route::get('dashboard/a',                 [DashboardController::class, 'dashv'])->name('dashboard'); //done
    Route::get('dashboard',                 [DashboardController::class, 'showPortalPage'])->name('dashboard.analytic'); //done
    

    //custumer fix route
        Route::get('/get-all-customers',        [CustomerController::class, 'getAllCustomer'])->name('getAllCustomer');
        Route::get('customer/list',             [CustomerController::class, 'showCustIndex'])->name('customer.list'); 
        Route::get('customer/details/',         [CustomerController::class, 'showCustDetails'])->name('customer.details');
        Route::get('/delete-customer',          [CustomerController::class, 'deleteCustomer'])->name('deleteCustomer');
        Route::post('custumer',                 [CustomerController::class, 'addCustomer'])->name('add.customer');
        Route::post('edit/customer',            [CustomerController::class, 'editcustomer'])->name('edit.customer');
        Route::get('/get-customer/{uuid}',      [CustomerController::class, 'getCustomerByUUID'])->name('get-customer');
    //!custumer fix route

    //invoice fix route
        Route::get('/get-all-invoice',          [InvoiceController::class, 'getAllInvoices'])->name('getAllInvoices');
        Route::get('/get-all-invoice-project',  [InvoiceController::class, 'getAllInvoicesProject'])->name('getAllInvoicesProject');
        Route::get('invoice/list',              [InvoiceController::class, 'showInvoiceIndex'])->name('invoice.list');
        Route::get('invoice/add',               [InvoiceController::class, 'addItem'])->name('invoice.add');
        Route::get('delete-invoice',            [InvoiceController::class, 'deleteInvoice'])->name('deleteInvoice');
            
        Route::post('add-invoice',              [InvoiceController::class, 'store'])->name('add.invoice');
        Route::post('bayarInvoice',             [InvoiceController::class, 'bayarInvoice'])->name('bayarInvoice');    
        
        Route::post('/update-invoice-dates',[InvoiceController::class, 'updateInvoiceDates'])->name('updateInvoiceDates');
    //!!invoice fix route


    //item fix route        
        Route::get('invoice/edit',              [InvoiceController::class, 'editItem'])->name('invoice.edit');
        Route::post('item-invoices',            [InvoiceController::class, 'itemStore'])->name('addItemInvoice');
        Route::post('updateItem/',              [InvoiceController::class, 'updateItem'])->name('updateItem'); //NF
        Route::get('/get-items/{invNumber}',    [InvoiceController::class, 'getInvoiceItems'])->name('get.invoice.items');
        Route::get('delete-item/',              [InvoiceController::class, 'deleteItem'])->name('delete.invoice');
        Route::get('/edit-items/{itemId}',      [InvoiceController::class, 'getItemById'])->name('get.items.byId');
        Route::get('itemData/{ItemId}',         [InvoiceController::class, 'getInvoiceItemData'])->name('getId.Item');
        Route::post('/project/details',         [InvoiceController::class, 'projectDetailsStore'])->name('project.details.store');
        Route::post('/project/update',          [InvoiceController::class, 'updateDetailsProject'])->name('project.details.update');
        Route::get('project/details/delete',    [InvoiceController::class, 'destroyDetilsProject'])->name('project.details.delete');




    //!!item fix route

    // fix keuangan
        Route::get('get-keua',                      [KeuanganController::class, 'getAllKeuangan'])->name('dataKeuangan');
        Route::get('getDataKeuangan',               [KeuanganController::class, 'getDataKeuangan'])->name('getDataKeuangan');
        Route::get('/getDataKeuanganById/{id}',     [KeuanganController::class, 'getDataKeuanganById'])->name('getDataKeuanganById');        
        Route::get('keuangan',                      [KeuanganController::class, 'keuanganV2'])->name('keuangan');
        Route::get('keuangan/edit',                 [KeuanganController::class, 'editKeuangan'])->name('keuangan.edit');
        Route::post('keuangan',                     [KeuanganController::class, 'addNewTransaction'])->name('addNewTransaction');
        Route::post('/edit-transaction',            [KeuanganController::class, 'editTransaction'])->name('editTransaction');
        Route::get('/delete/trans',                 [KeuanganController::class, 'delTrans'])->name('delTransaction');   
        Route::post('/submit-bayar-gaji',           [KeuanganController::class, 'submitBayarGaji'])->name('submit.bayar.gaji');        
        Route::get('keuangan/tagihan',              [KeuanganController::class, 'showTagihanIndex'])->name('keuangan.tagihan');
    // !!fix keuangan

    //Karyawan For Gaji
        Route::get('gaji',                          [GajiController::class, 'showKaryawanEditForGaji'])->name('gaji');        
        Route::get('slip/gaji',                     [GajiController::class, 'showSlipForGaji'])->name('slip.gaji');        
        Route::post('/check/slip/gaji',             [GajiController::class, 'checkSlipGaji'])->name('checkSlipGaji');
    //!Karyawan For Gaji

    //Laporan
        Route::get('laporan',                       [LaporanController::class, 'laporanHarian'])->name('laporan');
        Route::get('laporan/bulanan',               [LaporanController::class, 'laporanBulanan'])->name('laporan.bulanan');
        Route::get('laporan/tahunan',               [LaporanController::class, 'laporanTahunan'])->name('laporan.tahunan');
    //!Laporan

    Route::get('/project',                           [InvoiceController::class, 'showProject'])->name('project');



    //Product fix route
    Route::get('product',                           [ProductController::class, 'index'])->name('product');
    Route::post('/add-product',                     [ProductController::class, 'create'])->name('addProduct');
    Route::get('/get-product/{id}',                 [ProductController::class, 'getProduct'])->name('get.product');
    Route::get('/get-products',                     [ProductController::class, 'getProducts'])->name('get.products');
    Route::post('/updateproduct',                   [ProductController::class, 'updateProduct'])->name('updateProduct');
    // !! Product fix route

    Route::get('/categories',                       [ProductController::class, 'indexCategory'])->name('categories');
    Route::post('/categories',                      [ProductController::class, 'storeCategory'])->name('addCategory');
    Route::post('/updateCategory',                  [ProductController::class, 'updateCategory'])->name('updateCategory');
    Route::get('/categories/del/{id}',              [ProductController::class, 'deleteCategory'])->name('deleteCategory');

    //menus
    Route::get('/get-all-menus',                    [MenuController::class, 'getAllMenus'])->name('getAll.Menus');
    
    
    Route::get('/delete-menu',                      [MenuController::class, 'deleteMenu'])->name('delete.menu');
    Route::post('/change-access',                   [MenuController::class, 'changeAccess'])->name('change.access');

    //submenus
    Route::get('/get-all-submenus',                 [MenuController::class, 'getAllSubmenus'])->name('getAll.Submenus');
    
    Route::post('/add-submenu',                     [MenuController::class, 'addSubmenu'])->name('add.submenu');
    Route::post('/edit-submenu',                    [MenuController::class, 'editSubmenu'])->name('edit.submenu');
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
    Route::get('/get-all-user',                     [UserController::class, 'getAllUser'])->name('getAll.User');
    
    
    Route::get('/delete/user',                      [UserController::class, 'deleteUser'])->name('delete.user');
    
    Route::post('/update/dataUser',                 [UserController::class, 'updateData'])->name('update.dataUser');
    //!! users Administrator

    Route::get('/send-message',                     [kirimWhatsapp::class, 'kirimPesan'])->name('kirim.Pesan');

    Route::get('/users/access',                     [UserController::class, 'showRoleList'])->name('users.access');
});