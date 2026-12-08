<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingAndExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosticAssessmentController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// Demo login routes (gated by config('app.demo_mode', true))
Route::get('/demo-login', [AuthController::class, 'showDemoLogin'])->name('demo.login.fallback');
Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
Route::any('/logout', [AuthController::class, 'logout'])->name('logout');

// 2FA & Password Reset
Route::get('/2fa/verify', [AuthController::class, 'showTwoFactorForm'])->name('2fa.verify');
Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor'])->name('2fa.verify.post');
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Razorpay Webhook (CSRF-exempt)
Route::post('/webhooks/razorpay', [BillingAndExportController::class, 'razorpayWebhook'])->name('webhooks.razorpay');

// Root Route
Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    return Auth::user()->isParent()
        ? redirect()->route('parent.progress')
        : redirect()->route('dashboard');
})->name('home');

// Authenticated Routes
Route::middleware('auth')->group(function () {

    // Staff Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin,lead_therapist,therapist,receptionist')
        ->name('dashboard');

    // Enquiries (Full CRUD + Soft-Delete)
    Route::resource('enquiries', EnquiryController::class)
        ->middleware('role:admin,lead_therapist,therapist,receptionist');
    Route::post('enquiries/{enquiry}/schedule-assessment', [EnquiryController::class, 'scheduleAssessment'])
        ->middleware('role:admin,lead_therapist,therapist,receptionist')
        ->name('enquiries.scheduleAssessment');

    // Diagnostics (Full CRUD + Soft-Delete)
    Route::resource('diagnostics', DiagnosticAssessmentController::class)
        ->middleware('role:admin,lead_therapist,therapist,receptionist');

    // Students & Clinical/Billing Sub-resources
    Route::resource('students', StudentController::class)
        ->middleware('role:admin,lead_therapist,therapist,receptionist');
    Route::post('students/{student}/iep-goals', [StudentController::class, 'addIepGoal'])->name('students.addIepGoal');
    Route::put('students/{student}/iep-goals/{goal}', [StudentController::class, 'updateIepGoal'])->name('students.updateIepGoal');
    Route::delete('students/{student}/iep-goals/{goal}', [StudentController::class, 'destroyIepGoal'])->name('students.destroyIepGoal');

    Route::post('students/{student}/therapy-sessions', [StudentController::class, 'addTherapySession'])->name('students.addTherapySession');
    Route::delete('students/{student}/therapy-sessions/{session}', [StudentController::class, 'destroyTherapySession'])->name('students.destroyTherapySession');

    Route::post('students/{student}/daily-care-logs', [StudentController::class, 'addDailyCareLog'])->name('students.addDailyCareLog');
    Route::delete('students/{student}/daily-care-logs/{log}', [StudentController::class, 'destroyDailyCareLog'])->name('students.destroyDailyCareLog');

    Route::post('students/{student}/attendance', [StudentController::class, 'markAttendance'])->name('students.markAttendance');
    Route::post('students/{student}/behavioral-incidents', [StudentController::class, 'addBehavioralIncident'])->name('students.addBehavioralIncident');

    Route::post('students/{student}/invoices', [StudentController::class, 'addInvoice'])->name('students.addInvoice');
    Route::delete('students/{student}/invoices/{invoice}', [StudentController::class, 'destroyInvoice'])->name('students.destroyInvoice');

    Route::post('students/{student}/session-packs', [StudentController::class, 'addSessionPack'])->name('students.addSessionPack');
    Route::post('students/{student}/home-practices', [StudentController::class, 'addHomePractice'])->name('students.addHomePractice');

    // PDFs, CA Export, Razorpay Links, WhatsApp Digest
    Route::get('invoices/{invoice}/pdf', [BillingAndExportController::class, 'downloadInvoicePdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/razorpay-link', [BillingAndExportController::class, 'createRazorpayLink'])->name('invoices.razorpayLink');
    Route::get('students/{student}/progress-pdf', [BillingAndExportController::class, 'downloadProgressPdf'])->name('students.progressPdf');
    Route::post('students/{student}/whatsapp-digest', [BillingAndExportController::class, 'sendWeeklyWhatsAppDigest'])->name('students.whatsappDigest');
    Route::get('billing/export-ca', [BillingAndExportController::class, 'exportCaCsv'])->name('billing.exportCa');

    // Parent Progress Portal & Home Practice Logging
    Route::get('parent/progress', [ParentPortalController::class, 'index'])->name('parent.progress');
    Route::post('parent/home-practice-log', [ParentPortalController::class, 'logHomePractice'])->name('parent.logHomePractice');

    // Admin Settings, Backups & Activity Logs
    Route::middleware('role:admin')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/test/{service}', [SettingsController::class, 'testConnection'])->name('settings.test');
        Route::get('/settings/backup', [SettingsController::class, 'downloadBackup'])->name('settings.backup');
        Route::get('/activity-logs', [SettingsController::class, 'activityLogs'])->name('activity-logs.index');
    });
});
