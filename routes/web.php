<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceRecordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\MaintenanceAttachmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MaintenancePartController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Settings\UserManagementController;
use App\Http\Controllers\DefectTypeController;
use App\Http\Controllers\MaintenanceRepairWorkController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\VehicleAttachmentController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PartCategoryController;
use App\Http\Controllers\PartUnitController;
use App\Http\Controllers\PartTypeController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehousePartSettingController;
use App\Http\Controllers\InventoryTransactionController;
use App\Http\Controllers\InventoryStockController;
use App\Http\Controllers\CraneController;
use App\Http\Controllers\AfterInspectionController;
use App\Http\Controllers\CraneMaintenanceController;
use App\Http\Controllers\CraneAttachmentController;
use App\Http\Controllers\PartAttachmentController;
use App\Http\Controllers\AfterInspectionAttachmentController;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/offline', function () {
    return view('offline');
})->name('offline');

Route::middleware(['auth', 'role:admin,staff'])->group(function () {

    Route::get('/dashboard', [
        DashboardController::class,
        'index',
    ])->name('dashboard');

    Route::get('/reports', [
        ReportController::class,
        'index',
    ])->name('reports.index');

    Route::get('/reports/pdf', [
        ReportController::class,
        'pdf',
    ])->name('reports.pdf');

    Route::get('/reports/excel', [
        ReportController::class,
        'excel',
    ])->name('reports.excel');

    // Defect Types
    Route::resource('defect-types', DefectTypeController::class)
        ->except(['destroy']);

    Route::patch(
        '/defect-types/{defectType}/toggle-active',
        [DefectTypeController::class, 'toggleActive']
    )->name('defect-types.toggle-active');

    Route::get(
        '/vehicles/{vehicle}/available-defects',
        [MaintenanceRecordController::class, 'availableDefects']
    )->name('vehicles.available-defects');

    Route::post(
        '/maintenance/{maintenance}/visits',
        [MaintenanceRecordController::class, 'storeVisit']
    )->name('maintenance.visits.store');

    Route::patch(
        '/maintenance/{maintenance}/visits/{visit}/complete',
        [MaintenanceRecordController::class, 'completeVisit']
    )->name('maintenance.visits.complete');
    Route::patch(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/outcome',
        [MaintenanceRecordController::class, 'updateDefectOutcome']
    )->name('maintenance.visits.defects.outcome');
    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works',
        [MaintenanceRepairWorkController::class, 'store']
    )->name('maintenance.repair-works.store');

    Route::put(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}',
        [MaintenanceRepairWorkController::class, 'update']
    )->name('maintenance.repair-works.update');

    Route::delete(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}',
        [MaintenanceRepairWorkController::class, 'destroy']
    )->name('maintenance.repair-works.destroy');

    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/parts',
        [MaintenancePartController::class, 'store']
    )->name('maintenance.parts.store');

    Route::put(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/parts/{maintenancePart}',
        [MaintenancePartController::class, 'update']
    )->name('maintenance.parts.update');

    Route::delete(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/parts/{maintenancePart}',
        [MaintenancePartController::class, 'destroy']
    )->name('maintenance.parts.destroy');


    // Defect-specific Maintenance Visit Attachments

    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/attachments',
        [MaintenanceAttachmentController::class, 'store']
    )->name('maintenance.visits.defects.attachments.store');

    Route::delete(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/attachments/{attachment}',
        [MaintenanceAttachmentController::class, 'destroy']
    )->name('maintenance.visits.defects.attachments.destroy');

    // Repair Activity Attachments
    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/attachments',
        [MaintenanceAttachmentController::class, 'storeRepairWork']
    )->name('maintenance.repair-works.attachments.store');

    Route::delete(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/attachments/{attachment}',
        [MaintenanceAttachmentController::class, 'destroyRepairWork']
    )->name('maintenance.repair-works.attachments.destroy');

    // Inspection Management

    // New vehicle inspection: load defects for the selected vehicle.
    Route::get(
        '/inspections/vehicles/{vehicle}/available-defects',
        [InspectionController::class, 'vehicleDefects']
    )->name('inspections.vehicle-defects');

    // New crane inspection: load defects for the selected crane.
    Route::get(
        '/inspections/cranes/{crane}/available-defects',
        [InspectionController::class, 'craneDefects']
    )->name('inspections.crane-defects');

    Route::get(
        '/inspections/checklist',
        [InspectionController::class, 'checklist']
    )->name('inspections.checklist');

    // Existing inspection actions.
    Route::post(
        '/inspections/{inspection}/submit',
        [InspectionController::class, 'submit']
    )->name('inspections.submit');

    Route::post(
        '/inspections/{inspection}/review',
        [InspectionController::class, 'review']
    )->name('inspections.review');

    Route::get(
        '/inspections/{inspection}/available-defects',
        [InspectionController::class, 'availableDefects']
    )->name('inspections.available-defects');

    // Vehicle Inspection
    Route::get('/inspections', [InspectionController::class, 'vehicleIndex'])
        ->name('inspections.index');

    // Crane Inspection
    Route::get('/crane-inspections', [InspectionController::class, 'craneIndex'])
        ->name('crane-inspections.index');

    // Existing inspection CRUD
    Route::resource('inspections', InspectionController::class)
        ->except(['index']);

    //Crane Management
    Route::get('/cranes', [CraneController::class, 'index'])
        ->name('cranes.index');

    //Crane Maintenance Management
    // Route::resource('crane-maintenance', CraneMaintenanceController::class)
    // ->names('crane-maintenance');

    // Admin-only create must be registered before {crane}
    // Route::get('/cranes/create', [CraneController::class, 'create'])
    //     ->middleware('role:admin')
    //     ->name('cranes.create');

    Route::get('/cranes/{crane}', [CraneController::class, 'show'])
        ->whereNumber('crane')
        ->name('cranes.show');
});

