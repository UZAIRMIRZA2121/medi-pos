<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\StaffAuthController;
    
// License activation (reachable while the app is locked)
Route::get('/license', [App\Http\Controllers\LicenseController::class, 'show'])->name('license.show');
Route::post('/license/activate', [App\Http\Controllers\LicenseController::class, 'activate'])->name('license.activate')->middleware('throttle:10,1');
Route::post('/license/check', [App\Http\Controllers\LicenseController::class, 'checkOnline'])->name('license.check')->middleware('throttle:6,1');
Route::post('/license/request', [App\Http\Controllers\LicenseController::class, 'requestLicense'])->name('license.request')->middleware('throttle:5,1');
Route::post('/license/fetch', [App\Http\Controllers\LicenseController::class, 'fetchLicense'])->name('license.fetch')->middleware('throttle:10,1');
Route::post('/license/request/cancel', [App\Http\Controllers\LicenseController::class, 'cancelRequest'])->name('license.request.cancel');

// Restore a backup from the login page: only on a desktop (SQLite) install with no users yet.
Route::post('/backup/restore-offline', [App\Http\Controllers\BackupController::class, 'restoreOffline'])->name('backup.restore-offline')->middleware('throttle:5,1');

Route::get('/fix-cache', function() {
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    return "All caches cleared!";
});


// Staff Login
Route::get('staff/login', [StaffAuthController::class, 'showLoginForm'])->name('staff.login');
Route::post('staff/login', [StaffAuthController::class, 'login'])->name('staff.login.submit');



Route::get('/', function () {
    $packages = \App\Models\Package::where('id', '!=', 1)->where('status', 'active')->orderBy('sort_order', 'asc')->get();
    return view('welcome', compact('packages')); 
});

Route::get('/package/{slug}', function ($slug) {
    $package = \App\Models\Package::where('slug', $slug)->firstOrFail();
    return view('package', compact('package'));
})->name('package.show');

Route::get('/privacy', function () {
    return view('privacy');
})->name('privacy');

Route::get('/terms', function () {
    return view('terms');
})->name('terms');

