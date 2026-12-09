<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ManageRequestController;
use App\Http\Controllers\BaptismFormController;
use App\Http\Controllers\ServiceFormController;
use App\Http\Controllers\CertificateFormController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CertificateReprintController;
use App\Http\Controllers\IncomeSharingController;
use App\Http\Controllers\ChurchServiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\GodparentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\MassCollectionController;
use App\Http\Controllers\SpecialIntentionController;
use App\Http\Controllers\WalkInBookingController;
use App\Http\Controllers\SecretaryDashboardController;
use App\Http\Controllers\PriestDashboardController;
use App\Http\Controllers\PriestScheduleController;
use App\Http\Controllers\PriestTimeOffController;
use App\Http\Controllers\ChurchExpenseController;
use App\Http\Controllers\HistoryController;

// ============ PUBLIC ROUTES ============

// Authentication
Route::prefix('auth')->group(function () {
    // Web Login - Staff only (secretary, cashier, priest); parishioners use the mobile app
    Route::post('/web-login', [AuthController::class, 'webLogin']);

    // Mobile Login - Only parishioners
    Route::post('/mobile-login', [AuthController::class, 'mobileLogin']);

    // Original login (kept for backward compatibility)
    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/profile', [AuthController::class, 'profile'])->middleware('auth:sanctum');
    Route::get('/verify', [AuthController::class, 'verify'])->middleware('auth:sanctum');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->middleware('auth:sanctum');
});

// Availability (public)
Route::get('/availability/booked-slots', [AvailabilityController::class, 'getBookedSlots']);

// "Keep it cancelled" link in the email sent when a requested time is taken (signed, expires in 7 days)
Route::get('/requests/{id}/keep-cancelled', [ManageRequestController::class, 'keepConflictCancelledFromEmail'])
    ->middleware('signed')
    ->name('conflict.keep-cancelled-email');
Route::get('/availability/fully-booked-dates', [AvailabilityController::class, 'getFullyBookedDates']);
Route::get('/availability', [AvailabilityController::class, 'getAvailability']);
Route::get('/availability/{serviceName}', [AvailabilityController::class, 'getServiceAvailability']);

// Church Services (public)
Route::get('/church-services', [ChurchServiceController::class, 'index']);
Route::get('/church-services/options', [ChurchServiceController::class, 'getOptions']);
Route::get('/church-services/{id}', [ChurchServiceController::class, 'show']);

