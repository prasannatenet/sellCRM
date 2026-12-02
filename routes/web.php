<?php

use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\AdminConvertedLeadsController;
use App\Http\Controllers\CallsController;
use App\Http\Controllers\DataAllocationController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DataCallLogController;
use App\Http\Controllers\DataDistributionController;
use App\Http\Controllers\DataImportController;
use App\Http\Controllers\DataNoteController;
use App\Http\Controllers\LeadShareController;
use App\Http\Controllers\EmployeeActivityController;
use App\Http\Controllers\MyTeamController;
use App\Http\Controllers\MyLeadsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Models\Data;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $user = auth()->user();
    $hasConfiguredDesignation = $user->designationRecord?->permissions_configured ?? false;
    if ($hasConfiguredDesignation) {
        abort_unless($user->hasPermission('dashboard'), 403);
    }

    $designationName = mb_strtolower((string) ($user->designationRecord?->name ?? $user->designation));
    $isOrganizationAdmin = $user->isSuperAdmin()
        || in_array($user->role, ['admin', 'head'], true)
        || str_contains($designationName, 'admin')
        || str_contains($designationName, 'head');

    if ($isOrganizationAdmin) {
        return view('admin.dashboard');
    }

    if ($user->isTeamLeader()) {
        $canViewTeamWorkspace = ! $hasConfiguredDesignation || $user->hasPermission('teams');
        $activeTeamMembers = fn ($query) => $query
            ->where('is_active', true)
            ->where('user_id', '<>', $user->id)
            ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true));
        $teams = collect();
        $members = collect();

        if ($canViewTeamWorkspace) {
            $teams = $user->ledTeamsWithActiveMembers()
                ->with([
                    'members' => fn ($query) => $activeTeamMembers($query)
                        ->with('user:id,name,designation,is_active'),
                ])
                ->withCount([
                    'members as active_team_members_count' => $activeTeamMembers,
                ])
                ->get();
            $members = $teams->flatMap(fn ($team) => $team->members->pluck('user'))
                ->filter()
                ->unique('id')
                ->values();
        }

        $canViewData = $user->hasPermission('data');
        $myDataCount = null;
        $myRecentData = collect();

        if ($canViewData) {
            $myDataQuery = Data::query()->visibleTo($user)->where(function ($query) use ($user) {
                $query->where('owner_id', $user->getKey())
                    ->orWhereHas('allocatedTeam', fn ($team) => $team->where('is_active', true)->where(function ($team) use ($user) {
                        $team->where('leader_id', $user->getKey())->orWhereHas('members', fn ($members) => $members
                            ->where('user_id', $user->getKey())->where('is_active', true));
                    }));
            });
            $myDataCount = (clone $myDataQuery)->count();
            $myRecentData = $myDataQuery
                ->with('industry')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->take(4)
                ->get();
        }

        return view('dashboards.team-leader', [
            'teams' => $teams,
            'members' => $members,
            'canViewTeamWorkspace' => $canViewTeamWorkspace,
            'canViewData' => $canViewData,
            'myDataCount' => $myDataCount,
            'myRecentData' => $myRecentData,
        ]);
    }

    $canViewData = $user->hasPermission('data');
    $myDataQuery = Data::query()->visibleTo($user)->where(function ($query) use ($user) {
        $query->where('owner_id', $user->getKey())
            ->orWhereHas('allocatedTeam', fn ($team) => $team->where('is_active', true)->where(function ($team) use ($user) {
                $team->where('leader_id', $user->getKey())->orWhereHas('members', fn ($members) => $members
                    ->where('user_id', $user->getKey())->where('is_active', true));
            }));
    });
    $myData = $canViewData ? (clone $myDataQuery)->count() : null;
    $myDataThisMonth = $canViewData
        ? (clone $myDataQuery)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count()
        : null;
    $myRecentData = $canViewData
        ? (clone $myDataQuery)
            ->with('industry')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->take(5)
            ->get()
        : collect();
    $myStatuses = $canViewData
        ? (clone $myDataQuery)
            ->selectRaw('data_type, COUNT(*) as total')
            ->whereNotNull('data_type')
            ->groupBy('data_type')
            ->orderByDesc('total')
            ->take(4)
            ->get()
        : collect();

    return view('dashboards.employee', [
        'canViewData' => $canViewData,
        'myData' => $myData,
        'myDataThisMonth' => $myDataThisMonth,
        'myRecentData' => $myRecentData,
        'myStatuses' => $myStatuses,
        'myStatusTotal' => max(1, $myStatuses->sum('total')),
    ]);
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->get('/my-team', [MyTeamController::class, 'index'])
    ->name('my-team.index');