Route::middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::resource('crane-maintenance', CraneMaintenanceController::class)
        ->parameters([
            'crane-maintenance' => 'maintenance',
        ])
        ->names('crane-maintenance');

    Route::get(
        '/cranes/{crane}/available-defects',
        [CraneController::class, 'availableDefects']
    )->name('cranes.available-defects');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::patch('/profile/avatar', [
        ProfileController::class,
        'updateAvatar',
    ])->name('profile.avatar.update');
});

Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::resource('vehicles', VehicleController::class)
        ->only([
            'create',
            'store',
            'edit',
            'update',
            'destroy',
        ]);

    Route::prefix('settings')
        ->name('settings.')
        ->group(function () {

            Route::get('/', [SettingsController::class, 'index'])
                ->name('index');

            Route::get('/users', [UserManagementController::class, 'index'])
                ->name('users.index');

            Route::get('/users/create', [UserManagementController::class, 'create'])
                ->name('users.create');

            Route::post('/users', [UserManagementController::class, 'store'])
                ->name('users.store');

            Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])
                ->name('users.update-role');

            Route::patch('/users/{user}/status', [UserManagementController::class, 'toggleActive'])
                ->name('users.toggle-active');
        });
    Route::post(
        '/vehicles/{vehicle}/attachments',
        [VehicleAttachmentController::class, 'store']
    )->name('vehicles.attachments.store');

    Route::delete(
        '/vehicles/{vehicle}/attachments/{attachment}',
        [VehicleAttachmentController::class, 'destroy']
    )->name('vehicles.attachments.destroy');

    //Crane Management

    Route::get('/cranes/create', [CraneController::class, 'create'])
        ->name('cranes.create');

    Route::post('/cranes', [CraneController::class, 'store'])
        ->name('cranes.store');

    Route::get('/cranes/{crane}/edit', [CraneController::class, 'edit'])
        ->name('cranes.edit');

    Route::put('/cranes/{crane}', [CraneController::class, 'update'])
        ->name('cranes.update');

    Route::delete('/cranes/{crane}', [CraneController::class, 'destroy'])
        ->name('cranes.destroy');

    // Crane Attachments

    Route::post(
        '/cranes/{crane}/attachments',
        [CraneAttachmentController::class, 'store']
    )->name('cranes.attachments.store');

    Route::delete(
        '/cranes/{crane}/attachments/{attachment}',
        [CraneAttachmentController::class, 'destroy']
    )->name('cranes.attachments.destroy');
});

