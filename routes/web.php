
<?php

use App\Http\Controllers\AccountsHeadController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\InwardgatepassController;
use App\Http\Controllers\NarrationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductBookingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportingController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SalesOfficerController;
use App\Http\Controllers\StocksController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\MaterialUsageController;
use App\Http\Controllers\SubcategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseStockController;
use App\Http\Controllers\ZoneController;
use Illuminate\Support\Facades\Route;

/*
    |--------------------------------------------------------------------------
    | Web Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register web routes for your application. These
    | routes are loaded by the RouteServiceProvider and all of them will
    | be assigned to the "web" middleware group. Make something great!
    |
    */

// 1. Direct Domain / Root: Redirects to Next.js Storefront Website (Prevents self-redirect loops)
Route::get('/', function () {
    $frontendUrl = env('FRONTEND_URL');

    // Only redirect if FRONTEND_URL is set and points to an external port/host (e.g. localhost:3000 or Vercel)
    if (!empty($frontendUrl)) {
        $parsedHost = parse_url($frontendUrl, PHP_URL_HOST);
        $parsedPort = parse_url($frontendUrl, PHP_URL_PORT);
        $currentHost = request()->getHost();
        $currentPort = request()->getPort();

        // Check if destination is different from current request
        if (($parsedHost && $parsedHost !== $currentHost) || ($parsedPort && $parsedPort != $currentPort)) {
            return redirect()->away($frontendUrl);
        }
    }

    // If static Next.js build exists in public folder, serve it
    if (file_exists(public_path('index.html'))) {
        return response()->file(public_path('index.html'));
    }

    // Fallback: If on same domain without separate Node app, open software
    return redirect('/software');
})->name('website');

// 2. /software: Software Login Page (or Dashboard if already logged in)
Route::get('/software', function () {
    if (auth()->check()) {
        return redirect()->route('home');
    }
    return view('auth.login');
})->name('software');