// ============ AUTHENTICATED ROUTES ============
Route::middleware('auth:sanctum')->group(function () {

    // ============ ADMIN ROUTES (Secretary & Cashier) ============
    Route::middleware('role:secretary,cashier')->prefix('admin')->group(function () {

        // User Management
        Route::prefix('users')->group(function () {
            Route::get('/', [AuthController::class, 'listUsers']);
            Route::get('/{id}', [AuthController::class, 'getUser']);
            Route::put('/{id}', [AuthController::class, 'updateStaffAccount']);
            Route::post('/{id}/disable', [AuthController::class, 'disableUser']);
            Route::post('/{id}/enable', [AuthController::class, 'enableUser']);
            Route::delete('/{id}', [AuthController::class, 'deleteUser']);
        });

        // Admin Creation
        Route::post('/create-admin', [AuthController::class, 'createAdmin']);
        Route::post('/create-priest', [AuthController::class, 'createPriest']);
        Route::post('/create-cashier', [AuthController::class, 'createCashier']);

        // Manage Requests
        Route::prefix('requests')->group(function () {
            Route::get('/', [ManageRequestController::class, 'index']);
            Route::get('/{id}', [ManageRequestController::class, 'show']);
            Route::post('/{id}/approve', [ManageRequestController::class, 'approve']);
            Route::post('/{id}/complete', [ManageRequestController::class, 'complete']);
            Route::post('/{id}/cancel', [ManageRequestController::class, 'cancel']);
            Route::post('/{id}/pay', [ManageRequestController::class, 'pay']);
            Route::post('/{id}/reschedule', [ManageRequestController::class, 'reschedule']);
            Route::post('/{id}/assign-priest', [ManageRequestController::class, 'assignPriest']);
            Route::post('/{id}/downpayment-due', [ManageRequestController::class, 'updateDownpaymentDue']);
            Route::get('/form-details', [ManageRequestController::class, 'getFormDetails']);
            Route::get('/export', [ManageRequestController::class, 'export']);
        });

        Route::post('/walk-in-booking', [WalkInBookingController::class, 'store']);

        // Parish history (read only)
        Route::prefix('history')->group(function () {
            Route::get('/services', [HistoryController::class, 'services']);
            Route::get('/services/{id}', [HistoryController::class, 'serviceTimeline']);
            Route::get('/transactions', [HistoryController::class, 'transactions']);
            Route::get('/activity', [HistoryController::class, 'activity']);
        });

        // Priest schedules (secretary checks who is free before assigning)
        Route::middleware('role:secretary')->prefix('priests')->group(function () {
            Route::get('/schedule-summary', [PriestScheduleController::class, 'summary']);
            Route::get('/time-off', [PriestTimeOffController::class, 'index']);
            Route::get('/assignment-conflicts', [PriestTimeOffController::class, 'assignmentConflicts']);
            Route::get('/{id}/schedule', [PriestScheduleController::class, 'show']);
            Route::post('/{priestId}/time-off', [PriestTimeOffController::class, 'store']);
            Route::delete('/{priestId}/time-off/{id}', [PriestTimeOffController::class, 'destroy']);
        });

        // Certificate generation (secretary only)
        Route::middleware('role:secretary')->prefix('certificates')->group(function () {
            Route::get('/baptism-records', [CertificateController::class, 'baptismRecords']);
            Route::get('/requests', [CertificateController::class, 'certificateRequests']);
            Route::get('/issued', [CertificateController::class, 'issued']);
            Route::post('/issue', [CertificateController::class, 'issue']);

            // Paid reprints: request → cashier marks paid → release
            Route::get('/reprint-fee', [CertificateReprintController::class, 'getFee']);
            Route::put('/reprint-fee', [CertificateReprintController::class, 'updateFee']);
            Route::get('/reprints', [CertificateReprintController::class, 'index']);
            Route::post('/issued/{issuedId}/reprint', [CertificateReprintController::class, 'store']);
            Route::post('/reprints/{id}/release', [CertificateReprintController::class, 'release']);
            Route::post('/reprints/{id}/cancel', [CertificateReprintController::class, 'cancel']);
        });
        Route::get('/secretary/monthly-overview', [SecretaryDashboardController::class, 'monthlyOverview']);
        Route::get('/cashier/monthly-overview', [SecretaryDashboardController::class, 'monthlyOverview']);
        // Plain-language dashboard insights (?for=secretary|cashier)
        Route::get('/dashboard/insights', [SecretaryDashboardController::class, 'insights']);

        // Cashier finance
        Route::prefix('cashier')->group(function () {
            Route::get('/dashboard', [CashierController::class, 'dashboard']);
            Route::get('/unpaid-requests', [CashierController::class, 'unpaidRequests']);
            Route::get('/transactions', [CashierController::class, 'transactions']);
            Route::get('/daily-report', [CashierController::class, 'dailyReport']);
            Route::get('/general-report', [CashierController::class, 'generalReport']);

            Route::get('/income-sharing', [IncomeSharingController::class, 'show']);

            Route::middleware('role:cashier')->group(function () {
                Route::get('/certificate-reprints', [CertificateReprintController::class, 'cashierIndex']);
                Route::post('/certificate-reprints/{id}/pay', [CertificateReprintController::class, 'markPaid']);
                Route::put('/income-sharing', [IncomeSharingController::class, 'update']);
            });
        });

        // Church expenses (secretary compiles & forwards, cashier verifies or returns)
        Route::prefix('expenses')->group(function () {
            Route::get('/', [ChurchExpenseController::class, 'index']);
            Route::post('/', [ChurchExpenseController::class, 'store']);
            Route::post('/categories', [ChurchExpenseController::class, 'storeCategory']);
            Route::post('/forward', [ChurchExpenseController::class, 'forward']);
            Route::post('/verify', [ChurchExpenseController::class, 'verify']);
            Route::put('/{id}', [ChurchExpenseController::class, 'update']);
            Route::delete('/{id}', [ChurchExpenseController::class, 'destroy']);
            Route::post('/{id}/return', [ChurchExpenseController::class, 'returnToSecretary']);
        });

        // Mass collections (secretary records, cashier approves)
        Route::prefix('mass-collections')->group(function () {
            Route::get('/', [MassCollectionController::class, 'index']);
            Route::post('/', [MassCollectionController::class, 'store']);
            Route::post('/{id}/approve', [MassCollectionController::class, 'approve']);
            Route::post('/{id}/reject', [MassCollectionController::class, 'reject']);
            Route::delete('/{id}', [MassCollectionController::class, 'destroy']);
        });

        // Donations (secretary records, cashier approves)
        Route::prefix('donations')->group(function () {
            Route::get('/', [DonationController::class, 'index']);
            Route::post('/', [DonationController::class, 'store']);
            Route::post('/{id}/approve', [DonationController::class, 'approve']);
            Route::post('/{id}/reject', [DonationController::class, 'reject']);
        });

        // Special intentions (secretary approve app → cashier confirms cash)
        Route::prefix('special-intentions')->group(function () {
            Route::get('/', [SpecialIntentionController::class, 'index']);
            Route::post('/', [SpecialIntentionController::class, 'store']);
            Route::post('/{id}/secretary-approve', [SpecialIntentionController::class, 'secretaryApprove']);
            Route::post('/{id}/secretary-reject', [SpecialIntentionController::class, 'secretaryReject']);
            Route::post('/{id}/approve', [SpecialIntentionController::class, 'approve']);
            Route::post('/{id}/reject', [SpecialIntentionController::class, 'reject']);
            Route::delete('/{id}', [SpecialIntentionController::class, 'destroy']);
        });

        // Baptism Management
        Route::prefix('baptisms')->group(function () {
            Route::get('/processed', [ManageRequestController::class, 'getProcessedBaptisms']);
            Route::get('/{id}', [ManageRequestController::class, 'getBaptismDetails']);
            Route::put('/{id}/status', [ManageRequestController::class, 'updateBaptismStatus']);
        });

        // Funeral Mass Management
        Route::prefix('funeral-masses')->group(function () {
            Route::get('/processed', [ManageRequestController::class, 'getProcessedFuneralMasses']);
            Route::put('/{id}/status', [ManageRequestController::class, 'updateFuneralMassStatus']);
        });

        // House Blessings
        Route::prefix('house-blessings')->group(function () {
            Route::get('/', [ManageRequestController::class, 'getHouseBlessings']);
            Route::put('/{id}/status', [ManageRequestController::class, 'updateHouseBlessingStatus']);
        });

        // Marriage Management
        Route::prefix('marriages')->group(function () {
            Route::get('/processed', [ManageRequestController::class, 'getProcessedMarriages']);
            Route::put('/{id}/status', [ManageRequestController::class, 'updateMarriageStatus']);
        });

        // Church Services Management
        Route::prefix('church-services')->group(function () {
            Route::get('/', [ChurchServiceController::class, 'index']);
            Route::post('/', [ChurchServiceController::class, 'store']);
            Route::put('/{id}', [ChurchServiceController::class, 'update']);
            Route::delete('/{id}', [ChurchServiceController::class, 'destroy']);
            Route::put('/{id}/fee', [ChurchServiceController::class, 'updateFee']);
            Route::put('/{id}/slots', [ChurchServiceController::class, 'updateSlots']);
        });

        // Inventory Management 
        Route::prefix('inventory')->group(function () {
            Route::get('/categories', [InventoryController::class, 'getCategories']);
            Route::get('/borrowed', [InventoryController::class, 'getBorrowed']);
            Route::get('/borrow-records', [InventoryController::class, 'getAllBorrowRecords']);
            Route::get('/overdue', [InventoryController::class, 'getOverdue']);
            Route::get('/available', [InventoryController::class, 'getAvailable']);
            Route::get('/statistics', [InventoryController::class, 'getStatistics']);
            Route::get('/search', [InventoryController::class, 'search']);
            Route::get('/history', [InventoryController::class, 'history']);
            
            // GENERIC ROUTES AFTER
            Route::get('/', [InventoryController::class, 'index']);
            Route::post('/', [InventoryController::class, 'store']);
            Route::get('/{id}', [InventoryController::class, 'show']);
            Route::put('/{id}', [InventoryController::class, 'update']);
            Route::delete('/{id}', [InventoryController::class, 'destroy']);
            Route::post('/{id}/borrow', [InventoryController::class, 'borrow']);
            Route::post('/{id}/return', [InventoryController::class, 'returnItem']);
            Route::get('/{id}/history', [InventoryController::class, 'getBorrowHistory']);
        });
    });

    // ============ PARISHIONER ROUTES ============
    Route::middleware('role:parishioner')->prefix('parishioner')->group(function () {
        // Profile
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);

        // Baptism Forms
        Route::prefix('baptism-forms')->group(function () {
            Route::get('/', [BaptismFormController::class, 'index']);
            Route::post('/', [BaptismFormController::class, 'store']);
            Route::get('/{id}', [BaptismFormController::class, 'show']);
            Route::get('/{id}/godparents', [BaptismFormController::class, 'getGodparents']);

            Route::post('/{id}/godparents', [BaptismFormController::class, 'addGodparent']);
            Route::post('/{id}/godparents/bulk', [BaptismFormController::class, 'bulkAddGodparents']);
            Route::delete('/{baptismId}/godparents/{godparentId}', [BaptismFormController::class, 'removeGodparent']);
        });

        // Service Forms
        Route::prefix('service-forms')->group(function () {
            Route::get('/', [ServiceFormController::class, 'index']);
            Route::post('/', [ServiceFormController::class, 'store']);
            Route::get('/{id}', [ServiceFormController::class, 'show']);
        });

        // Certificate Forms
        Route::prefix('certificate-forms')->group(function () {
            Route::get('/', [CertificateFormController::class, 'index']);
            Route::post('/', [CertificateFormController::class, 'store']);
            Route::get('/{id}', [CertificateFormController::class, 'show']);
        });

        // Manage Requests
        Route::post('/manage-requests', [ManageRequestController::class, 'store']);
        Route::post('/manage-requests/expire-pending', [ManageRequestController::class, 'expirePendingRequests']);
        Route::get('/requests', [ManageRequestController::class, 'getUserRequests']);
        Route::post('/requests/{id}/cancel', [ManageRequestController::class, 'cancelOwnRequest']);
        // Request lost its time to another booking: pick a new time, or keep it cancelled
        Route::post('/requests/{id}/conflict/reschedule', [ManageRequestController::class, 'rescheduleConflict']);
        Route::post('/requests/{id}/conflict/keep-cancelled', [ManageRequestController::class, 'keepConflictCancelled']);
        Route::get('/statistics', [ManageRequestController::class, 'getUserStatistics']);

        // Phone (push) notifications: the app saves / removes its Expo push token
        Route::post('/push-token', [\App\Http\Controllers\PushTokenController::class, 'store']);
        Route::delete('/push-token', [\App\Http\Controllers\PushTokenController::class, 'destroy']);

        // Special intentions (parishioner requests)
        Route::get('/special-intentions', [SpecialIntentionController::class, 'parishionerIndex']);
        Route::post('/special-intentions', [SpecialIntentionController::class, 'storeParishioner']);

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::get('/unread', [NotificationController::class, 'unreadNotifications']);
            Route::get('/deleted', [NotificationController::class, 'deleted']);
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::post('/{id}/mark-read', [NotificationController::class, 'markAsRead']);
            Route::post('/{id}/restore', [NotificationController::class, 'restore']);
            Route::delete('/{id}', [NotificationController::class, 'destroy']);
        });
    });

    // ============ PRIEST ROUTES ============
    Route::middleware('role:priest')->prefix('priest')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/availability', [AuthController::class, 'updatePriestAvailability']);
        Route::get('/calendar', [PriestScheduleController::class, 'myCalendar']);
        Route::post('/time-off', [PriestTimeOffController::class, 'myStore']);
        Route::put('/time-off/{id}', [PriestTimeOffController::class, 'myUpdate']);
        Route::delete('/time-off/{id}', [PriestTimeOffController::class, 'myDestroy']);
        Route::get('/assigned-requests', [ManageRequestController::class, 'getAssignedRequests']);
        Route::get('/monthly-activity', [PriestDashboardController::class, 'monthlyActivity']);
        Route::put('/requests/{id}/status', [ManageRequestController::class, 'updateRequestStatus']);
        Route::post('/requests/{id}/complete', [ManageRequestController::class, 'priestComplete']);

        // Read-only finance & inventory (view only — no write actions)
        Route::get('/income', [CashierController::class, 'dailyReport']);
        Route::get('/expenses', [ChurchExpenseController::class, 'priestIndex']);
        Route::get('/general-report', [CashierController::class, 'generalReport']);
        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::get('/inventory/categories', [InventoryController::class, 'getCategories']);
        Route::get('/inventory/history', [InventoryController::class, 'history']);
        Route::get('/inventory/{id}', [InventoryController::class, 'show']);

        Route::prefix('history')->group(function () {
            Route::get('/services', [HistoryController::class, 'services']);
            Route::get('/services/{id}', [HistoryController::class, 'serviceTimeline']);
            Route::get('/transactions', [HistoryController::class, 'transactions']);
            Route::get('/activity', [HistoryController::class, 'activity']);
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::get('/unread', [NotificationController::class, 'unreadNotifications']);
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::post('/{id}/mark-read', [NotificationController::class, 'markAsRead']);
            Route::delete('/{id}', [NotificationController::class, 'destroy']);
        });
    });
});

// ============ ADDITIONAL ROUTES ============

// Godparents
Route::prefix('godparents')->middleware('auth:sanctum')->group(function () {
    Route::get('/baptism/{baptismId}', [GodparentController::class, 'getByBaptismForm']);
    Route::post('/', [GodparentController::class, 'store']);
    Route::delete('/{id}', [GodparentController::class, 'destroy']);
});