Route::middleware('auth')->group(function (): void {
    Route::get('/my-leads', [MyLeadsController::class, 'index'])->name('my-leads.index');
    Route::post('/my-leads/share', [MyLeadsController::class, 'share'])->name('my-leads.share');
    Route::post('/my-leads/share-requests/{activity}/approve', [MyLeadsController::class, 'approve'])
        ->whereNumber('activity')->name('my-leads.share-requests.approve');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/my-activity', [EmployeeActivityController::class, 'mine'])->name('my-activity');
    Route::post('/employee-activity/heartbeat', [EmployeeActivityController::class, 'heartbeat'])->name('employee-activity.heartbeat');
    Route::post('/employee-activity/state', [EmployeeActivityController::class, 'state'])->name('employee-activity.state');
    Route::get('/live-activity', [EmployeeActivityController::class, 'index'])->name('live-activity.index');
    Route::get('/live-activity/snapshot', [EmployeeActivityController::class, 'snapshot'])->name('live-activity.snapshot');
    Route::get('/live-activity/employees/{employee}', [EmployeeActivityController::class, 'employee'])->whereNumber('employee')->name('live-activity.employee');
});

Route::middleware('auth')->get('/reports', [ReportsController::class, 'index'])->name('reports.index');
Route::middleware('auth')->get('/admin/leads', [AdminConvertedLeadsController::class, 'index'])->name('admin.leads.index');
Route::middleware('auth')->put('/admin/leads/{data}', [AdminConvertedLeadsController::class, 'update'])
    ->whereNumber('data')->name('admin.leads.update');

Route::middleware(['auth', 'permission:calls'])->get('/calls', [CallsController::class, 'index'])
    ->name('calls.index');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'permission:data'])->get('/data', [DataController::class, 'index'])
    ->name('data.index');
Route::middleware('auth')->post('/data/{data}/call-logs', [DataCallLogController::class, 'store'])
    ->whereNumber('data')->name('data.call-logs.store');
Route::middleware('auth')->patch('/data/call-logs/{callLog}/details', [DataCallLogController::class, 'updateDetails'])
    ->whereNumber('callLog')->name('data.call-logs.details');
Route::middleware(['auth', 'permission:data', 'permission:distribution'])->get('/data/distribution/allocations', [DataAllocationController::class, 'index'])
    ->name('data.distribution.allocations');
Route::middleware(['auth', 'permission:distribution'])->get('/data/distribution', [DataDistributionController::class, 'create'])
    ->name('data.distribution.create');
Route::middleware(['auth', 'permission:distribution'])->post('/data/distribution/preview', [DataDistributionController::class, 'preview'])
    ->name('data.distribution.preview');
Route::middleware(['auth', 'permission:distribution'])->post('/data/distribution', [DataDistributionController::class, 'store'])
    ->name('data.distribution.store');
Route::middleware('auth')->patch('/data/{data}/data-type', [DataController::class, 'updateDataType'])
    ->whereNumber('data')
    ->name('data.data-type.update');
Route::middleware('auth')->post('/data/{data}/share', [LeadShareController::class, 'store'])
    ->whereNumber('data')->name('data.share');
Route::middleware(['auth', 'permission:data'])->post('/data/{data}/notes', [DataNoteController::class, 'store'])
    ->whereNumber('data')->name('data.notes.store');
Route::middleware(['auth', 'permission:data'])->get('/data/import-sample', [DataImportController::class, 'sample'])
    ->name('data.imports.sample');
Route::middleware(['auth', 'permission:data'])->get('/data/{data}', [DataController::class, 'show'])
    ->whereNumber('data')
    ->name('data.show');
Route::middleware(['auth', 'permission:data'])->get('/data/{data}/edit', [DataController::class, 'edit'])
    ->whereNumber('data')
    ->name('data.edit');
Route::middleware(['auth', 'permission:data'])->put('/data/{data}', [DataController::class, 'update'])
    ->whereNumber('data')
    ->name('data.update');

Route::middleware(['auth', 'permission:imports'])->prefix('data/imports')->name('data.imports.')->group(function () {
    Route::get('/', [DataImportController::class, 'index'])->name('index');
    Route::post('/preview', [DataImportController::class, 'preview'])->name('preview');
    Route::post('/confirm', [DataImportController::class, 'confirm'])->name('confirm');
    Route::post('/cancel', [DataImportController::class, 'cancel'])->name('cancel');
});

Route::get('/leads/imports', fn (Request $request) => redirect()->route(
    'data.imports.index',
    $request->query(),
    301,
));
Route::get('/leads/import-sample', fn (Request $request) => redirect()->route(
    'data.imports.sample',
    $request->query(),
    301,
));
Route::get('/leads/{lead}/edit', fn (int $lead) => redirect()->route('data.edit', $lead, 301))
    ->whereNumber('lead');
Route::get('/leads/{lead}', fn (int $lead) => redirect()->route('data.show', $lead, 301))
    ->whereNumber('lead');
Route::get('/leads', fn (Request $request) => redirect()->route('data.index', $request->query(), 301));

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