Route::post('/software', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('software.login');

Route::get('/home', [HomeController::class, 'index'])->middleware('auth')->name('home');
Route::get('/dashboard/grid-data', [HomeController::class, 'fetchDashboardGrid'])->middleware('auth')->name('dashboard.grid_data');
Route::post('/admin/sync-to-cloud', [SyncController::class, 'syncToCloud'])->middleware('auth')->name('admin.sync_to_cloud');

// Route::get('/adminpage', [HomeController::class, 'adminpage'])->middleware(['auth','admin'])->name('adminpage');

Route::get('/test-log', function () {
    try {
        \Illuminate\Support\Facades\Log::info('Test log entry');

        return 'Log written successfully to '.storage_path('logs/laravel.log');
    } catch (\Exception $e) {
        return 'Log write failed: '.$e->getMessage();
    }
});

Route::get('/dashboard', function () {
    $lowStockProducts = \App\Models\Product::withSum('warehouseStocks', 'total_pieces')
        ->where('item_type', '!=', 'finish_goods')
        ->whereNotNull('alert_carton_quantity')
        ->get()
        ->filter(function ($product) {
            $totalPieces = (float)($product->warehouse_stocks_sum_total_pieces ?? 0);
            $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
            $cartons = floor($totalPieces / $ppb);
            $product->current_cartons = $cartons;
            return $cartons < $product->alert_carton_quantity;
        })->values();

    return view('dashboard', compact('lowStockProducts'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    route::get('/category', [CategoryController::class, 'index'])->middleware('permission:categories.view')->name('Category.home');
    Route::get('/category/delete/{id}', [CategoryController::class, 'delete'])->middleware('permission:categories.delete')->name('delete.category');
    route::post('/category/store', [CategoryController::class, 'store'])->middleware('permission:categories.create|categories.edit')->name('store.category');

    Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])->middleware('permission:expense.voucher.view')->name('expense_categories.index');
    Route::post('/expense-categories/store', [ExpenseCategoryController::class, 'store'])->middleware('permission:expense.voucher.create')->name('expense_categories.store');
    Route::get('/expense-categories/delete/{id}', [ExpenseCategoryController::class, 'delete'])->middleware('permission:expense.voucher.create')->name('expense_categories.delete');

    route::get('/Brand', [BrandController::class, 'index'])->middleware('permission:brands.view')->name('Brand.home');
    Route::get('/Brand/delete/{id}', [BrandController::class, 'delete'])->middleware('permission:brands.delete')->name('delete.Brand');
    route::post('/Brand/store', [BrandController::class, 'store'])->middleware('permission:brands.create|brands.edit')->name('store.Brand');

    route::get('/Unit', [UnitController::class, 'index'])->middleware('permission:units.view')->name('Unit.home');
    Route::get('/Unit/delete/{id}', [UnitController::class, 'delete'])->middleware('permission:units.delete')->name('delete.Unit');
    route::post('/Unit/store', [UnitController::class, 'store'])->middleware('permission:units.create|units.edit')->name('store.Unit');

    route::get('/subcategory', [SubcategoryController::class, 'index'])->middleware('permission:subcategories.view')->name('subcategory.home');
    Route::get('/subcategory/delete/{id}', [SubcategoryController::class, 'delete'])->middleware('permission:subcategories.delete')->name('delete.subcategory');
    route::post('/subcategory/store', [SubcategoryController::class, 'store'])->middleware('permission:subcategories.create|subcategories.edit')->name('store.subcategory');

    Route::get('productget', [ProductController::class, 'productget'])->name('productget');

    Route::get('/product-catalog', [ProductController::class, 'Product'])->middleware('permission:products.view')->name('product');
    Route::get('/admin/products', [ProductController::class, 'Product'])->middleware('permission:products.view');
    Route::get('/products-list', [ProductController::class, 'Product'])->middleware('permission:products.view');
    Route::get('/productview/{id}', [ProductController::class, 'productview'])->name('productview');
    Route::get('/products/search', [ProductController::class, 'searchProducts'])->name('products.search');

    // //////////
    Route::get('/products/price', [ProductController::class, 'getPrice'])
        ->name('products.price');

    // ////////
    Route::get('/create_prodcut', [ProductController::class, 'view_store'])->middleware('permission:products.create')->name('store');
    Route::post('/store-product', [ProductController::class, 'store_product'])->middleware('permission:products.create|products.edit')->name('store-product');
    Route::put('/product/update/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit')->name('product.update');
    Route::post('/products/bulk-update', [ProductController::class, 'bulkUpdate'])->middleware('permission:products.edit')->name('products.bulk-update');
    Route::post('/product/{id}/toggle-active', [ProductController::class, 'toggleActive'])->middleware('permission:products.edit')->name('product.toggle.active');

    Route::post('/product/validate-form', [ProductController::class, 'validateForm'])->name('product.validate');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
    Route::get('/generate-barcode-image/{id?}', [ProductController::class, 'generateBarcode'])->name('generate-barcode-image');

    // ── Product Import / Export ──
    Route::get('/products/export',   [App\Http\Controllers\ProductImportExportController::class, 'export'])
        ->middleware('permission:products.view')->name('products.export');
    Route::get('/products/template', [App\Http\Controllers\ProductImportExportController::class, 'template'])
        ->middleware('permission:products.view')->name('products.template');
        
    // Import process
    Route::post('/products/import/validate',  [App\Http\Controllers\ProductImportExportController::class, 'importValidate'])
        ->middleware('permission:products.create')->name('products.import.validate');
    Route::get('/products/import/preview',  [App\Http\Controllers\ProductImportExportController::class, 'importPreview'])
        ->middleware('permission:products.create')->name('products.import.preview');
    Route::post('/products/import/confirm',  [App\Http\Controllers\ProductImportExportController::class, 'importConfirm'])
        ->middleware('permission:products.create')->name('products.import.confirm');

    // Searches
    Route::get('/get-subcategories/{category_id}', [ProductController::class, 'getSubcategories'])->name('fetch-subcategories');
    Route::get('/get-all-subcategories', [ProductController::class, 'getAllSubcategoriesJson'])->name('get-all-subcategories');
    Route::get('/get-categories', [ProductController::class, 'getCategoriesJson'])->name('get-categories');
    Route::get('/get-brands', [ProductController::class, 'getBrandsJson'])->name('get-brands');

    Route::prefix('discount')->group(function () {
        Route::get('/', [DiscountController::class, 'index'])->middleware('permission:discount.products.view')->name('discount.index');
        Route::get('/create', [DiscountController::class, 'create'])->middleware('permission:discount.products.create')->name('discount.create');
        Route::post('/store', [DiscountController::class, 'store'])->middleware('permission:discount.products.create')->name('discount.store');
        Route::post('/toggle-status/{id}', [DiscountController::class, 'toggleStatus'])->middleware('permission:discount.products.edit')->name('discount.toggleStatus');
        Route::get('/barcode/{id}', [DiscountController::class, 'barcode'])->middleware('permission:discount.products.view')->name('discount.barcode');
    });

    // routes/web.php

    // Customer Routes
    // Dropdown list (by type)
    Route::get('sale/customers', [CustomerController::class, 'saleindex'])->name('salecustomers.index');

    // Single customer detail
    Route::get('sale/customers/{id}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('salecustomers.show');
    // Cutomer create
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('customers.create');
    Route::post('/customers/store', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('customers.store');
    Route::get('/customers/edit/{id}', [CustomerController::class, 'edit'])->middleware('permission:customers.edit')->name('customers.edit');
    Route::post('/customers/update/{id}', [CustomerController::class, 'update'])->middleware('permission:customers.edit')->name('customers.update');
    Route::get('/customers/delete/{id}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('customers.destroy');

    // New
    Route::get('/customers/inactive', [CustomerController::class, 'inactiveCustomers'])->name('customers.inactive');
    Route::get('/customers/inactive/{id}', [CustomerController::class, 'markInactive'])->name('customers.markInactive');
    Route::get('customers/toggle-status/{id}', [CustomerController::class, 'toggleStatus'])->name('customers.toggleStatus');
    Route::get('/customers/ledger', [CustomerController::class, 'customer_ledger'])->name('customers.ledger');
    Route::get('/customer/payments', [CustomerController::class, 'customer_payments'])->name('customer.payments');
    Route::post('/customer/payments', [CustomerController::class, 'store_customer_payment'])->name('customer.payments.store');
    Route::post('/customers/snooze-reminder/{id}', [CustomerController::class, 'snoozeReminder'])->name('customers.snoozeReminder');
    Route::get('/customers/payment-reminders', [CustomerController::class, 'getReminders'])->name('customers.reminders');
    // web.php
    Route::get('/customer/ledger/{id}', [CustomerController::class, 'getCustomerLedger']);
    Route::delete('/customer-payments/{id}', [CustomerController::class, 'destroy_payment'])->name('customer.payments.destroy');

    // Vendor Routes
    Route::get('/vendor', [VendorController::class,'index'])->middleware('permission:vendors.view')->name('vendors.index');
    Route::get('/vendors', [VendorController::class,'index'])->middleware('permission:vendors.view')->name('vendors.plural.index');
    Route::post('/vendor/store', [VendorController::class, 'store'])->name('vendors.store.ajax')->middleware('permission:vendors.create|vendors.edit');
    Route::get('/vendor/delete/{id}', [VendorController::class, 'delete'])->middleware('permission:vendors.delete');
    Route::get('/vendors-ledger', [VendorController::class, 'vendors_ledger'])->middleware('permission:vendors.view')->name('vendors-ledger');
    Route::get('/vendor/payments', [VendorController::class, 'vendor_payments'])->middleware('permission:vendors.view')->name('vendor.payments');
    Route::post('/vendor/payments', [VendorController::class, 'store_vendor_payment'])->middleware('permission:vendors.create')->name('vendor.payments.store');
    Route::get('/vendor/bilties', [VendorController::class, 'vendor_bilties'])->middleware('permission:vendors.view')->name('vendor.bilties');
    Route::post('/vendor/bilties', [VendorController::class, 'store_vendor_bilty'])->middleware('permission:vendors.create')->name('vendor.bilties.store');
    Route::get('/vendor/{vendor}/ledger', [VendorController::class, 'ledger'])->middleware('permission:vendors.view')->name('vendor.ledger');
    Route::get('/vendor/{vendor}/balance', [VendorController::class, 'getVendorBalance'])->name('vendor.balance');
    Route::get('/vendor/{vendor}/ledger-json', [VendorController::class, 'getVendorLedgerJson'])->name('vendor.ledger.json');
    Route::get('/vendors/ajax-list', [VendorController::class, 'ajaxList'])->name('vendors.ajax-list');

    // Warehouse Routes
    // ///
    Route::get('/warehouses/get/', [WarehouseController::class, 'getWarehouses'])->name('warehouses.get');

    // ///
    Route::get('/warehouse', [WarehouseController::class, 'index'])->middleware('permission:warehouse.view');
    Route::post('/warehouse/store', [WarehouseController::class, 'store'])->middleware('permission:warehouse.create|warehouse.edit');
    Route::get('/warehouse/delete/{id}', [WarehouseController::class, 'delete'])->middleware('permission:warehouse.delete');

    // Branches
    // Branches
    Route::get('/branch', [BranchController::class, 'index'])->name('branch.index')->middleware('permission:branches.view');
    Route::post('/branch', [BranchController::class, 'store'])->name('branch.store')->middleware('permission:branches.create|branches.edit');
    Route::get('/branch/delete/{id}', [BranchController::class, 'delete'])->name('branch.delete')->middleware('permission:branches.delete');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:roles.create|roles.edit');
    Route::get('/roles/delete/{id}', [RoleController::class, 'delete'])->name('roles.delete')->middleware('permission:roles.delete');
    Route::post('/admin/roles/update-permission', [RoleController::class, 'updatePermissions'])->name('roles.update.permission')->middleware('permission:roles.edit');

    // Permissions
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('permission:permissions.view');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store')->middleware('permission:permissions.create|permissions.edit');
    Route::get('/permissions/delete/{id}', [PermissionController::class, 'delete'])->name('permission.delete')->middleware('permission:permissions.delete');

    // Users
    Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:users.view');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:users.create|users.edit');
    Route::get('/users/delete/{id}', [UserController::class, 'delete'])->name('users.delete')->middleware('permission:users.delete');
    Route::post('/admin/users/update-roles', [UserController::class, 'updateRoles'])->name('users.update.roles')->middleware('permission:users.edit');
    // Route::put('/users/{id}/roles', [UserController::class, 'updateRoles'])->name('users.update.roles');

    // Zone
    Route::get('zone', [ZoneController::class, 'index'])->middleware('permission:zones.view')->name('zone.index');
    Route::post('zones/store', [ZoneController::class, 'store'])->middleware('permission:zones.create|zones.edit')->name('zone.store');
    Route::get('zones/edit/{id}', [ZoneController::class, 'edit'])->middleware('permission:zones.edit')->name('zone.edit');
    Route::get('zones/delete/{id}', [ZoneController::class, 'destroy'])->middleware('permission:zones.delete')->name('zone.delete');

    // Sales Officer
    Route::get('sales-officers', [SalesOfficerController::class, 'index'])->middleware('permission:sales.officers.view')->name('sales.officer.index');
    Route::post('sales-officers/store', [SalesOfficerController::class, 'store'])->middleware('permission:sales.officers.create')->name('sales-officer.store');
    Route::get('sales-officers/edit/{id}', [SalesOfficerController::class, 'edit'])->middleware('permission:sales.officers.edit')->name('sales.officer.edit');
    Route::delete('sales-officers/{id}', [SalesOfficerController::class, 'destroy'])->middleware('permission:sales.officers.delete')->name('sales-officer.delete');

    // products

    route::get('/Purchase', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('Purchase.home');
    route::get('/add/Purchase', [PurchaseController::class, 'add_purchase'])->middleware('permission:purchases.create')->name('add_purchase');
    Route::get('/purchase/quick', [PurchaseController::class, 'quickCreate'])->middleware('permission:purchases.create')->name('purchase.quick_create');
    Route::post('/purchase/quick', [PurchaseController::class, 'quickStore'])->middleware('permission:purchases.create')->name('purchase.quick_store');
    Route::get('/purchase/quick-search-products', [PurchaseController::class, 'quickSearchProducts'])->middleware('permission:purchases.create')->name('purchase.quick_search_products');
    Route::post('/purchase/credit-store', [PurchaseController::class, 'storeCreditPurchase'])->middleware('permission:purchases.create')->name('purchase.credit_store');
    Route::post('/purchase/credit-update/{id}', [PurchaseController::class, 'updateCreditPurchase'])->middleware('permission:purchases.edit')->name('purchase.credit_update');
    
    // Purchase POS Routes
    Route::get('/purchase-pos', [App\Http\Controllers\PurchasePOSController::class, 'index'])->middleware('permission:purchase_pos.create')->name('purchase-pos.index');
    Route::post('/purchase-pos/store', [App\Http\Controllers\PurchasePOSController::class, 'store'])->middleware('permission:purchase_pos.create')->name('purchase-pos.store');
    route::post('/Purchase/store', [PurchaseController::class, 'store'])->middleware('permission:purchases.create|purchases.edit')->name('store.Purchase');
    Route::get('/purchase/{id}/edit', [PurchaseController::class, 'edit'])->middleware('permission:purchases.edit')->name('purchase.edit');
    Route::put('/purchase/{id}', [PurchaseController::class, 'update'])->middleware('permission:purchases.edit')->name('purchase.update');
    Route::post('/purchases/bulk-additional-discount', [PurchaseController::class, 'bulkAdditionalDiscount'])->middleware('permission:purchases.edit')->name('purchases.bulk-additional-discount');
    Route::get('/purchase/{id}/confirm', [PurchaseController::class, 'confirm'])->middleware('permission:purchases.create|purchases.edit')->name('purchase.confirm');
    Route::delete('/purchase/{id}', [PurchaseController::class, 'destroy'])->middleware('permission:purchases.delete')->name('purchase.destroy');
    Route::get('/search-products', [ProductController::class, 'searchProducts'])->name('search-products');
    Route::get('/products/ajax-search', [ProductController::class, 'ajaxSearch'])->name('products.ajax.search');
    Route::get('/get-price', [ProductController::class, 'getPrice'])->name('get-price');
    Route::get('/purchase/{id}/invoice', [PurchaseController::class, 'Invoice'])->middleware('permission:purchases.view')->name('purchase.invoice');
    Route::get('/purchase/{id}/receipt', [PurchaseController::class, 'receipt'])->middleware('permission:purchases.view')->name('purchase.receipt');

    Route::get('purchase/return', [PurchaseController::class, 'purchaseReturnIndex'])->name('purchase.return.index');
    Route::get('purchase/return/{id}/view', [PurchaseController::class, 'viewReturn'])->name('purchase.return.view');
    Route::get('purchase/return/{id}', [PurchaseController::class, 'showReturnForm'])->name('purchase.return.show');
    Route::post('purchase/return/store', [PurchaseController::class, 'storeReturn'])->name('purchase.return.store');

    // Inward Gatepass Routes
    Route::get('/InwardGatepass', [InwardgatepassController::class, 'index'])->middleware('permission:inward.gatepass.view')->name('InwardGatepass.home');
    Route::get('/add/InwardGatepass', [InwardgatepassController::class, 'create'])->middleware('permission:inward.gatepass.create')->name('add_inwardgatepass');
    Route::post('/InwardGatepass/store', [InwardgatepassController::class, 'store'])->middleware('permission:inward.gatepass.create')->name('store.InwardGatepass');
    Route::get('/InwardGatepass/{id}', [InwardgatepassController::class, 'show'])->middleware('permission:inward.gatepass.view')->name('InwardGatepass.show');

    // edit/update/delete abhi comment kiye hue hain
    Route::get('/InwardGatepass/{id}/edit', [InwardgatepassController::class, 'edit'])->middleware('permission:inward.gatepass.edit')->name('InwardGatepass.edit');
    Route::put('/InwardGatepass/{id}', [InwardgatepassController::class, 'update'])->middleware('permission:inward.gatepass.edit')->name('InwardGatepass.update');
    Route::get('/inward-gatepass/{id}/pdf', [InwardgatepassController::class, 'pdf'])->name('InwardGatepass.pdf');

    Route::delete('/InwardGatepass/{id}', [InwardgatepassController::class, 'destroy'])->middleware('permission:inward.gatepass.delete')->name('InwardGatepass.destroy');
    // Products search
    Route::get('/search-products', [InwardgatepassController::class, 'searchProducts'])->name('search-products');

    // Show Add Bill Form
    Route::get('inward-gatepass/{id}/add-bill', [PurchaseController::class, 'addBill'])->middleware('permission:inward.gatepass.create')->name('add_bill');
    // Store Bill
    Route::post('inward-gatepass/{id}/store-bill', [PurchaseController::class, 'store'])->middleware('permission:inward.gatepass.create')->name('store.bill');
    // Purchase Return Routes

    // Route::get('/fetch-product', [PurchaseController::class, 'fetchProduct'])->name('item.search');
    // Route::post('/fetch-item-details', [PurchaseController::class, 'fetchItemDetails']);
    // Route::get('/Purchase/create', function () {
    //     return view('admin_panel.purchase.add_purchase');
    // });
    // Route::get('/get-items-by-category/{categoryId}', [PurchaseController::class, 'getItemsByCategory'])->name('get-items-by-category');
    // Route::get('/get-product-details/{productName}', [ProductController::class, 'getProductDetails'])->name('get-product-details');

    // Route::get('booking/system', [SaleController::class,'booking-system'])->name('booking.index');
    Route::get('sale', [SaleController::class, 'index'])->middleware('permission:sales.view')->name('sale.index');
    Route::get('sale/create', [SaleController::class, 'addsale'])->middleware('permission:sales.create')->name('sale.add');
    Route::get('/invoice-series/fetch', [SaleController::class, 'fetchInvoiceSeries'])->name('invoice_series.fetch');
    Route::post('/invoice-series/store', [SaleController::class, 'storeInvoiceSeries'])->name('invoice_series.store');
    Route::get('/invoice-series/generate-no', [SaleController::class, 'generateInvoiceNoAjax'])->name('invoice_series.generate_no');
    Route::get('pos', [App\Http\Controllers\POSController::class, 'index'])->middleware('permission:pos.view|sales.create')->name('pos.index');
    Route::post('/pos/search-invoice', [App\Http\Controllers\POSController::class, 'searchInvoice'])->middleware('permission:sales.create')->name('pos.search_invoice');
    Route::get('/products/search', [ProductController::class, 'searchProducts'])->name('products.search');
    Route::get('/search-product-name', [SaleController::class, 'searchpname'])->name('search-product-name');
    Route::post('/sales/store', [SaleController::class, 'store'])->middleware('permission:sales.create')->name('sales.store');
    Route::post('/sales/post-final', [SaleController::class, 'postFinal'])->middleware('permission:sales.create')->name('sales.post_final');

    // Sale Return Routes - NEW SYSTEM
    Route::get('sale/return', [App\Http\Controllers\SaleReturnController::class, 'saleReturnIndex'])->middleware('permission:sales.view')->name('sale.return.index');
    Route::get('sale/return/{id}/view', [App\Http\Controllers\SaleReturnController::class, 'viewReturn'])->middleware('permission:sales.view')->name('sale.return.view');
    Route::get('sale/return/{id}', [App\Http\Controllers\SaleReturnController::class, 'showReturnForm'])->middleware('permission:sales.create')->name('sale.return.show');
    Route::post('sale/return/store', [App\Http\Controllers\SaleReturnController::class, 'processSaleReturn'])->middleware('permission:sales.create')->name('sale.return.store');

    Route::get('/sales/{id}/invoice', [SaleController::class, 'saleinvoice'])->middleware('permission:sales.view')->name('sales.invoice');
    Route::get('/sales/{id}/edit', [SaleController::class, 'saleedit'])->middleware('permission:sales.edit')->name('sales.edit');
    Route::put('/sales/{id}', [SaleController::class, 'updatesale'])->middleware('permission:sales.edit')->name('sales.update');
    Route::get('/sales/{id}/dc', [SaleController::class, 'saledc'])->middleware('permission:sales.view')->name('sales.dc');
    Route::get('/sales/{id}/dc-thermal', [SaleController::class, 'saledcThermal'])->middleware('permission:sales.view')->name('sales.dc_thermal');
    Route::get('/sales/{id}/recepit', [SaleController::class, 'salereceipt'])->middleware('permission:sales.view')->name('sales.receipt');
    Route::get('/sales/{id}/technical-doc', [SaleController::class, 'technicalDocument'])->middleware('permission:sales.view|bookings.view')->name('sales.technical_doc');
    Route::get('/sales/{id}/technical-doc/download', [SaleController::class, 'downloadTechnicalDocument'])->middleware('permission:sales.view|bookings.view')->name('sales.technical_doc.download');
    Route::post('/sales/{id}/order-status', [SaleController::class, 'updateOrderStatus'])->middleware('permission:sales.edit|bookings.edit|sales.create|bookings.create')->name('sales.update_order_status');
    Route::post('/sale/{id}/order-status', [SaleController::class, 'updateOrderStatus'])->middleware('permission:sales.edit|bookings.edit|sales.create|bookings.create');
    Route::get('/sales/{id}/delivery-details', [SaleController::class, 'getDeliveryDetails'])->middleware('permission:sales.edit|bookings.edit|sales.create|bookings.create')->name('sales.delivery_details');
    Route::post('/sales/{id}/delivery-details', [SaleController::class, 'saveDeliveryDetails'])->middleware('permission:sales.edit|bookings.edit|sales.create|bookings.create')->name('sales.save_delivery_details');

    // booking system

    Route::get('bookings', [ProductBookingController::class, 'index'])->middleware('permission:bookings.view')->name('bookings.index');
    Route::get('bookings/create', [ProductBookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
    Route::post('bookings/store', [ProductBookingController::class, 'store'])->middleware('permission:bookings.create')->name('bookings.store');
    Route::get('booking/receipt/{id}', [ProductBookingController::class, 'receipt'])->middleware('permission:bookings.view')->name('booking.receipt');
    Route::get('/sales/from-booking/{id}', [SaleController::class, 'convertFromBooking'])->name('sales.from.booking');
    Route::post('/sales/{id}/confirm', [SaleController::class, 'confirmBooking'])->middleware('permission:sales.create')->name('sales.confirm');

    // Quotations Module
    Route::redirect('/quotation', '/quotations');
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/quotations/store', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{id}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::get('/quotations/{id}/print', [QuotationController::class, 'show'])->name('quotations.print');
    Route::get('/quotations/{id}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
    Route::put('/quotations/{id}', [QuotationController::class, 'update'])->name('quotations.update');
    Route::delete('/quotations/{id}', [QuotationController::class, 'destroy'])->name('quotations.destroy');
    Route::match(['get', 'post'], '/quotations/{id}/convert-to-order', [QuotationController::class, 'convertToOrder'])->name('quotations.convert_to_order');

    // Repairing & Service Module
    Route::get('/repairs', [\App\Http\Controllers\RepairController::class, 'index'])->name('repair.index');
    Route::get('/repairs/create', [\App\Http\Controllers\RepairController::class, 'create'])->name('repair.create');
    Route::post('/repairs/store', [\App\Http\Controllers\RepairController::class, 'store'])->name('repair.store');
    Route::get('/repairs/{id}', [\App\Http\Controllers\RepairController::class, 'show'])->name('repair.show');
    Route::get('/repairs/{id}/edit', [\App\Http\Controllers\RepairController::class, 'edit'])->name('repairs.edit');
    Route::match(['put', 'patch', 'post'], '/repairs/{id}/update', [\App\Http\Controllers\RepairController::class, 'update'])->name('repairs.update');
    Route::post('/repairs/{id}/status', [\App\Http\Controllers\RepairController::class, 'updateStatus'])->name('repair.status.update');
    Route::post('/repairs/{id}/deliver', [\App\Http\Controllers\RepairController::class, 'deliver'])->name('repair.deliver');
    Route::delete('/repairs/{id}', [\App\Http\Controllers\RepairController::class, 'destroy'])->name('repair.destroy');

    // web.php
    Route::get('/warehouse-stock-quantity', [StockTransferController::class, 'getStockQuantity'])->middleware('permission:stock.transfer.view')->name('warehouse.stock.quantity');
    Route::get('/get-products-by-warehouse', [StockTransferController::class, 'getProductsByWarehouse'])->middleware('permission:stock.transfer.view')->name('get.products.by.warehouse');

    // narratiions
    Route::get('/get-customers-by-type', [CustomerController::class, 'getByType'])->middleware('permission:customers.view');
    Route::resource('warehouse_stocks', WarehouseStockController::class)->except(['create', 'edit'])->middleware(['permission:warehouse.stock.view']);

    // Warehouse Stock AJAX Extensions
    Route::get('/warehouse-stock/search-products', [WarehouseStockController::class, 'searchProducts'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.search-products');

    Route::get('/warehouse-stock/search-warehouses', [WarehouseStockController::class, 'searchWarehouses'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.search-warehouses');

    Route::get('/warehouse-stock/get-current', [WarehouseStockController::class, 'getWarehouseStock'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.get-stock');

    Route::get('/warehouse-stock/{id}/edit-data', [WarehouseStockController::class, 'editData'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.edit-data');

    Route::resource('stock_transfers', StockTransferController::class)->middleware(['permission:stock.transfer.view']);
    
    // Stock Adjustments
    Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock_adjustments.index');
    Route::get('/stock-adjustments/create', [StockAdjustmentController::class, 'create'])->name('stock_adjustments.create');
    Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock_adjustments.store');
    Route::post('/stock-adjustments/store-batch', [StockAdjustmentController::class, 'storeBatch'])->name('stock_adjustments.store_batch');
    Route::get('/stock-adjustments/product-variants/{productId}', [StockAdjustmentController::class, 'getProductVariants'])->name('stock_adjustments.product_variants');
    
    // Material Usage / Production Issue
    Route::get('/material-usage', [MaterialUsageController::class, 'index'])->middleware(['permission:material.usage.view'])->name('material_usage.index');
    Route::get('/material-usage/create', [MaterialUsageController::class, 'create'])->middleware(['permission:material.usage.create'])->name('material_usage.create');
    Route::post('/material-usage/store', [MaterialUsageController::class, 'store'])->middleware(['permission:material.usage.create'])->name('material_usage.store');
    Route::get('/material-usage/get-stock', [MaterialUsageController::class, 'getRawMaterialStock'])->middleware(['permission:material.usage.create'])->name('material_usage.get_stock');
    Route::get('/material-usage/{id}', [MaterialUsageController::class, 'show'])->middleware(['permission:material.usage.view'])->name('material_usage.show');
    Route::get('/material-usage/{id}/edit', [MaterialUsageController::class, 'edit'])->name('material_usage.edit');
    Route::post('/material-usage/{id}/update', [MaterialUsageController::class, 'update'])->name('material_usage.update');
    Route::delete('/material-usage/{id}', [MaterialUsageController::class, 'destroy'])->middleware(['permission:material.usage.delete'])->name('material_usage.destroy');
    Route::get('/reports/material-usage', [MaterialUsageController::class, 'report'])->middleware(['permission:material.usage.report.view'])->name('report.material_usage');
    // //////////
    Route::get('/get-stock/{product}', [StocksController::class, 'getStock'])
        ->name('get.stock');
    // ////////
    Route::get('/narrations', [NarrationController::class, 'index'])->name('narrations.index')->middleware('permission:narrations.view');
    Route::get('/narrations/fetch', [NarrationController::class, 'fetch'])->name('narrations.fetch');
    Route::post('/narrations', [NarrationController::class, 'store'])->name('narrations.store')->middleware('permission:narrations.create');
    Route::delete('/narrations/{narration}', [NarrationController::class, 'destroy'])->name('narrations.destroy')->middleware('permission:narrations.delete');
    Route::get('vouchers/{type}', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::post('vouchers/store', [VoucherController::class, 'store'])->name('vouchers.store');
    Route::get('/view_all', [AccountsHeadController::class, 'index'])->name('view_all');
    Route::get('/accounts/{id}/ledger', [AccountsHeadController::class, 'showLedger'])->name('accounts.ledger');

    // Vouchers (Receipts, Payments, Expenses)
    Route::get('/all_recepit_vochers', [VoucherController::class, 'all_recepit_vochers'])->name('all_recepit_vochers');
    Route::get('/recepit_vochers', [VoucherController::class, 'recepit_vochers'])->name('recepit_vochers');
    Route::post('/store_rec_vochers', [VoucherController::class, 'store_rec_vochers'])->name('store_rec_vochers');
    Route::get('/print/{id}', [VoucherController::class, 'print'])->name('print');
    Route::get('/recepit_vochers/edit/{id}', [VoucherController::class, 'edit_rec_vochers'])->name('edit_rec_vochers');
    Route::post('/recepit_vochers/update/{id}', [VoucherController::class, 'update_rec_vochers'])->name('update_rec_vochers');

    Route::get('/all_Payment_vochers', [VoucherController::class, 'all_Payment_vochers'])->name('all_Payment_vochers');
    Route::get('/Payment_vochers', [VoucherController::class, 'Payment_vochers'])->name('Payment_vochers');
    Route::post('/store_Pay_vochers', [VoucherController::class, 'store_Pay_vochers'])->name('store_Pay_vochers');
    Route::get('/Paymentprint/{id}', [VoucherController::class, 'Paymentprint'])->name('Paymentprint');
    Route::get('/Payment_vochers/edit/{id}', [VoucherController::class, 'edit_Pay_vochers'])->name('edit_Pay_vochers');
    Route::post('/Payment_vochers/update/{id}', [VoucherController::class, 'update_Pay_vochers'])->name('update_Pay_vochers');

    Route::get('/all_expense_vochers', [VoucherController::class, 'all_expense_vochers'])->name('all_expense_vochers');
    Route::get('/expense_vochers', [VoucherController::class, 'expense_vochers'])->name('expense_vochers');
    Route::post('/store_expense_vochers', [VoucherController::class, 'store_expense_vochers'])->name('store_expense_vochers');
    Route::get('/expenseprint/{id}', [VoucherController::class, 'expenseprint'])->name('expenseprint');

    // AJAX helpers for vouchers
    Route::get('/get-accounts-by-head/{id}', [VoucherController::class, 'getAccountsByHead'])->name('get.accounts.by.head');
    Route::get('/getOpeningBalance/{type}/{id}', [VoucherController::class, 'getOpeningBalance'])->name('get.opening.balance');
    Route::get('/party-list', [VoucherController::class, 'partyList'])->name('party.list');
    Route::get('/receipt-vouchers/fetch', [VoucherController::class, 'fetchReceiptVouchers'])->name('receipt_vouchers.fetch');
    Route::get('/customer/{id}/due-invoices', [VoucherController::class, 'getCustomerDueInvoices'])->name('customer.due.invoices');

    Route::post('/accounts-head/store', [AccountsHeadController::class, 'storeHead'])->name('account-heads.store');
    Route::post('/accounts-head/{id}/update', [AccountsHeadController::class, 'updateHead'])->name('account-heads.update');
    Route::post('/accounts-head/{id}/delete', [AccountsHeadController::class, 'deleteHead'])->name('account-heads.delete');
    Route::post('/accounts/store', [AccountsHeadController::class, 'storeAccount'])->name('accounts.store');
    Route::post('/accounts/{id}/update', [AccountsHeadController::class, 'updateAccount'])->name('accounts.update');
    Route::post('/accounts/{id}/toggle-status', [AccountsHeadController::class, 'toggleStatus'])->name('accounts.toggleStatus');

    // reporting routes
    Route::get('/report/recovery', [ReportingController::class, 'recovery_report'])->name('report.recovery');
    Route::get('/report/recovery-fetch', [ReportingController::class, 'fetch_recovery'])->name('report.recovery.fetch');
    
    Route::get('/report/payable', [ReportingController::class, 'payable_report'])->name('report.payable');
    Route::get('/report/payable-fetch', [ReportingController::class, 'fetch_payable'])->name('report.payable.fetch');
    
    Route::get('/report/parties-balance', [ReportingController::class, 'parties_balance_report'])->name('report.parties_balance');
    Route::get('/report/parties-balance-fetch', [ReportingController::class, 'fetch_parties_balance'])->name('report.parties_balance.fetch');
    
    Route::get('/report/aging', [ReportingController::class, 'aging_report'])->name('report.aging');
    Route::get('/report/aging-fetch', [ReportingController::class, 'fetch_aging'])->name('report.aging.fetch');
    
    Route::get('/report/executive', [ReportingController::class, 'executive_report'])->middleware('permission:executive.report.view')->name('report.executive');
    Route::get('/report/executive-fetch', [ReportingController::class, 'fetch_executive_report'])->middleware('permission:executive.report.view')->name('report.executive.fetch');
    
    Route::get('/report/balance-sheet', [ReportingController::class, 'balance_sheet_report'])->name('report.balance_sheet');
    Route::get('/report/balance-sheet-fetch', [ReportingController::class, 'fetch_balance_sheet'])->name('report.balance_sheet.fetch');

    Route::get('/report/item-stock', [ReportingController::class, 'item_stock_report'])->middleware('permission:item.stock.report.view')->name('report.item_stock');
    Route::post('/report/item-stock-fetch', [ReportingController::class, 'fetchItemStock'])->middleware('permission:item.stock.report.view')->name('report.item_stock.fetch');
    Route::get('/report/item-stock-history/{productId}', [ReportingController::class, 'fetchProductHistory'])->middleware('permission:item.stock.report.view')->name('report.item_stock.history');

    Route::get('report/purchase', [ReportingController::class, 'purchase_report'])->middleware('permission:purchase.report.view')->name('report.purchase');
    Route::post('report/purchase/fetch', [ReportingController::class, 'fetchPurchaseReport'])->middleware('permission:purchase.report.view')->name('report.purchase.fetch');

    Route::get('report/sale', [ReportingController::class, 'sale_report'])->middleware('permission:sale.report.view')->name('report.sale');
    Route::get('report/sale/fetch', [ReportingController::class, 'fetchsaleReport'])->middleware('permission:sale.report.view')->name('report.sale.fetch');

    Route::get('report/product-sale-customer-wise', [ReportingController::class, 'product_sale_customer_wise_report'])->middleware('permission:sale.report.view')->name('report.product_sale_customer_wise');
    Route::get('report/product-sale-customer-wise/fetch', [ReportingController::class, 'fetchProductSaleCustomerWise'])->middleware('permission:sale.report.view')->name('report.product_sale_customer_wise.fetch');

    Route::get('report/customer/ledger', [ReportingController::class, 'customer_ledger_report'])->middleware('permission:customer.ledger.view')->name('report.customer.ledger');
    Route::get('report/customer-ledger/fetch', [ReportingController::class, 'fetch_customer_ledger'])->middleware('permission:customer.ledger.view')->name('report.customer.ledger.fetch');

    Route::get('report/profit-loss', [ReportingController::class, 'profit_loss_report'])->middleware('permission:profit.loss.report.view')->name('report.profit_loss');
    Route::post('report/profit-loss/fetch', [ReportingController::class, 'fetchProfitLoss'])->middleware('permission:profit.loss.report.view')->name('report.profit_loss.fetch');

    Route::get('report/vendor/ledger', [ReportingController::class, 'vendor_ledger_report'])->middleware('permission:vendor.ledger.view')->name('report.vendor.ledger');
    Route::get('report/vendor-ledger/fetch', [ReportingController::class, 'fetch_vendor_ledger'])->middleware('permission:vendor.ledger.view')->name('report.vendor.ledger.fetch');

    Route::get('report/employee/ledger', [\App\Http\Controllers\Hr\PayrollController::class, 'employeeLedger'])->middleware('permission:hr.payroll.view')->name('report.employee-ledger');
    Route::get('report/employee-ledger/fetch', [\App\Http\Controllers\Hr\PayrollController::class, 'employeeLedger'])->middleware('permission:hr.payroll.view')->name('report.employee-ledger.fetch');
    Route::get('hr/payroll/employee-ledger', [\App\Http\Controllers\Hr\PayrollController::class, 'employeeLedger'])->middleware('permission:hr.payroll.view')->name('payroll.employee-ledger');
    Route::get('hr/payroll/print-employee-ledger', [\App\Http\Controllers\Hr\PayrollController::class, 'printEmployeeLedger'])->middleware('permission:hr.payroll.view')->name('payroll.print-employee-ledger');

    Route::get('reports/onhand', [ReportingController::class, 'onhand'])->middleware('permission:inventory.onhand.view')->name('reports.onhand');

    // Return modules list for permission dropdowns (AJAX)
    Route::get('/modules/list', function () {
        return response()->json(\Illuminate\Support\Facades\DB::table('modules')->pluck('name'));
    })->name('modules.list');

    // Settings & Notifications
    Route::get('/settings', [App\Http\Controllers\SettingsController::class, 'index'])->middleware('permission:settings.view|settings.read')->name('settings.index');
    Route::post('/settings', [App\Http\Controllers\SettingsController::class, 'update'])->middleware('permission:settings.edit|settings.update')->name('settings.update');
    Route::get('/settings/db-backup', [App\Http\Controllers\SettingsController::class, 'downloadDbBackup'])->middleware('permission:settings.view|settings.read|settings.edit')->name('settings.db_backup');

    // Website Settings
    Route::get('/website-settings', [App\Http\Controllers\WebsiteSettingsController::class, 'index'])->middleware('permission:website-settings.view')->name('website_settings.index');
    Route::post('/website-settings', [App\Http\Controllers\WebsiteSettingsController::class, 'update'])->middleware('permission:website-settings.edit|website-settings.update|website-settings.create|website-settings.delete|website-settings.upload_manage')->name('website_settings.update');
    Route::post('/website-settings/categories', [App\Http\Controllers\WebsiteSettingsController::class, 'updateCategories'])->middleware('permission:website-settings.edit|website-settings.update|website-settings.create|website-settings.delete|website-settings.upload_manage')->name('website_settings.categories.update');

    // Web Orders
    Route::get('/web-orders', [App\Http\Controllers\WebOrderController::class, 'index'])->middleware('permission:web_orders.view|web_orders.read')->name('web_orders.index');
    Route::get('/web-orders/dashboard', [App\Http\Controllers\WebOrderController::class, 'dashboard'])->middleware('permission:web_orders.view|web_orders.read')->name('web_orders.dashboard');
    Route::get('/web-orders/{id}', [App\Http\Controllers\WebOrderController::class, 'show'])->middleware('permission:web_orders.view|web_orders.read')->name('web_orders.show');
    Route::post('/web-orders/{id}/status', [App\Http\Controllers\WebOrderController::class, 'updateStatus'])->middleware('permission:web_orders.edit')->name('web_orders.status');
    Route::post('/web-orders/{id}/verify-payment', [App\Http\Controllers\WebOrderController::class, 'verifyPayment'])->middleware('permission:web_orders.edit')->name('web_orders.verify_payment');

    // Web Products (Quick Manage)
    Route::get('/web-products', [App\Http\Controllers\WebProductController::class, 'index'])->middleware('permission:web_products.view|web_products.read')->name('web_products.index');
    Route::post('/web-products/ajax-update', [App\Http\Controllers\WebProductController::class, 'updateAjax'])->middleware('permission:web_products.edit')->name('web_products.update_ajax');
    Route::get('/web-products/{id}/settings', [App\Http\Controllers\WebProductController::class, 'getWebSettings'])->middleware('permission:web_products.view|web_products.read')->name('web_products.get_settings');
    Route::post('/web-products/{id}/settings', [App\Http\Controllers\WebProductController::class, 'updateWebSettings'])->middleware('permission:web_products.edit')->name('web_products.update_settings');

    // Coupons
    Route::get('/coupons', [App\Http\Controllers\CouponController::class, 'index'])->middleware('permission:coupons.view|coupons.read')->name('admin.coupons.index');
    Route::post('/coupons', [App\Http\Controllers\CouponController::class, 'store'])->middleware('permission:coupons.create|coupons.add')->name('admin.coupons.store');
    Route::put('/coupons/{coupon}', [App\Http\Controllers\CouponController::class, 'update'])->middleware('permission:coupons.edit')->name('admin.coupons.update');
    Route::delete('/coupons/{coupon}', [App\Http\Controllers\CouponController::class, 'destroy'])->middleware('permission:coupons.delete')->name('admin.coupons.destroy');

    // Web Users (Separate Module)
    Route::get('/web-users', [App\Http\Controllers\WebUserController::class, 'index'])->middleware('permission:web_users.view|web_users.read')->name('web_users.index');
    Route::delete('/web-users/{id}', [App\Http\Controllers\WebUserController::class, 'destroy'])->middleware('permission:web_users.delete')->name('web_users.destroy');

    // Return Policy Settings
    Route::get('/settings/return-policy', [App\Http\Controllers\SettingsController::class, 'returnSettings'])->middleware('permission:settings.view|settings.read')->name('settings.return-policy');
    Route::post('/settings/return-policy', [App\Http\Controllers\SettingsController::class, 'updateReturnSettings'])->middleware('permission:settings.edit|settings.update')->name('settings.return-policy.update');

    // Return Approvers Management
    Route::get('/settings/return-approvers', [App\Http\Controllers\SettingsController::class, 'returnApprovers'])->middleware('permission:settings.view|settings.read')->name('settings.return-approvers');
    Route::post('/settings/return-approvers/update', [App\Http\Controllers\SettingsController::class, 'updateReturnApprovers'])->middleware('permission:settings.edit|settings.update')->name('settings.return-approvers.update');

    Route::get('/notifications', [App\Http\Controllers\SystemNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/count', [App\Http\Controllers\SettingsController::class, 'notificationCount'])->name('notifications.count');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\SettingsController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [App\Http\Controllers\SettingsController::class, 'markAllAsRead'])->name('notifications.readAll');

    // Checkbook / Cashbook
    Route::get('/checkbook', [\App\Http\Controllers\CheckbookController::class, 'index'])->name('checkbook.index');
    Route::get('/checkbook/transactions', [\App\Http\Controllers\CheckbookController::class, 'transactions'])->name('checkbook.transactions');
    Route::post('/day-closing/open', [\App\Http\Controllers\CheckbookController::class, 'openDay'])->name('day-closing.open');
    Route::post('/day-closing/close', [\App\Http\Controllers\CheckbookController::class, 'closeDay'])->name('day-closing.close');
    Route::post('/drawer-transaction/store', [\App\Http\Controllers\CheckbookController::class, 'storeDrawerTransaction'])->name('drawer-transaction.store');
    Route::post('/drawer-transaction/{id}/return', [\App\Http\Controllers\CheckbookController::class, 'returnDrawerTransaction'])->name('drawer-transaction.return');

    // ============================================================
    // MANUFACTURING PURCHASE MANAGEMENT MODULE
    // ============================================================

    // Purchase Requisitions (PR)
    Route::get('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'index'])
        ->middleware('permission:purchase.requisitions.view|purchases.view')->name('purchase-requisitions.index');
    Route::get('/purchase-requisitions/create', [\App\Http\Controllers\PurchaseRequisitionController::class, 'create'])
        ->middleware('permission:purchase.requisitions.create|purchases.create')->name('purchase-requisitions.create');
    Route::post('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'store'])
        ->middleware('permission:purchase.requisitions.create|purchases.create')->name('purchase-requisitions.store');
    Route::get('/purchase-requisitions/{id}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'show'])
        ->middleware('permission:purchase.requisitions.view|purchases.view')->name('purchase-requisitions.show');
    Route::post('/purchase-requisitions/{id}/approve', [\App\Http\Controllers\PurchaseRequisitionController::class, 'approve'])
        ->middleware('permission:purchase.requisitions.edit|purchases.edit')->name('purchase-requisitions.approve');
    Route::post('/purchase-requisitions/{id}/reject', [\App\Http\Controllers\PurchaseRequisitionController::class, 'reject'])
        ->middleware('permission:purchase.requisitions.edit|purchases.edit')->name('purchase-requisitions.reject');
    Route::get('/purchase-requisitions/{id}/convert-to-po', [\App\Http\Controllers\PurchaseRequisitionController::class, 'convertToPO'])
        ->middleware('permission:purchase.requisitions.create|purchases.create')->name('purchase-requisitions.convert-to-po');
    Route::delete('/purchase-requisitions/{id}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'destroy'])
        ->middleware('permission:purchase.requisitions.delete|purchases.delete')->name('purchase-requisitions.destroy');

    // GRN (Goods Received Note)
    Route::get('/grn', [\App\Http\Controllers\GrnController::class, 'index'])
        ->middleware('permission:grn.view|purchases.view')->name('grn.index');
    Route::get('/grn/create', [\App\Http\Controllers\GrnController::class, 'create'])
        ->middleware('permission:purchases.create')->name('grn.create');
    Route::post('/grn', [\App\Http\Controllers\GrnController::class, 'store'])
        ->middleware('permission:purchases.create')->name('grn.store');
    Route::get('/grn/{id}', [\App\Http\Controllers\GrnController::class, 'show'])
        ->middleware('permission:purchases.view')->name('grn.show');
    Route::post('/grn/{id}/qc-reject', [\App\Http\Controllers\GrnController::class, 'qcReject'])
        ->middleware('permission:purchases.edit')->name('grn.qc-reject');
    Route::post('/grn/{grnId}/debit-note', [\App\Http\Controllers\GrnController::class, 'createDebitNote'])
        ->middleware('permission:purchases.create')->name('grn.create-debit-note');
    Route::delete('/grn/{id}', [\App\Http\Controllers\GrnController::class, 'destroy'])
        ->middleware('permission:purchases.delete')->name('grn.destroy');

    // Import Shipment Costs / Landed Cost Calculator
    Route::get('/import-costs/{purchaseId}', [\App\Http\Controllers\ImportShipmentCostController::class, 'show'])
        ->middleware('permission:purchases.view')->name('import-costs.show');
    Route::post('/import-costs/{purchaseId}', [\App\Http\Controllers\ImportShipmentCostController::class, 'store'])
        ->middleware('permission:purchases.edit')->name('import-costs.store');
    Route::get('/import-costs/{purchaseId}/calculate', [\App\Http\Controllers\ImportShipmentCostController::class, 'calculate'])
        ->middleware('permission:purchases.view')->name('import-costs.calculate');

    // Purchase PO AJAX helpers (for PO items load in GRN)
    Route::get('/purchase/{id}/items-json', [\App\Http\Controllers\PurchaseController::class, 'getItemsJson'])
        ->middleware('permission:purchases.view')->name('purchase.items-json');

    // ============================================================
    // REPAIRING & SERVICE MANAGEMENT MODULE
    // ============================================================
    Route::get('/repair', [\App\Http\Controllers\RepairController::class, 'index'])->name('repair.index');
    Route::get('/repair/create', [\App\Http\Controllers\RepairController::class, 'create'])->name('repair.create');
    Route::post('/repair', [\App\Http\Controllers\RepairController::class, 'store'])->name('repair.store');
    Route::get('/repair/{id}', [\App\Http\Controllers\RepairController::class, 'show'])->name('repair.show');
    Route::get('/repair/{id}/edit', [\App\Http\Controllers\RepairController::class, 'edit'])->name('repair.edit');
    Route::match(['put', 'patch', 'post'], '/repair/{id}/update', [\App\Http\Controllers\RepairController::class, 'update'])->name('repair.update');
    Route::post('/repair/{id}/status', [\App\Http\Controllers\RepairController::class, 'updateStatus'])->name('repair.status.update');
    Route::post('/repair/{id}/deliver', [\App\Http\Controllers\RepairController::class, 'deliver'])->name('repair.deliver');
    Route::delete('/repair/{id}', [\App\Http\Controllers\RepairController::class, 'destroy'])->name('repair.destroy');
    Route::get('/repair/{id}/print-thermal', [\App\Http\Controllers\RepairController::class, 'printThermal'])->name('repair.print.thermal');
    Route::get('/repair/{id}/print-a4', [\App\Http\Controllers\RepairController::class, 'printA4'])->name('repair.print.a4');
    Route::get('/repair/{id}/print-jobsheet', [\App\Http\Controllers\RepairController::class, 'printJobSheet'])->name('repair.print.jobsheet');
    Route::post('/repair/{id}/save-a4', [\App\Http\Controllers\RepairController::class, 'saveA4'])->name('repair.save.a4');
    Route::post('/repair/{id}/toggle-foc', [\App\Http\Controllers\RepairController::class, 'toggleFoc'])->name('repair.toggle_foc');

});
// Temporary debug route to inspect authenticated user's roles & permissions (remove after use)
Route::get('/debug-perms', function () {
    $u = auth()->user();
    if (! $u) {
        return response()->json(['error' => 'not_authenticated'], 401);
    }

    return response()->json([
        'user' => $u->only('id', 'name', 'email'),
        'roles' => $u->getRoleNames(),
        'permissions' => $u->getAllPermissions()->pluck('name'),
        'can_products_read' => $u->can('products.read'),
        'can_any_products_or_users' => $u->canAny(['products.read', 'users.read']),
    ]);
})->middleware('auth');

Route::get('/notifications/fetch', [\App\Http\Controllers\SystemNotificationController::class, 'fetch'])
    ->middleware('auth')
    ->name('notifications.fetch');

require __DIR__.'/auth.php';

require __DIR__.'/hr.php';

// Route aliases for Payroll Ledger
Route::middleware(['auth', 'permission:hr.payroll.view'])->group(function () {
    Route::get('payroll/employee-ledger', [\App\Http\Controllers\Hr\PayrollController::class, 'employeeLedger'])->name('payroll.employee-ledger');
    Route::get('payroll/print-employee-ledger', [\App\Http\Controllers\Hr\PayrollController::class, 'printEmployeeLedger'])->name('payroll.print-employee-ledger');
});
