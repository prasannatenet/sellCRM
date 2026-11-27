<?php

use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadImportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isSuperAdmin()) {
        return view('admin.dashboard');
    }

    if ($user->isTeamLeader()) {
        return view('dashboards.team-leader');
    }

    return view('dashboards.employee');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'permission:leads'])->get('/leads', [LeadController::class, 'index'])
    ->name('leads.index');
Route::middleware(['auth', 'permission:leads'])->get('/leads/{lead}', [LeadController::class, 'show'])
    ->whereNumber('lead')
    ->name('leads.show');
Route::middleware(['auth', 'permission:leads'])->get('/leads/{lead}/edit', [LeadController::class, 'edit'])
    ->whereNumber('lead')
    ->name('leads.edit');
Route::middleware(['auth', 'permission:leads'])->put('/leads/{lead}', [LeadController::class, 'update'])
    ->whereNumber('lead')
    ->name('leads.update');

Route::middleware(['auth', 'permission:imports'])->prefix('leads/imports')->name('leads.imports.')->group(function () {
    Route::get('/', [LeadImportController::class, 'index'])->name('index');
    Route::post('/preview', [LeadImportController::class, 'preview'])->name('preview');
    Route::post('/confirm', [LeadImportController::class, 'confirm'])->name('confirm');
    Route::post('/cancel', [LeadImportController::class, 'cancel'])->name('cancel');
});

Route::middleware(['auth', 'permission:teams'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/create', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
    Route::post('/teams/{team}/members', [TeamController::class, 'storeMember'])->name('teams.members.store');
    Route::post('/teams/{team}/members/assign', [TeamController::class, 'assignEmployee'])->name('teams.members.assign');
    Route::put('/teams/{team}/members/{member}/permissions', [TeamController::class, 'updatePermissions'])
        ->name('teams.members.permissions.update');
});

Route::middleware(['auth', 'permission:employees'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
});

Route::middleware(['auth', 'permission:employees'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/industries', [IndustryController::class, 'index'])->name('industries.index');
    Route::post('/industries', [IndustryController::class, 'store'])->name('industries.store');
    Route::get('/industries/{industry}/edit', [IndustryController::class, 'edit'])->name('industries.edit');
    Route::put('/industries/{industry}', [IndustryController::class, 'update'])->name('industries.update');
    Route::delete('/industries/{industry}', [IndustryController::class, 'destroy'])->name('industries.destroy');
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/locations/countries', [LocationController::class, 'storeCountry'])->name('locations.countries.store');
    Route::post('/locations/states', [LocationController::class, 'storeState'])->name('locations.states.store');
    Route::post('/locations/cities', [LocationController::class, 'storeCity'])->name('locations.cities.store');
    Route::get('/designations', [DesignationController::class, 'index'])->name('designations.index');
    Route::post('/designations', [DesignationController::class, 'store'])->name('designations.store');
    Route::post('/designations/{designation}/move', [DesignationController::class, 'move'])->name('designations.move');
    Route::put('/designations/{designation}', [DesignationController::class, 'update'])->name('designations.update');
    Route::delete('/designations/{designation}', [DesignationController::class, 'destroy'])->name('designations.destroy');
});

require __DIR__.'/auth.php';
