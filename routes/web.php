<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DhcpController;
use App\Http\Controllers\HotspotActiveController;
use App\Http\Controllers\HotspotBindingController;
use App\Http\Controllers\HotspotCookieController;
use App\Http\Controllers\HotspotHostController;
use App\Http\Controllers\HotspotProfileController;
use App\Http\Controllers\HotspotLogController;
use App\Http\Controllers\HotspotUserController;
use App\Http\Controllers\PppActiveController;
use App\Http\Controllers\PppProfileController;
use App\Http\Controllers\PppSecretController;
use App\Http\Controllers\Api\CheckExpiryController;
use App\Http\Controllers\CekTagihanController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\CustomerBillingController;
use App\Http\Controllers\CustomerLinkController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NetworkMapController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PartnerPortalController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\PlanController as PlatformPlanController;
use App\Http\Controllers\Platform\TenantController as PlatformTenantController;
use App\Http\Controllers\Platform\TenantInvoiceController as PlatformInvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\SchedulerController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TenantBillingController;
use App\Http\Controllers\TenantRegistrationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrafficController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\VoucherStatusController;
use Illuminate\Support\Facades\Route;

// Root → langsung ke login
Route::get('/', fn() => redirect()->route('login'))->name('home');

// Public: Cek Tagihan (bill lookup by username/phone)
Route::get('/cek-tagihan',  [CekTagihanController::class, 'index'])->name('cek-tagihan');
Route::post('/cek-tagihan', [CekTagihanController::class, 'lookup'])->name('cek-tagihan.lookup')->middleware('throttle:20,1');

// Public: hotspot voucher status (customer checks own voucher quota/expiry)
Route::get('/status-voucher', [VoucherStatusController::class, 'show'])->name('voucher.status')->middleware('throttle:30,1');

// Public: open a support ticket
Route::get('/tiket/buka',  [TicketController::class, 'create'])->name('tickets.create');
Route::post('/tiket',      [TicketController::class, 'store'])->name('tickets.store')->middleware('throttle:10,1');