Route::middleware(['auth', 'role:admin,staff'])->group(function () {

    Route::resource('vehicles', VehicleController::class)
        ->only([
            'index',
            'show',
        ]);

    Route::resource(
        'maintenance',
        MaintenanceRecordController::class
    )->parameters(['maintenance' => 'maintenance',]);

    Route::patch(
        '/maintenance-schedules/{maintenanceSchedule}/toggle-active',
        [MaintenanceScheduleController::class, 'toggleActive']
    )->name('maintenance-schedules.toggle-active');

    Route::resource(
        'maintenance-schedules',
        MaintenanceScheduleController::class
    );

    Route::get(
        '/vehicles/{vehicle}/maintenance-schedules',
        [MaintenanceScheduleController::class, 'forVehicle']
    )->name('vehicles.maintenance-schedules');

    // Notification

    Route::get(
        '/notifications',
        [NotificationController::class, 'index']
    )->name('notifications.index');

    Route::get(
        '/notifications/{notification}/read',
        [NotificationController::class, 'read']
    )->name('notifications.read');

    Route::post(
        '/notifications/read-all',
        [NotificationController::class, 'readAll']
    )->name('notifications.read-all');

    Route::patch(
        '/notifications/{notification}/unread',
        [NotificationController::class, 'unread']
    )->name('notifications.unread');

    // Maintenance-Attachment

    Route::post(
        '/maintenance/{maintenance}/attachments',
        [
            MaintenanceAttachmentController::class,
            'store',
        ]
    )->name(
        'maintenance.attachments.store'
    );

    Route::delete(
        '/maintenance/{maintenance}/attachments/{attachment}',
        [MaintenanceAttachmentController::class, 'destroyGeneral']
    )->name('maintenance.attachments.destroy');

    // Maintenance-Part

    // Legacy: parts directly under maintenance report
    Route::post(
        '/maintenance/{maintenance}/parts',
        [MaintenancePartController::class, 'store']
    )->name('maintenance.legacy-parts.store');

    Route::delete(
        '/maintenance/{maintenance}/parts/{maintenancePart}',
        [MaintenancePartController::class, 'destroy']
    )->name('maintenance.legacy-parts.destroy');

    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/parts/issue',
        [MaintenancePartController::class, 'confirmIssue']
    )->name('maintenance.parts.issue');

    Route::get(
        '/maintenance/{maintenance}/visits/{visit}/defects/{recordDefect}/repair-works/{repairWork}/parts/availability',
        [MaintenancePartController::class, 'availability']
    )->name('maintenance.parts.availability');

    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/inventory-issue/draft',
        [MaintenancePartController::class, 'prepareIssue']
    )->name('maintenance.visits.inventory-issue.prepare');

    Route::post(
        '/maintenance/{maintenance}/visits/{visit}/inventory-issue/{transactionId}/post',
        [MaintenancePartController::class, 'postIssue']
    )->name('maintenance.visits.inventory-issue.post');

    // Suppliers
    Route::resource('suppliers', SupplierController::class)
        ->except(['show', 'destroy']);

    Route::patch(
        '/suppliers/{supplier}/toggle-active',
        [SupplierController::class, 'toggleActive']
    )->name('suppliers.toggle-active');

    // Warehouses
    Route::resource('warehouses', WarehouseController::class)
        ->except(['show', 'destroy']);

    Route::patch(
        '/warehouses/{warehouse}/toggle-active',
        [WarehouseController::class, 'toggleActive']
    )->name('warehouses.toggle-active');

    // Warehouse Part Settings

    Route::resource('warehouse-part-settings', WarehousePartSettingController::class)
        ->except(['show'])
        ->parameters([
            'warehouse-part-settings' => 'warehousePartSetting',
        ]);

    // Parts Catalog - Admin Only
    Route::resource('parts', PartController::class)
        ->except('destroy');

    Route::post(
        '/parts/{part}/attachments',
        [PartAttachmentController::class, 'store']
    )->name('parts.attachments.store');

    Route::delete(
        '/parts/{part}/attachments/{attachment}',
        [PartAttachmentController::class, 'destroy']
    )->whereNumber('attachment')
        ->name('parts.attachments.destroy');

    Route::patch(
        '/parts/{part}/toggle-active',
        [PartController::class, 'toggleActive']
    )->name('parts.toggle-active');

    // Part master data — AJAX creation from Parts form
    Route::post(
        '/part-categories',
        [PartCategoryController::class, 'store']
    )->name('part-categories.store');

    Route::post(
        '/part-units',
        [PartUnitController::class, 'store']
    )->name('part-units.store');

    Route::post(
        '/part-types',
        [PartTypeController::class, 'store']
    )->name('part-types.store');

    Route::prefix('after-inspections')
        ->name('after-inspections.')
        ->controller(AfterInspectionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');

            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');

            Route::post('/{afterInspection}/submit', 'submit')
                ->name('submit');

            Route::post('/{afterInspection}/review', 'review')
                ->name('review');

            Route::get('/{afterInspection}/edit', 'edit')->name('edit');
            Route::put('/{afterInspection}', 'update')->name('update');

            Route::prefix('attachments')
                ->name('attachments.')
                ->controller(AfterInspectionAttachmentController::class)
                ->group(function () {
                    Route::post('/temporary', 'storeTemporary')
                        ->name('temporary.store');

                    Route::delete('/temporary/{attachment}', 'destroyTemporary')
                        ->name('temporary.destroy');
                });

            Route::delete(
                '/{afterInspection}/results/{result}/attachments/{attachment}',
                [AfterInspectionAttachmentController::class, 'destroy']
            )->name('results.attachments.destroy');

            Route::get('/{afterInspection}', 'show')->name('show');

            Route::post('/{afterInspection}/post-inventory', 'postInventory')
                ->name('post-inventory');
        });
});

