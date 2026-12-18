<?php

use App\Http\Controllers\AccountPagesController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ListingController as AdminListingController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\Landlord\CaretakerController;
use App\Http\Controllers\Landlord\InvoiceController;
use App\Http\Controllers\Landlord\ListingController;
use App\Http\Controllers\Landlord\SettingsController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PayController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WaterReadingController;
use App\Http\Controllers\Landlord\PropertyController;
use App\Http\Controllers\Landlord\QrCodeController;
use App\Http\Controllers\Landlord\UnitController;
use App\Http\Controllers\Landlord\UnitTypeController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

// Public home page: what RentDesk does, plus the houses that are empty right now
Route::get('/', \App\Http\Controllers\LandingController::class)->name('landing');

// ---- Guests ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'password'])->middleware('throttle:login')->name('login.password');
    Route::post('/login/otp', [LoginController::class, 'sendOtp'])->middleware('throttle:otp')->name('login.otp.send');
    Route::get('/login/otp', [LoginController::class, 'showOtp'])->name('login.otp');
    Route::post('/login/otp/verify', [LoginController::class, 'verifyOtp'])->middleware('throttle:login')->name('login.otp.verify');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:login');
});

// ---- Signed in ----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::put('/password/change', [ChangePasswordController::class, 'update'])->name('password.change.update');
    Route::get('/home', [WorkspaceController::class, 'home'])->name('home');
    Route::get('/workspace', [WorkspaceController::class, 'choose'])->name('workspace.choose');
    Route::post('/workspace', [WorkspaceController::class, 'switch'])->name('workspace.switch');

    // Modules still being built: one page that says which stage brings them.
    Route::get('/soon/{module}', function (string $module) {
        $info = config("navigation.soon.{$module}") ?? abort(404);

        return view('soon', ['name' => $info[0], 'stage' => $info[1], 'description' => $info[2]]);
    })->name('soon');

    Route::prefix('landlord')->name('landlord.')->middleware('role:landlord')->group(function () {
        Route::get('/', [DashboardController::class, 'landlord'])->name('dashboard');
        Route::get('/caretakers', [CaretakerController::class, 'index'])->name('caretakers');
        Route::post('/caretakers', [CaretakerController::class, 'store'])->name('caretakers.store');
        Route::put('/caretakers/{membership}', [CaretakerController::class, 'update'])->whereNumber('membership')->name('caretakers.update');
        Route::delete('/caretakers/{membership}', [CaretakerController::class, 'destroy'])->whereNumber('membership')->name('caretakers.destroy');
        Route::put('/caretakers/{membership}/password', [CaretakerController::class, 'password'])->whereNumber('membership')->name('caretakers.password');

        Route::get('/properties', [PropertyController::class, 'index'])->name('properties');
        Route::get('/properties/new', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
        Route::get('/properties/{property}', [PropertyController::class, 'show'])->whereNumber('property')->name('properties.show');
        Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->whereNumber('property')->name('properties.edit');
        Route::put('/properties/{property}', [PropertyController::class, 'update'])->whereNumber('property')->name('properties.update');
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->whereNumber('property')->name('properties.destroy');

        Route::get('/audit-log', [AuditLogController::class, 'landlord'])->name('audit');
        Route::get('/analytics', [AnalyticsController::class, 'landlord'])->name('analytics');

        Route::get('/listings', [ListingController::class, 'index'])->name('listings');
        Route::put('/listings/properties/{property}', [ListingController::class, 'update'])->whereNumber('property')->name('listings.update');
        Route::post('/listings/properties/{property}/photos', [ListingController::class, 'photos'])->whereNumber('property')->name('listings.photos');
        Route::post('/listings/properties/{property}/visit', [ListingController::class, 'requestVisit'])->whereNumber('property')->name('listings.visit');
        Route::post('/listings/photos/{photo}/cover', [ListingController::class, 'cover'])->whereNumber('photo')->name('listings.photos.cover');
        Route::delete('/listings/photos/{photo}', [ListingController::class, 'deletePhoto'])->whereNumber('photo')->name('listings.photos.destroy');
        Route::post('/listings/units/{unit}/toggle', [ListingController::class, 'toggleUnit'])->whereNumber('unit')->name('listings.unit');

        Route::get('/qr-codes', [QrCodeController::class, 'index'])->name('qr');
        Route::get('/qr-codes/{property}/print', [QrCodeController::class, 'print'])->whereNumber('property')->name('qr.print');
        Route::post('/qr-codes/units/{unit}/reset', [QrCodeController::class, 'resetUnit'])->whereNumber('unit')->name('qr.reset-unit');
        Route::post('/qr-codes/properties/{property}/reset', [QrCodeController::class, 'resetProperty'])->whereNumber('property')->name('qr.reset-property');

        Route::post('/properties/{property}/unit-types', [UnitTypeController::class, 'store'])->whereNumber('property')->name('unit-types.store');
        Route::put('/unit-types/{type}', [UnitTypeController::class, 'update'])->whereNumber('type')->name('unit-types.update');
        Route::delete('/unit-types/{type}', [UnitTypeController::class, 'destroy'])->whereNumber('type')->name('unit-types.destroy');

        Route::post('/properties/{property}/units', [UnitController::class, 'store'])->whereNumber('property')->name('units.store');
        Route::get('/units/{unit}/edit', [UnitController::class, 'edit'])->whereNumber('unit')->name('units.edit');
        Route::put('/units/{unit}', [UnitController::class, 'update'])->whereNumber('unit')->name('units.update');
        Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->whereNumber('unit')->name('units.destroy');
    });

    // Billing (landlord)
    Route::middleware('role:landlord')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
        Route::post('/invoices/{invoice}/items', [InvoiceController::class, 'addItem'])->whereNumber('invoice')->name('invoices.items.store');
        Route::delete('/invoices/{invoice}/items/{item}', [InvoiceController::class, 'removeItem'])->whereNumber(['invoice', 'item'])->name('invoices.items.destroy');
        Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->whereNumber('invoice')->name('invoices.void');
        Route::post('/invoices/{invoice}/release', [InvoiceController::class, 'release'])->whereNumber('invoice')->name('invoices.release');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve'])->whereNumber('payment')->name('payments.approve');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->whereNumber('payment')->name('payments.reject');

        Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
        Route::get('/notices/preview', [NoticeController::class, 'preview'])->name('notices.preview');
        Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
        Route::get('/sms', [NoticeController::class, 'messages'])->name('notices.messages');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/{report}', [ReportController::class, 'export'])->whereIn('report', ['rent-roll', 'arrears', 'payments'])->name('reports.export');

        Route::get('/plan', [AccountPagesController::class, 'plan'])->name('plan');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    // Statements and receipts: landlord, caretaker (their properties), tenant (their own)
    Route::middleware('role:landlord,caretaker,tenant')->group(function () {
        Route::get('/statements/{lease}', [ReportController::class, 'statement'])->whereNumber('lease')->name('reports.statement');
        Route::get('/receipts/{payment}', [ReportController::class, 'receipt'])->whereNumber('payment')->name('reports.receipt');
    });

    Route::get('/my-payments', [AccountPagesController::class, 'tenantPayments'])->middleware('role:tenant')->name('tenant.payments');
    Route::get('/unpaid', [AccountPagesController::class, 'unpaid'])->middleware('role:caretaker')->name('caretaker.unpaid');

    Route::get('/profile', [AccountPagesController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [AccountPagesController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AccountPagesController::class, 'updatePassword'])->name('profile.password');

    // Landlord, or caretaker with "Can record cash"
    Route::middleware('role:landlord,caretaker')->group(function () {
        Route::get('/viewing-requests', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::put('/viewing-requests/{enquiry}', [EnquiryController::class, 'update'])->whereNumber('enquiry')->name('enquiries.update');

        Route::post('/invoices/{invoice}/remind', [AccountPagesController::class, 'remind'])->whereNumber('invoice')->name('invoices.remind');
        Route::get('/payments/record', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

        Route::get('/water', [WaterReadingController::class, 'index'])->name('water.index');
        Route::post('/water', [WaterReadingController::class, 'store'])->name('water.store');
        Route::post('/water/{reading}/confirm', [WaterReadingController::class, 'confirm'])->whereNumber('reading')->name('water.confirm');
    });

    // Repairs: everyone, each seeing their own scope
    Route::prefix('repairs')->name('maintenance.')->middleware('role:landlord,caretaker,tenant')->group(function () {
        Route::get('/', [MaintenanceController::class, 'index'])->name('index');
        Route::get('/new', [MaintenanceController::class, 'create'])->name('create');
        Route::post('/', [MaintenanceController::class, 'store'])->name('store');
        Route::get('/{repair}', [MaintenanceController::class, 'show'])->whereNumber('repair')->name('show');
        Route::post('/{repair}/{action}', [MaintenanceController::class, 'act'])->whereNumber('repair')
            ->whereIn('action', ['start', 'note', 'resolve', 'approve', 'reject', 'assign', 'confirm', 'reopen', 'cancel'])->name('act');
        Route::get('/{repair}/photos/{update}/{index}', [MaintenanceController::class, 'photo'])->whereNumber(['repair', 'update', 'index'])->name('photo');
    });

    // Tenants: landlords, and caretakers for their own properties
    Route::prefix('tenants')->name('tenants.')->middleware('role:landlord,caretaker')->group(function () {
        Route::get('/', [TenantController::class, 'index'])->name('index');
        Route::get('/move-in', [TenantController::class, 'create'])->name('create');
        Route::post('/', [TenantController::class, 'store'])->name('store');
        Route::get('/{tenant}', [TenantController::class, 'show'])->whereNumber('tenant')->name('show');
        Route::get('/{tenant}/documents/{index}', [TenantController::class, 'document'])->whereNumber(['tenant', 'index'])->name('document');
        Route::post('/leases/{lease}/move-out', [TenantController::class, 'moveOut'])->whereNumber('lease')->name('move-out');
        Route::post('/leases/{lease}/deposit', [TenantController::class, 'deposit'])->whereNumber('lease')->name('deposit');
    });

    Route::prefix('caretaker')->name('caretaker.')->middleware('role:caretaker')->group(function () {
        Route::get('/', [DashboardController::class, 'caretaker'])->name('dashboard');
    });

    Route::prefix('tenant')->name('tenant.')->middleware('role:tenant')->group(function () {
        Route::get('/', [DashboardController::class, 'tenant'])->name('dashboard');
    });

    Route::prefix('admin')->name('admin.')->middleware('platform.admin')->group(function () {
        Route::get('/listings', [AdminListingController::class, 'index'])->name('listings');
        Route::post('/listings/units/{unit}/hide', [AdminListingController::class, 'hideUnit'])->whereNumber('unit')->name('listings.units.hide');
        Route::post('/listings/units/{unit}/show', [AdminListingController::class, 'showUnit'])->whereNumber('unit')->name('listings.units.show');
        Route::post('/listings/units/{unit}/feature', [AdminListingController::class, 'feature'])->whereNumber('unit')->name('listings.units.feature');
        Route::post('/listings/properties/{property}/hide', [AdminListingController::class, 'hideProperty'])->whereNumber('property')->name('listings.properties.hide');
        Route::post('/listings/properties/{property}/show', [AdminListingController::class, 'showProperty'])->whereNumber('property')->name('listings.properties.show');
        Route::post('/listings/properties/{property}/approve', [AdminListingController::class, 'approveProperty'])->whereNumber('property')->name('listings.properties.approve');
        Route::post('/listings/areas', [AdminListingController::class, 'storeArea'])->name('listings.areas.store');
        Route::put('/listings/areas/{area}', [AdminListingController::class, 'updateArea'])->whereNumber('area')->name('listings.areas.update');
        Route::post('/listings/areas/{area}/toggle', [AdminListingController::class, 'toggleArea'])->whereNumber('area')->name('listings.areas.toggle');
        Route::delete('/listings/areas/{area}', [AdminListingController::class, 'destroyArea'])->whereNumber('area')->name('listings.areas.destroy');
        Route::post('/listings/reports/{report}', [AdminListingController::class, 'resolveReport'])->whereNumber('report')->name('listings.reports.resolve');
        Route::post('/listings/visits', [AdminListingController::class, 'storeVisit'])->name('listings.visits.store');
        Route::put('/listings/visits/{visit}', [AdminListingController::class, 'updateVisit'])->whereNumber('visit')->name('listings.visits.update');
        Route::post('/listings/settings', [AdminListingController::class, 'settings'])->name('listings.settings');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
        Route::get('/audit-log', [AuditLogController::class, 'admin'])->name('audit');
        Route::get('/analytics', [AnalyticsController::class, 'admin'])->name('analytics');
        Route::put('/accounts/{account}/partner', [PartnerController::class, 'assign'])->whereNumber('account')->name('accounts.partner');

        Route::get('/partners', [PartnerController::class, 'index'])->name('partners');
        Route::post('/partners', [PartnerController::class, 'store'])->name('partners.store');
        Route::get('/partners/{partner}', [PartnerController::class, 'show'])->whereNumber('partner')->name('partners.show');
        Route::put('/partners/{partner}', [PartnerController::class, 'update'])->whereNumber('partner')->name('partners.update');
        Route::post('/partners/{partner}/payout', [PartnerController::class, 'payout'])->whereNumber('partner')->name('partners.payout');
        Route::post('/commissions/{commission}/void', [PartnerController::class, 'voidCommission'])->whereNumber('commission')->name('commissions.void');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])->whereNumber('account')->name('accounts.update');
    });
});

// ---- Public QR pay pages (no login; amount due and Paybill details only) ----
// ---- Public house listings (no login): only houses that are empty right now ----
Route::get('/houses', [HouseController::class, 'index'])->middleware('throttle:120,1')->name('houses.index');
Route::get('/houses/{key}', [HouseController::class, 'show'])->where('key', '[a-z0-9]{10}')->middleware('throttle:120,1')->name('houses.show');
Route::post('/houses/{key}/viewing', [HouseController::class, 'enquire'])->where('key', '[a-z0-9]{10}')->middleware('throttle:6,10')->name('houses.enquire');
Route::post('/houses/{key}/report', [HouseController::class, 'report'])->where('key', '[a-z0-9]{10}')->middleware('throttle:5,10')->name('houses.report');
Route::get('/house-photos/{photo}', [HouseController::class, 'photo'])->whereNumber('photo')->name('houses.photo');

Route::get('/pay/u/{token}', [PayController::class, 'unit'])->middleware('throttle:60,1')->name('pay.unit');
Route::get('/pay/p/{token}', [PayController::class, 'property'])->middleware('throttle:30,1')->name('pay.property');
