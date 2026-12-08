<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TaskAssignmentController;
use App\Http\Controllers\Admin\WorkHourController;
use App\Http\Controllers\Customer\CustomerRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ModuleDocumentController;
use App\Http\Controllers\Staff\TaskController as StaffTaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::prefix('module-input')->name('module-documents.')->middleware('role:admin,staff,customer')->group(function () {
        Route::get('/', [ModuleDocumentController::class, 'index'])->name('index');
        Route::post('/', [ModuleDocumentController::class, 'store'])->name('store');
        Route::get('/{moduleDocument}/edit', [ModuleDocumentController::class, 'edit'])->name('edit');
        Route::put('/{moduleDocument}', [ModuleDocumentController::class, 'update'])->name('update');
        Route::delete('/{moduleDocument}', [ModuleDocumentController::class, 'destroy'])->name('destroy');
        Route::get('/{moduleDocument}/file', [ModuleDocumentController::class, 'show'])->name('show');
    });

    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'staff' => redirect()->route('staff.dashboard'),
            'customer' => redirect()->route('customer.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
    Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
    Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    Route::post('/holidays/sync', [HolidayController::class, 'sync'])->name('holidays.sync');

    Route::get('/work-hours', [WorkHourController::class, 'index'])->name('work-hours.index');
    Route::put('/work-hours', [WorkHourController::class, 'update'])->name('work-hours.update');
    Route::get('/tasks', [TaskAssignmentController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}/preview', [TaskAssignmentController::class, 'preview'])->name('tasks.preview');
    Route::post('/tasks/{task}/assign', [TaskAssignmentController::class, 'assign'])->name('tasks.assign');
});

Route::prefix('staff')->name('staff.')->middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/dashboard', [StaffTaskController::class, 'index'])->name('dashboard');
    Route::get('/tasks', [StaffTaskController::class, 'tasks'])->name('tasks.index');
    Route::get('/progress', [StaffTaskController::class, 'progress'])->name('progress.index');
    Route::get('/tasks/{task}', [StaffTaskController::class, 'show'])->name('tasks.show');
    Route::post('/tasks/{task}/accept', [StaffTaskController::class, 'accept'])->name('tasks.accept');
    Route::patch('/tasks/{task}/priority', [StaffTaskController::class, 'updatePriority'])->name('tasks.priority.update');
    Route::post('/tasks/{task}/activity-logs', [StaffTaskController::class, 'storeActivityLog'])->name('tasks.activity-logs.store');
    Route::post('/tasks/{task}/review', [StaffTaskController::class, 'submitForReview'])->name('tasks.review');
    Route::post('/tasks/{task}/complete', [StaffTaskController::class, 'complete'])->name('tasks.complete');
});

Route::prefix('customer')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/dashboard', [CustomerRequestController::class, 'index'])->name('dashboard');
    Route::get('/form', [CustomerRequestController::class, 'form'])->name('form');
    Route::post('/form', [CustomerRequestController::class, 'store'])->name('form.store');
});

require __DIR__.'/auth.php';