// Customer self-service portal — no admin auth, session-based
Route::get('/pelanggan/login',  [CustomerPortalController::class, 'showLogin'])->name('portal.login');
Route::post('/pelanggan/login', [CustomerPortalController::class, 'login'])->middleware('throttle:10,1');
Route::post('/pelanggan/logout',[CustomerPortalController::class, 'logout'])->name('portal.logout');
Route::middleware('customer.portal')->prefix('pelanggan')->name('portal.')->group(function () {
    Route::get('/',        [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/riwayat', [CustomerPortalController::class, 'history'])->name('history');
    Route::get('/tiket',   [CustomerPortalController::class, 'tickets'])->name('tickets');
});

// Public: customer payment landing page (no auth required)
Route::get('/pay',         [PaymentController::class, 'show'])->name('payment.show');
Route::post('/pay',        [PaymentController::class, 'show']);
Route::get('/pay/success', [PaymentController::class, 'success'])->name('payment.success');
Route::get('/pay/failed',  [PaymentController::class, 'failed'])->name('payment.failed');

// Public: gateway webhooks — CSRF exempt (gateways send raw POST)
Route::middleware('throttle:240,1')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->group(function () {
    Route::post('/webhook/midtrans', [PaymentWebhookController::class, 'midtrans'])->name('webhook.midtrans');
    Route::post('/webhook/xendit',   [PaymentWebhookController::class, 'xendit'])->name('webhook.xendit');
    Route::post('/webhook/tripay',   [PaymentWebhookController::class, 'tripay'])->name('webhook.tripay');
});

// Public: cron-key authenticated expiry check (for MikroTik /tool/fetch or cPanel cron)
Route::get('/api/check-expiry', CheckExpiryController::class)->name('api.check-expiry')->middleware('throttle:10,1');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');

    // Public self-signup for new ISPs (trial)
    Route::get('/daftar',  [TenantRegistrationController::class, 'create'])->name('register');
    Route::post('/daftar', [TenantRegistrationController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Subscription pages (auth only — reachable even when tenant is suspended/expired, so they can pay)
Route::middleware('auth')->group(function () {
    Route::get('/langganan',                  [SubscriptionController::class, 'blocked'])->name('tenant.blocked');
    Route::get('/langganan/tagihan',          [TenantBillingController::class, 'index'])->name('tenant.billing');
    Route::post('/langganan/tagihan/{invoice}/bayar', [TenantBillingController::class, 'pay'])->name('tenant.billing.pay');
});

// Admin area (login required + tenant scope + active-subscription gate)
Route::middleware(['auth', 'tenant', 'tenant.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil akun — semua role (admin & operator)
    Route::get('/account',  [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account',  [AccountController::class, 'update'])->name('account.update');

    // Link publik siap-salin untuk pelanggan ISP (berisi slug tenant)
    Route::get('/link-pelanggan', [CustomerLinkController::class, 'index'])->name('customer-links');

    // Admin-only routes
    Route::middleware('role:admin')->group(function () {
        // User management
        Route::get('/users',              [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create',       [UserController::class, 'create'])->name('users.create');
        Route::post('/users',             [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit',  [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}',       [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}',    [UserController::class, 'destroy'])->name('users.destroy');

        // Router CRUD (operator hanya bisa lihat, select, test, reboot, shutdown)
        Route::get('/routers/create',        [RouterController::class, 'create'])->name('routers.create');
        Route::post('/routers',              [RouterController::class, 'store'])->name('routers.store');
        Route::get('/routers/{router}/edit', [RouterController::class, 'edit'])->name('routers.edit');
        Route::put('/routers/{router}',      [RouterController::class, 'update'])->name('routers.update');
        Route::delete('/routers/{router}',   [RouterController::class, 'destroy'])->name('routers.destroy');

        // Payment settings — hanya admin
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/payment',       [PaymentSettingController::class, 'index'])->name('payment.index');
            Route::put('/payment',       [PaymentSettingController::class, 'update'])->name('payment.update');
            Route::post('/payment/test-wa', [PaymentSettingController::class, 'testWa'])->name('payment.test-wa');
            Route::post('/payment/logo', [PaymentSettingController::class, 'uploadLogo'])->name('payment.logo');
        });
    });

    // Router view & operasional — admin + operator
    Route::get('/routers', [RouterController::class, 'index'])->name('routers.index');
    Route::post('/routers/{router}/select',   [RouterController::class, 'select'])->name('routers.select');
    Route::get('/routers/{router}/test',      [RouterController::class, 'test'])->name('routers.test');
    Route::post('/routers/{router}/reboot',   [RouterController::class, 'reboot'])->name('routers.reboot')->middleware('role:admin');
    Route::post('/routers/{router}/shutdown', [RouterController::class, 'shutdown'])->name('routers.shutdown')->middleware('role:admin');

    // PPPoE — RouterOS .id is passed via query/body (contains "*", unsafe in path on cPanel)
    Route::prefix('ppp')->name('ppp.')->group(function () {
        Route::get('/secrets', [PppSecretController::class, 'index'])->name('secrets.index');
        Route::get('/secrets/create', [PppSecretController::class, 'create'])->name('secrets.create');
        Route::post('/secrets', [PppSecretController::class, 'store'])->name('secrets.store');
        Route::get('/secrets/edit', [PppSecretController::class, 'edit'])->name('secrets.edit');
        Route::put('/secrets', [PppSecretController::class, 'update'])->name('secrets.update');
        Route::post('/secrets/toggle', [PppSecretController::class, 'toggle'])->name('secrets.toggle');
        Route::delete('/secrets', [PppSecretController::class, 'destroy'])->name('secrets.destroy');

        Route::get('/profiles', [PppProfileController::class, 'index'])->name('profiles.index');
        Route::get('/profiles/create', [PppProfileController::class, 'create'])->name('profiles.create');
        Route::post('/profiles', [PppProfileController::class, 'store'])->name('profiles.store');
        Route::get('/profiles/edit', [PppProfileController::class, 'edit'])->name('profiles.edit');
        Route::put('/profiles', [PppProfileController::class, 'update'])->name('profiles.update');
        Route::delete('/profiles', [PppProfileController::class, 'destroy'])->name('profiles.destroy');

        Route::get('/active', [PppActiveController::class, 'index'])->name('active.index');
        Route::delete('/active', [PppActiveController::class, 'destroy'])->name('active.destroy');
    });

    // Hotspot — RouterOS .id passed via query/body (contains "*")
    Route::prefix('hotspot')->name('hotspot.')->group(function () {
        Route::get('/users', [HotspotUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [HotspotUserController::class, 'create'])->name('users.create');
        Route::post('/users', [HotspotUserController::class, 'store'])->name('users.store');
        Route::get('/users/edit', [HotspotUserController::class, 'edit'])->name('users.edit');
        Route::put('/users', [HotspotUserController::class, 'update'])->name('users.update');
        Route::post('/users/toggle', [HotspotUserController::class, 'toggle'])->name('users.toggle');
        Route::post('/users/reset', [HotspotUserController::class, 'reset'])->name('users.reset');
        Route::delete('/users', [HotspotUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/profiles', [HotspotProfileController::class, 'index'])->name('profiles.index');
        Route::get('/profiles/create', [HotspotProfileController::class, 'create'])->name('profiles.create');
        Route::post('/profiles', [HotspotProfileController::class, 'store'])->name('profiles.store');
        Route::get('/profiles/edit', [HotspotProfileController::class, 'edit'])->name('profiles.edit');
        Route::put('/profiles', [HotspotProfileController::class, 'update'])->name('profiles.update');
        Route::delete('/profiles', [HotspotProfileController::class, 'destroy'])->name('profiles.destroy');

        Route::get('/users/export',          [HotspotUserController::class, 'export'])->name('users.export');
        Route::post('/users/remove-by-comment',[HotspotUserController::class, 'destroyByComment'])->name('users.remove-by-comment');
        Route::post('/users/remove-expired',   [HotspotUserController::class, 'destroyExpired'])->name('users.remove-expired');

        Route::get('/active', [HotspotActiveController::class, 'index'])->name('active.index');
        Route::delete('/active', [HotspotActiveController::class, 'destroy'])->name('active.destroy');

        Route::get('/hosts', [HotspotHostController::class, 'index'])->name('hosts.index');
        Route::delete('/hosts', [HotspotHostController::class, 'destroy'])->name('hosts.destroy');

        Route::get('/bindings', [HotspotBindingController::class, 'index'])->name('bindings.index');
        Route::post('/bindings/toggle', [HotspotBindingController::class, 'toggle'])->name('bindings.toggle');
        Route::delete('/bindings', [HotspotBindingController::class, 'destroy'])->name('bindings.destroy');

        Route::get('/cookies', [HotspotCookieController::class, 'index'])->name('cookies.index');
        Route::delete('/cookies', [HotspotCookieController::class, 'destroy'])->name('cookies.destroy');

        Route::get('/log', [HotspotLogController::class, 'index'])->name('log');
    });

    // System
    Route::prefix('system')->name('system.')->group(function () {
        Route::get('/scheduler', [SchedulerController::class, 'index'])->name('scheduler.index');
        Route::post('/scheduler/toggle', [SchedulerController::class, 'toggle'])->name('scheduler.toggle');
        Route::delete('/scheduler', [SchedulerController::class, 'destroy'])->name('scheduler.destroy');
        Route::get('/dhcp', [DhcpController::class, 'index'])->name('dhcp.index');
    });

    // Reports — MikroTik sales scripts + financial summary
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/selling',           [ReportController::class, 'selling'])->name('selling');
        Route::get('/selling/export',    [ReportController::class, 'sellingExport'])->name('selling.export');
        Route::get('/userlog',           [ReportController::class, 'userlog'])->name('userlog');
        Route::get('/resume',            [ReportController::class, 'resume'])->name('resume');
        Route::delete('/selling',        [ReportController::class, 'destroy'])->name('destroy');
        Route::get('/financial',         [FinancialReportController::class, 'index'])->name('financial');
        Route::get('/financial/export',  [FinancialReportController::class, 'export'])->name('financial.export');
    });

    // Network map
    Route::prefix('network')->name('network.')->group(function () {
        Route::get('/',           [NetworkMapController::class, 'index'])->name('map');
        Route::get('/nodes',      [NetworkMapController::class, 'nodes'])->name('nodes');
        Route::get('/create',     [NetworkMapController::class, 'create'])->name('create');
        Route::post('/',          [NetworkMapController::class, 'store'])->name('store');
        Route::get('/{node}/edit',[NetworkMapController::class, 'edit'])->name('edit');
        Route::put('/{node}',     [NetworkMapController::class, 'update'])->name('update');
        Route::delete('/{node}',  [NetworkMapController::class, 'destroy'])->name('destroy');
    });

    // Vouchers — hotspot bulk-generate + print templates
    Route::prefix('vouchers')->name('vouchers.')->middleware('feature:vouchers')->group(function () {
        Route::get('/',        [VoucherController::class, 'index'])->name('index');
        Route::post('/',       [VoucherController::class, 'store'])->name('store');
        Route::get('/batches', [VoucherController::class, 'batches'])->name('batches');
        Route::get('/print',   [VoucherController::class, 'print'])->name('print');
        Route::post('/presets',           [VoucherController::class, 'savePreset'])->name('presets.save');
        Route::delete('/presets/{preset}',[VoucherController::class, 'deletePreset'])->name('presets.delete');
    });

    // Traffic monitor
    Route::prefix('traffic')->name('traffic.')->group(function () {
        Route::get('/',       [TrafficController::class, 'index'])->name('index');
        Route::get('/sample', [TrafficController::class, 'sample'])->name('sample');
    });

    // Customer billing (admin + operator)
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/customers',      [CustomerBillingController::class, 'index'])->name('customers');
        Route::get('/customers/edit', [CustomerBillingController::class, 'edit'])->name('customers.edit');
        Route::post('/customers',     [CustomerBillingController::class, 'upsert'])->name('customers.upsert');
        Route::post('/activate',      [CustomerBillingController::class, 'activate'])->name('activate');
        Route::post('/isolir',        [CustomerBillingController::class, 'isolir'])->name('isolir');
        Route::post('/send-link',     [CustomerBillingController::class, 'sendLink'])->name('send-link');
        Route::post('/manual-link',   [CustomerBillingController::class, 'manualLink'])->name('manual-link');
        Route::post('/confirm-pay',   [CustomerBillingController::class, 'confirmPayment'])->name('confirm-pay');
    });

    // Tickets (admin)
    Route::prefix('tickets')->name('tickets.')->middleware('feature:tickets')->group(function () {
        Route::get('/',                    [TicketController::class, 'index'])->name('index');
        Route::get('/{ticket}',            [TicketController::class, 'show'])->name('show');
        Route::post('/{ticket}/reply',     [TicketController::class, 'reply'])->name('reply');
        Route::patch('/{ticket}/status',   [TicketController::class, 'updateStatus'])->name('status');
        Route::delete('/{ticket}',         [TicketController::class, 'destroy'])->name('destroy');
    });

    // Inventory (admin)
    Route::prefix('inventory')->name('inventory.')->middleware('feature:inventory')->group(function () {
        Route::get('/',              [InventoryController::class, 'index'])->name('index');
        Route::get('/create',        [InventoryController::class, 'create'])->name('create');
        Route::post('/',             [InventoryController::class, 'store'])->name('store');
        Route::get('/{item}/edit',   [InventoryController::class, 'edit'])->name('edit');
        Route::put('/{item}',        [InventoryController::class, 'update'])->name('update');
        Route::delete('/{item}',     [InventoryController::class, 'destroy'])->name('destroy');
    });

    // Partner / reseller management (admin)
    Route::prefix('partners')->name('partners.')->group(function () {
        Route::get('/',                                      [PartnerController::class, 'index'])->name('index');
        Route::get('/create',                                [PartnerController::class, 'create'])->name('create');
        Route::post('/',                                     [PartnerController::class, 'store'])->name('store');
        Route::get('/{partner}',                             [PartnerController::class, 'show'])->name('show');
        Route::get('/{partner}/edit',                        [PartnerController::class, 'edit'])->name('edit');
        Route::put('/{partner}',                             [PartnerController::class, 'update'])->name('update');
        Route::delete('/{partner}',                          [PartnerController::class, 'destroy'])->name('destroy');
        Route::post('/{partner}/customers',                  [PartnerController::class, 'assignCustomer'])->name('customers.assign');
        Route::delete('/{partner}/customers/{customer}',     [PartnerController::class, 'removeCustomer'])->name('customers.remove');
        Route::post('/{partner}/mark-paid',                  [PartnerController::class, 'markPaid'])->name('mark-paid');
        Route::post('/{partner}/commissions',                [PartnerController::class, 'addCommission'])->name('commissions.add');
    });
});

// Platform super-admin area (manages tenants & plans; NO tenant scope — sees all)
Route::middleware(['auth', 'role:super_admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::post('/run-expiry', [PlatformDashboardController::class, 'runExpiry'])->name('run-expiry');

    Route::resource('plans', PlatformPlanController::class)->except(['show']);

    Route::get('/tenants',                 [PlatformTenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create',          [PlatformTenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants',                [PlatformTenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{tenant}',        [PlatformTenantController::class, 'show'])->name('tenants.show');
    Route::get('/tenants/{tenant}/edit',   [PlatformTenantController::class, 'edit'])->name('tenants.edit');
    Route::put('/tenants/{tenant}',        [PlatformTenantController::class, 'update'])->name('tenants.update');
    Route::post('/tenants/{tenant}/status',[PlatformTenantController::class, 'setStatus'])->name('tenants.status');
    Route::delete('/tenants/{tenant}',     [PlatformTenantController::class, 'destroy'])->name('tenants.destroy');

    // Tenant billing (manual invoices)
    Route::post('/tenants/{tenant}/invoices', [PlatformInvoiceController::class, 'store'])->name('invoices.store');
    Route::post('/invoices/{invoice}/paid',   [PlatformInvoiceController::class, 'markPaid'])->name('invoices.paid');
    Route::delete('/invoices/{invoice}',      [PlatformInvoiceController::class, 'destroy'])->name('invoices.destroy');
});

// Partner portal (auth + role:partner + tenant scope + active gate)
Route::middleware(['auth', 'tenant', 'tenant.active', 'role:partner'])->prefix('partner')->name('partner.')->group(function () {
    Route::get('/',            [PartnerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/pelanggan',   [PartnerPortalController::class, 'customers'])->name('customers');
    Route::get('/komisi',      [PartnerPortalController::class, 'commissions'])->name('commissions');
});