// Inventory Transactions

Route::middleware(['auth', 'role:admin,staff'])
    ->prefix('inventory/transactions')
    ->name('inventory.transactions.')
    ->controller(InventoryTransactionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');

        Route::get('/create', 'create')->name('create');

        Route::post('/', 'store')->name('store');

        Route::get('/{transaction}', 'show')
            ->whereNumber('transaction')
            ->name('show');

        Route::get('/{transaction}/edit', 'edit')
            ->whereNumber('transaction')
            ->name('edit');

        Route::put('/{transaction}', 'update')
            ->whereNumber('transaction')
            ->name('update');

        Route::post('/{transaction}/post', 'post')
            ->whereNumber('transaction')
            ->name('post');

        Route::post('/{transaction}/cancel', 'cancel')
            ->whereNumber('transaction')
            ->name('cancel');

        Route::post(
            '/{transaction}/reverse',
            [InventoryTransactionController::class, 'reverse']
        )
            ->whereNumber('transaction')
            ->name('reverse');
    });


Route::middleware(['auth', 'role:admin,staff'])
    ->prefix('inventory/stock')
    ->name('inventory.stock.')
    ->controller(InventoryStockController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
    });

use App\Http\Controllers\ScheduleReplacementController;

Route::middleware(['auth', 'role:admin,staff'])
    ->prefix('schedule-replacements')
    ->name('schedule-replacements.')
    ->group(function () {

        // List
        Route::get('/', [
            ScheduleReplacementController::class,
            'index',
        ])->name('index');

        // Create
        Route::get('/create', [
            ScheduleReplacementController::class,
            'create',
        ])->name('create');

        Route::post('/', [
            ScheduleReplacementController::class,
            'store',
        ])->name('store');

        // Workflow actions
        Route::post('/{scheduleReplacement}/submit', [
            ScheduleReplacementController::class,
            'submit',
        ])->name('submit');

        // Edit
        Route::get('/{scheduleReplacement}/edit', [
            ScheduleReplacementController::class,
            'edit',
        ])->name('edit');

        Route::put('/{scheduleReplacement}', [
            ScheduleReplacementController::class,
            'update',
        ])->name('update');

        // Admin-only actions
        Route::middleware('role:admin')->group(function () {

            Route::post('/{scheduleReplacement}/review', [
                ScheduleReplacementController::class,
                'review',
            ])->name('review');

            Route::post('/{scheduleReplacement}/post-inventory', [
                ScheduleReplacementController::class,
                'postInventory',
            ])->name('post-inventory');
        });

        // Details (keep after specific routes)
        Route::get('/{scheduleReplacement}', [
            ScheduleReplacementController::class,
            'show',
        ])->name('show');

        // Route::get('/checklist/{vehicle}', [
        //     ScheduleReplacementController::class,
        //     'checklist',
        // ])->name('checklist');
    });

require __DIR__ . '/auth.php';