Route::get('/home', function () {
    if (auth()->check()) {
        if (auth()->user()->type === 'admin') {
            return redirect()->route('admin.users.index');
        }
        if (auth()->user()->type === 'seller') {
            return redirect()->route('seller.dashboard');
        }
        
        if (session()->has('staff_id')) {
            $staff = \App\Models\Staff::find(session('staff_id'));
            if ($staff) {
                $privs = is_string($staff->privileges) ? json_decode($staff->privileges, true) : $staff->privileges;
                $privs = $privs ?? [];
                if (!in_array('dashboard', $privs)) {
                    $routeMap = [
                        'pos' => 'pos.index',
                        'invoices' => 'invoices.index',
                        'sales_history' => 'sales.index',
                        'expenses' => 'expenses.index',
                        'medicines' => 'medicines.index',
                        'categories' => 'categories.index',
                        'alerts' => 'alerts.index',
                        'purchase_orders' => 'purchase_orders.index',
                        'returns' => 'returns.index',
                        'suppliers' => 'suppliers.index',
                        'customers' => 'customers.index',
                        'staff' => 'staff.index',
                        'settings_store' => 'settings.store',
                        'profile' => 'profile.edit',
                    ];
                    foreach ($privs as $p) {
                        if (isset($routeMap[$p])) {
                            return redirect()->route($routeMap[$p]);
                        }
                    }
                }
            }
        }
        
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::middleware(['auth', 'role:store,cashier', 'subscription.active'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard')->middleware('privilege:dashboard');
    Route::get('/pos', [App\Http\Controllers\PosController::class, 'index'])->name('pos.index')->middleware('privilege:pos');
    Route::post('/pos/checkout', [App\Http\Controllers\PosController::class, 'checkout'])->name('pos.checkout')->middleware('privilege:pos');
    Route::post('/pos/expense', [App\Http\Controllers\ExpenseController::class, 'store'])->name('pos.expense.store')->middleware('privilege:pos');
    
    // Shift Routes
    Route::post('/pos/shift/open', [App\Http\Controllers\ShiftController::class, 'open'])->name('shifts.open')->middleware('privilege:pos');
    Route::post('/pos/shift/close', [App\Http\Controllers\ShiftController::class, 'close'])->name('shifts.close')->middleware('privilege:pos');
    Route::get('/pos/shift/summary', [App\Http\Controllers\ShiftController::class, 'summary'])->name('shifts.summary')->middleware('privilege:pos');
    Route::get('/shifts', [App\Http\Controllers\ShiftController::class, 'index'])->name('shifts.index')->middleware('privilege:pos');
    Route::get('/shifts/{id}', [App\Http\Controllers\ShiftController::class, 'show'])->name('shifts.show')->middleware('privilege:pos');

    Route::resource('expenses', App\Http\Controllers\ExpenseController::class)->except(['create', 'show', 'edit'])->middleware('privilege:expenses');
    Route::patch('/expenses/{expense}/status', [App\Http\Controllers\ExpenseController::class, 'updateStatus'])->name('expenses.updateStatus')->middleware('privilege:expenses');
    Route::get('/sales', [App\Http\Controllers\SaleController::class, 'index'])->name('sales.index')->middleware('privilege:sales_history');
    Route::get('/invoices', [App\Http\Controllers\SaleController::class, 'invoices'])->name('invoices.index')->middleware('privilege:invoices');

    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit')->middleware('privilege:profile');
    Route::post('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update')->middleware('privilege:profile');
});

Route::middleware(['auth', 'role:store', 'subscription.active'])->group(function () {
    Route::resource('categories', App\Http\Controllers\CategoryController::class)->middleware('privilege:categories');
    Route::resource('medicines', App\Http\Controllers\MedicineController::class)->middleware('privilege:medicines');
    Route::post('/medicines/{medicine}/wastage', [App\Http\Controllers\MedicineController::class, 'wastage'])->name('medicines.wastage')->middleware('privilege:medicines');
    Route::resource('suppliers', App\Http\Controllers\SupplierController::class)->middleware('privilege:suppliers');
    Route::resource('customers', App\Http\Controllers\CustomerController::class)->middleware('privilege:customers');
    Route::get('/customers/{customer}/ledger', [App\Http\Controllers\CustomerLedgerController::class, 'index'])->name('customers.ledger')->middleware('privilege:customers');
    Route::post('/customers/{customer}/ledger/payment', [App\Http\Controllers\CustomerLedgerController::class, 'addPayment'])->name('customers.ledger.payment')->middleware('privilege:customers');
    Route::post('/customers/{customer}/ledger/add-balance', [App\Http\Controllers\CustomerLedgerController::class, 'addBalance'])->name('customers.ledger.add_balance')->middleware('privilege:customers');
    Route::post('/customers/{customer}/ledger/refund', [App\Http\Controllers\CustomerLedgerController::class, 'refundPayment'])->name('customers.ledger.refund')->middleware('privilege:customers');
    Route::put('/customers/{customer}/ledger/{ledger}', [App\Http\Controllers\CustomerLedgerController::class, 'update'])->name('customers.ledger.update')->middleware('privilege:customers');
    Route::delete('/customers/{customer}/ledger/{ledger}', [App\Http\Controllers\CustomerLedgerController::class, 'destroy'])->name('customers.ledger.destroy')->middleware('privilege:customers');
    Route::resource('staff', App\Http\Controllers\StaffController::class)->middleware('privilege:staff');
    
    Route::get('/alerts', [App\Http\Controllers\AlertController::class, 'index'])->name('alerts.index')->middleware('privilege:alerts');
    Route::get('/purchase-orders', [App\Http\Controllers\PurchaseOrderController::class, 'index'])->name('purchase_orders.index')->middleware('privilege:purchase_orders');
    Route::post('/purchase-orders', [App\Http\Controllers\PurchaseOrderController::class, 'store'])->name('purchase_orders.store')->middleware('privilege:purchase_orders');
    Route::get('/purchase-orders/{id}', [App\Http\Controllers\PurchaseOrderController::class, 'show'])->name('purchase_orders.show')->middleware('privilege:purchase_orders');
    Route::put('/purchase-orders/{id}', [App\Http\Controllers\PurchaseOrderController::class, 'update'])->name('purchase_orders.update')->middleware('privilege:purchase_orders');
    Route::delete('/purchase-orders/{id}', [App\Http\Controllers\PurchaseOrderController::class, 'destroy'])->name('purchase_orders.destroy')->middleware('privilege:purchase_orders');
    Route::post('/purchase-orders/{id}/receive', [App\Http\Controllers\PurchaseOrderController::class, 'receive'])->name('purchase_orders.receive')->middleware('privilege:purchase_orders');


    Route::get('/settings/print', [App\Http\Controllers\PrintSettingController::class, 'index'])->name('settings.print')->middleware('privilege:settings_store');
    Route::post('/settings/print', [App\Http\Controllers\PrintSettingController::class, 'store'])->name('settings.print.store')->middleware('privilege:settings_store');

    Route::get('/settings/store', [App\Http\Controllers\StoreSettingController::class, 'index'])->name('settings.store')->middleware('privilege:settings_store');
    Route::post('/settings/store', [App\Http\Controllers\StoreSettingController::class, 'store'])->name('settings.store.store')->middleware('privilege:settings_store');
    Route::post('/settings/whatsapp', [App\Http\Controllers\StoreSettingController::class, 'whatsappStore'])->name('settings.whatsapp.store')->middleware('privilege:settings_store');
    Route::post('/settings/whatsapp/test', [App\Http\Controllers\StoreSettingController::class, 'testWhatsApp'])->name('settings.whatsapp.test')->middleware('privilege:settings_store');
    Route::delete('/settings/store/qr', [App\Http\Controllers\StoreSettingController::class, 'removeQrCode'])->name('settings.store.qr.remove')->middleware('privilege:settings_store');

    Route::get('/update/check', [App\Http\Controllers\UpdateController::class, 'check'])->name('update.check')->middleware('privilege:settings_store');
    Route::post('/update/apply', [App\Http\Controllers\UpdateController::class, 'apply'])->name('update.apply')->middleware('privilege:settings_store');

    Route::get('/settings/backup/download', [App\Http\Controllers\BackupController::class, 'download'])->name('settings.backup.download')->middleware('privilege:settings_store');
    Route::post('/settings/backup/restore', [App\Http\Controllers\BackupController::class, 'restore'])->name('settings.backup.restore')->middleware('privilege:settings_store');
    Route::post('/settings/backup/auto', [App\Http\Controllers\BackupController::class, 'saveAuto'])->name('settings.backup.auto')->middleware('privilege:settings_store');
    Route::post('/settings/backup/now', [App\Http\Controllers\BackupController::class, 'backupNow'])->name('settings.backup.now')->middleware('privilege:settings_store');
    Route::post('/settings/backup/pick-folder', [App\Http\Controllers\BackupController::class, 'pickFolder'])->name('settings.backup.pick-folder')->middleware('privilege:settings_store');
});

Route::middleware(['auth', 'subscription.active'])->group(function () {
    // Subscription Payment Routes
    Route::get('/subscription/payment', [App\Http\Controllers\SubscriptionController::class, 'payment'])->name('subscription.payment');
    Route::post('/subscription/payment', [App\Http\Controllers\SubscriptionController::class, 'uploadProof'])->name('subscription.payment.upload');

    // Profile routes moved to privilege middleware group above
    
    // Manual Sync for Local POS
    Route::post('/manual-sync', function () {
        $userId = \Illuminate\Support\Facades\Auth::id() ?? (\App\Models\User::first()->id ?? 1);
        $apiUrl = env('CLOUD_API_URL', 'https://medipos.pk.mutech-studio.com/api');

        \Illuminate\Support\Facades\Log::info("====================================");
        \Illuminate\Support\Facades\Log::info("Manual Sync Triggered for User ID: {$userId}");
        \Illuminate\Support\Facades\Log::info("Checking sync access at: {$apiUrl}/sync/check-access");

        try {
            $response = \Illuminate\Support\Facades\Http::post($apiUrl . '/sync/check-access', [
                'user_id' => $userId
            ]);
           
            \Illuminate\Support\Facades\Log::info("API Response Status: " . $response->status());
            \Illuminate\Support\Facades\Log::info("API Response Body: " . $response->body());

            // Check if response is 200 OK AND sync_access is explicitly 1
            if ($response->successful() && $response->json('sync_access') == 1) {
                \Illuminate\Support\Facades\Log::info("Access Granted. Starting Artisan sync:run...");
                $exitCode = \Illuminate\Support\Facades\Artisan::call('sync:run', [
                    '--user' => $userId
                ]);
                \Illuminate\Support\Facades\Log::info("Artisan command finished with exit code: {$exitCode}");

                if ($exitCode === 0) {
                    $output = \Illuminate\Support\Facades\Artisan::output();
                    \Illuminate\Support\Facades\Log::info("Manual Sync Completed Successfully! Output: {$output}");
                    return back()->with('success', "Sync Completed Successfully!")->with('sync_output', $output);
                } else {
                    $output = \Illuminate\Support\Facades\Artisan::output();
                    \Illuminate\Support\Facades\Log::error("sync:run failed. Output: {$output}");
                    return back()->with('error', "Sync Failed. Please check console for details.")->with('sync_output', $output);
                }
            } else {
                 \Illuminate\Support\Facades\Log::warning("Access Denied by Live Server or Invalid Response.");
                 return back()->with('error', 'Sync Failed: Sync Access Revoked by Super Admin.');
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Exception connecting to Live Server: " . $e->getMessage());
            return back()->with('error', 'Failed to connect to Live Server to verify sync access.');
        }
    })->name('manual.sync');

    // Supplier Returns / Claims
    Route::get('/inventory/returns', [App\Http\Controllers\MedicineReturnController::class, 'index'])->name('returns.index')->middleware('privilege:returns');
    Route::post('/inventory/returns', [App\Http\Controllers\MedicineReturnController::class, 'store'])->name('returns.store')->middleware('privilege:returns');
    Route::put('/inventory/returns/{id}/status', [App\Http\Controllers\MedicineReturnController::class, 'updateStatus'])->name('returns.updateStatus')->middleware('privilege:returns');

    // API endpoints for AJAX fetch
    Route::group([], function () {
        Route::get('/api/categories', [App\Http\Controllers\CategoryController::class, 'apiIndex']);
        Route::get('/api/medicines', [App\Http\Controllers\MedicineController::class, 'apiIndex']);
        Route::get('/api/suppliers', [App\Http\Controllers\SupplierController::class, 'apiIndex']);
        Route::get('/api/suppliers/{id}/ledger', [App\Http\Controllers\SupplierController::class, 'getLedger']);
        Route::post('/api/suppliers/{id}/payment', [App\Http\Controllers\SupplierController::class, 'storePayment']);
        Route::post('/api/suppliers/{id}/receive', [App\Http\Controllers\SupplierController::class, 'storeReceivePayment']);
        Route::put('/api/suppliers/{id}/ledger/{ledgerId}', [App\Http\Controllers\SupplierController::class, 'updateLedger']);
        Route::delete('/api/suppliers/{id}/ledger/{ledgerId}', [App\Http\Controllers\SupplierController::class, 'deleteLedger']);
        Route::get('/api/customers', [App\Http\Controllers\CustomerController::class, 'apiIndex']);
        Route::get('/api/sales', [App\Http\Controllers\SaleController::class, 'apiIndex']);
        
        // Wallets
        Route::get('/api/wallets', [App\Http\Controllers\WalletController::class, 'index']);
        Route::post('/api/wallets/transfer', [App\Http\Controllers\WalletController::class, 'transfer']);

        Route::post('/api/sales/{id}/refund', [App\Http\Controllers\SaleController::class, 'refund'])->middleware('privilege:pos');
        Route::post('/api/sales/{id}/edit', [App\Http\Controllers\SaleController::class, 'editInvoice'])->middleware('privilege:pos');
        Route::get('/api/expenses', [App\Http\Controllers\ExpenseController::class, 'apiIndex']);
        
        // Staff Management API Routes
        Route::get('/api/staff', [App\Http\Controllers\StaffController::class, 'apiIndex']);
        Route::post('/api/staff', [App\Http\Controllers\StaffController::class, 'store'])->middleware('privilege:staff');
        Route::put('/api/staff/{id}', [App\Http\Controllers\StaffController::class, 'update'])->middleware('privilege:staff');
        Route::delete('/api/staff/{id}', [App\Http\Controllers\StaffController::class, 'destroy'])->middleware('privilege:staff');
        Route::post('/api/staff/{id}/otp', [App\Http\Controllers\StaffController::class, 'saveOtp'])->middleware('privilege:staff');
        Route::post('/api/staff/{id}/force-logout', [App\Http\Controllers\StaffController::class, 'forceLogout'])->middleware('privilege:staff');
    });
});

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        $totalSales = \App\Models\PaymentRequest::join('packages', 'payment_requests.package_id', '=', 'packages.id')
            ->where('payment_requests.status', 'approved')
            ->sum('packages.price');
            
        $wallets = \App\Models\SellerWallet::all();
        $totalCommissionPaid = $wallets->where('status', 'paid')->sum('c_amount');
        $totalCommissionPending = $wallets->where('status', 'unpaid')->sum('c_amount');
        $totalUsers = \App\Models\User::count();
        $totalStores = \App\Models\User::where('type', 'store')->count();
        $totalSellers = \App\Models\User::where('type', 'seller')->count();

        return view('admin.dashboard', compact('totalSales', 'totalCommissionPaid', 'totalCommissionPending', 'totalUsers', 'totalStores', 'totalSellers'));
    })->name('dashboard');

    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/sellers', [App\Http\Controllers\Admin\UserController::class, 'sellers'])->name('sellers.index');
    Route::put('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update');
    Route::resource('packages', App\Http\Controllers\Admin\PackageController::class);
    Route::post('/users/{user}/toggle-subscription', [App\Http\Controllers\Admin\UserController::class, 'toggleSubscription'])->name('users.toggle-subscription');
    Route::post('/users/{user}/toggle-sync', [App\Http\Controllers\Admin\UserController::class, 'toggleSync'])->name('users.toggle-sync');
    Route::post('/users/{user}/toggle-whatsapp', [App\Http\Controllers\Admin\UserController::class, 'toggleWhatsApp'])->name('users.toggle-whatsapp');
    Route::post('/users/{user}/reset-whatsapp-count', [App\Http\Controllers\Admin\UserController::class, 'resetWhatsAppCount'])->name('users.reset-whatsapp-count');
    Route::post('/users/{user}/login-as', [App\Http\Controllers\Admin\UserController::class, 'loginAs'])->name('users.login-as');
    Route::post('/users/{user}/whatsapp', [App\Http\Controllers\Admin\UserController::class, 'updateWhatsApp'])->name('users.whatsapp');

    Route::get('/payments', [App\Http\Controllers\Admin\PaymentRequestController::class, 'index'])->name('payments.index');
    Route::post('/payments/{paymentRequest}/approve', [App\Http\Controllers\Admin\PaymentRequestController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{paymentRequest}/reject', [App\Http\Controllers\Admin\PaymentRequestController::class, 'reject'])->name('payments.reject');

    Route::get('/wallets', [App\Http\Controllers\Admin\SellerWalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets/{wallet}/mark-paid', [App\Http\Controllers\Admin\SellerWalletController::class, 'markAsPaid'])->name('wallets.mark-paid');

    // Client licenses: requests from client PCs, issued licenses, online check-ins
    Route::get('/licenses', [App\Http\Controllers\Admin\LicenseAdminController::class, 'index'])->name('licenses.index');
    Route::post('/licenses/issue', [App\Http\Controllers\Admin\LicenseAdminController::class, 'issue'])->name('licenses.issue');
    Route::post('/licenses/seen', [App\Http\Controllers\Admin\LicenseAdminController::class, 'toggleSeen'])->name('licenses.seen');
    Route::post('/licenses/requests/{licenseRequest}/approve', [App\Http\Controllers\Admin\LicenseAdminController::class, 'approve'])->name('licenses.approve');
    Route::post('/licenses/requests/{licenseRequest}/reject', [App\Http\Controllers\Admin\LicenseAdminController::class, 'reject'])->name('licenses.reject');
    Route::post('/licenses/{issuedLicense}/revoke', [App\Http\Controllers\Admin\LicenseAdminController::class, 'revoke'])->name('licenses.revoke');
    Route::post('/licenses/{issuedLicense}/restore', [App\Http\Controllers\Admin\LicenseAdminController::class, 'restore'])->name('licenses.restore');
    Route::get('/licenses/{issuedLicense}/download', [App\Http\Controllers\Admin\LicenseAdminController::class, 'download'])->name('licenses.download');

});

// Seller Routes
Route::middleware(['auth', 'role:seller'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/dashboard', function () {
        $packages = \App\Models\Package::where('status', 'active')->get();
        
        $stores = \App\Models\User::with(['package', 'subscriptions' => function($query) {
            $query->latest();
        }])->where('type', 'store')->where('parent_id', auth()->id())->get();

        $wallets = \App\Models\SellerWallet::where('seller_id', auth()->id())->get();
        $totalEarned = $wallets->sum('c_amount');
        $totalPaid = $wallets->where('status', 'paid')->sum('c_amount');
        $totalPending = $wallets->where('status', 'unpaid')->sum('c_amount');

        return view('seller.dashboard', compact('packages', 'stores', 'totalEarned', 'totalPaid', 'totalPending'));
    })->name('dashboard');

    Route::get('/commissions', function () {
        $wallets = \App\Models\SellerWallet::with(['store', 'subscription.package'])
            ->where('seller_id', auth()->id())
            ->latest()
            ->get();
        return view('seller.commissions', compact('wallets'));
    })->name('commissions');

    Route::get('/payout-settings', function () {
        return view('seller.payout');
    })->name('payout');

    Route::post('/payout-settings', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'payout_method' => 'required|string',
            'payout_account_name' => 'required|string',
            'payout_account_number' => 'required|string',
            'payout_bank_name' => 'nullable|string',
        ]);

        auth()->user()->update($request->only('payout_method', 'payout_account_name', 'payout_account_number', 'payout_bank_name'));

        return back()->with('success', 'Payout settings updated successfully!');
    })->name('payout.update');
});

require __DIR__.'/auth.php';

// Google Social Login Routes
use App\Http\Controllers\Auth\GoogleLoginController;
Route::get('auth/google', [GoogleLoginController::class, 'redirectToGoogle'])->name('google.login');
Route::get('auth/google/callback', [GoogleLoginController::class, 'handleGoogleCallback']);



