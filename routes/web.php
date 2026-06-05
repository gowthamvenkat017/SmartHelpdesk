<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\SlaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\InboundEmailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public SaaS Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| API Routes (CSRF Excluded)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
    Route::post('/inbound-email', [InboundEmailController::class, 'inboundEmail']);
    Route::post('/{tenant_slug}/tickets', [InboundEmailController::class, 'createTicket']);
});

/*
|--------------------------------------------------------------------------
| Tenant Public Routes (Guest Access)
|--------------------------------------------------------------------------
*/
Route::middleware(['tenant'])->group(function () {
    Route::get('/{tenant_slug}/login', [AuthController::class, 'showLogin'])->name('tenant.login');
    Route::post('/{tenant_slug}/login', [AuthController::class, 'login'])->name('tenant.login.post');
    Route::get('/{tenant_slug}/kb', [FaqController::class, 'customerKb'])->name('tenant.kb');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'tenant'])->group(function () {
    
    // Notifications
    Route::post('/notifications/read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back()->with('success', 'All notifications marked as read.');
    })->name('notifications.read');

    // Shared Ticket Routes
    Route::get('/tickets/{id}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/reply', [TicketController::class, 'reply'])->name('tickets.reply');

    /*
     * Customer Portal
     */
    Route::middleware(['role:customer'])->prefix('portal')->group(function () {
        Route::get('/tickets', [TicketController::class, 'customerTickets'])->name('customer.tickets');
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('/kb', [FaqController::class, 'customerKb'])->name('customer.kb');
    });

    /*
     * Agent Portal
     */
    Route::middleware(['role:agent,admin'])->prefix('agent')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets/{id}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::get('/faqs', [FaqController::class, 'agentIndex'])->name('agent.faqs');
    });

    /*
     * Admin Portal
     */
    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('/tickets/{id}/assign', [TicketController::class, 'assignAgent'])->name('tickets.assign');
        
        Route::get('/faqs', [FaqController::class, 'index'])->name('admin.faqs');
        Route::post('/faqs', [FaqController::class, 'store'])->name('admin.faqs.store');
        Route::delete('/faqs/{id}', [FaqController::class, 'destroy'])->name('admin.faqs.delete');
        
        Route::get('/slas', [SlaController::class, 'index'])->name('admin.slas');
        Route::put('/slas', [SlaController::class, 'update'])->name('admin.slas.update');

        Route::get('/simulator', [AdminController::class, 'simulator'])->name('admin.simulator');
        Route::post('/simulator/simulate', [AdminController::class, 'simulateEmail'])->name('admin.simulator.simulate');
        Route::post('/simulator/process-queue', [AdminController::class, 'processQueue'])->name('admin.simulator.process-queue');
    });

    /*
     * Super Admin Portal
     */
    Route::middleware(['role:super_admin'])->prefix('superadmin')->group(function () {
        Route::get('/companies', [SuperAdminController::class, 'companies'])->name('superadmin.companies');
        Route::post('/companies', [SuperAdminController::class, 'storeCompany'])->name('superadmin.companies.store');
    });
});
