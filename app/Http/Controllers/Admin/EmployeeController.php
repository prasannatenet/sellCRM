<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $employees = User::query()
            ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, 'admin', 'head'])
            ->where(function ($query): void {
                $query->whereNull('designation')
                    ->orWhere(function ($query): void {
                        $query->whereRaw('LOWER(designation) NOT LIKE ?', ['%admin%'])
                            ->whereRaw('LOWER(designation) NOT LIKE ?', ['%head%']);
                    });
            })
            ->whereDoesntHave('designationRecord', fn ($designation) => $designation
                ->whereRaw('LOWER(name) LIKE ?', ['%admin%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%head%']))
            ->with(['teams:id,name,code'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.employees.index', compact('employees'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.employees.create', [
            'designations' => Designation::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'employee_id' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,employee_id'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'address' => ['nullable', 'string', 'max:1000'],
            'designation_id' => ['required', 'integer', 'exists:designations,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $employee = User::create([
                'name' => $validated['name'],
                'employee_id' => strtoupper($validated['employee_id']),
                'mobile' => $validated['mobile'],
                'email' => $validated['email'],
                'address' => $validated['address'] ?? null,
                'designation' => Designation::findOrFail($validated['designation_id'])->name,
                'designation_id' => $validated['designation_id'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_EMPLOYEE,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee created successfully.');
    }

    /**
     * Display the specified resource.
     */
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $employee): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($this->isEmployeeAccount($employee), 404);

        $membership = $employee->teamMemberships()
            ->where('is_active', true)
            ->whereHas('team')
            ->with('permissions')
            ->first();

        return view('admin.employees.edit', [
            'employee' => $employee,
            'membership' => $membership,
            'designations' => Designation::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('group')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $employee): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($this->isEmployeeAccount($employee), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'employee_id' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'employee_id')->ignore($employee->id)],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'designation_id' => ['required', 'integer', 'exists:designations,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($validated, $employee) {
            $designation = Designation::findOrFail($validated['designation_id']);

            $employee->update([
                'name' => $validated['name'],
                'employee_id' => strtoupper($validated['employee_id']),
                'mobile' => $validated['mobile'],
                'email' => $validated['email'],
                'address' => $validated['address'] ?? null,
                'designation' => $designation->name,
                'designation_id' => $validated['designation_id'],
                'password' => ! empty($validated['password']) ? Hash::make($validated['password']) : $employee->password,
            ]);

            $membership = $employee->teamMemberships()
                ->where('is_active', true)
                ->whereHas('team')
                ->first();

            if ($membership && ! $designation->permissions_configured) {
                $membership->permissions()->sync($validated['permission_ids'] ?? []);
            }
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $employee): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($this->isEmployeeAccount($employee), 404);

        $employee->update(['is_active' => false]);
        $employee->teamMemberships()->update(['is_active' => false]);

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee account deactivated.');
    }

    private function isEmployeeAccount(User $user): bool
    {
        if (in_array($user->role, [User::ROLE_SUPER_ADMIN, 'admin', 'head'], true)) {
            return false;
        }

        $designation = strtolower((string) ($user->designationRecord?->name ?? $user->designation));

        return ! str_contains($designation, 'admin') && ! str_contains($designation, 'head');
    }
}
