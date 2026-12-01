<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.designations.index', [
            'designations' => Designation::with(['parent', 'children', 'permissions'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'roots' => Designation::with([
                'permissions',
                'children.permissions',
                'children.children.permissions',
                'children.children.children.permissions',
            ])
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'permissions' => Permission::orderBy('group')->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:designations,name'],
            'code' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:designations,code'],
            'parent_id' => ['nullable', 'integer', 'exists:designations,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
        ]);

        $sortOrder = Designation::query()
            ->when(
                $validated['parent_id'] ?? null,
                fn ($query) => $query->where('parent_id', $validated['parent_id']),
                fn ($query) => $query->whereNull('parent_id'),
            )
            ->max('sort_order');

        $permissionIds = $validated['permission_ids'] ?? [];
        unset($validated['permission_ids']);

        DB::transaction(function () use ($validated, $permissionIds, $request, $sortOrder): void {
            $designation = Designation::create([
                ...$validated,
                'sort_order' => ((int) $sortOrder) + 10,
                'handles_team' => $request->boolean('handles_team'),
                'is_active' => true,
                'permissions_configured' => true,
            ]);
            $designation->permissions()->sync($permissionIds);
        });

        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation created and added to the hierarchy.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Designation $designation): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('designations', 'name')->ignore($designation->id)],
            'code' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('designations', 'code')->ignore($designation->id)],
            'parent_id' => ['nullable', 'integer', 'exists:designations,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
        ]);

        if ($validated['parent_id'] == $designation->id) {
            return back()->withErrors(['parent_id' => 'A designation cannot report to itself.']);
        }

        if ($validated['parent_id'] && $this->isDescendant($designation, (int) $validated['parent_id'])) {
            return back()->withErrors(['parent_id' => 'Choose a parent outside this designation hierarchy.']);
        }

        $permissionIds = $validated['permission_ids'] ?? [];
        unset($validated['permission_ids']);

        DB::transaction(function () use ($designation, $validated, $permissionIds, $request): void {
            $designation->update([
                ...$validated,
                'handles_team' => $request->boolean('handles_team'),
                'permissions_configured' => true,
            ]);
            $designation->permissions()->sync($permissionIds);
        });

        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation hierarchy updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Designation $designation): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        DB::transaction(function () use ($designation): void {
            $designation->users()->update([
                'designation' => null,
                'designation_id' => null,
            ]);

            $designation->delete();
        });

        return redirect()->route('admin.designations.index')
            ->with('success', 'Designation deleted. Employees assigned to it are now unassigned.');
    }

    public function move(Request $request, Designation $designation): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'direction' => ['required', 'string', 'in:up,down'],
        ]);

        DB::transaction(function () use ($designation, $validated) {
            $siblingQuery = Designation::query()
                ->when(
                    $designation->parent_id,
                    fn ($query) => $query->where('parent_id', $designation->parent_id),
                    fn ($query) => $query->whereNull('parent_id'),
                )
                ->orderBy('sort_order')
                ->orderBy('name');

            $siblings = $siblingQuery->lockForUpdate()->get();

            $currentIndex = $siblings->search(fn (Designation $item) => $item->id === $designation->id);

            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $validated['direction'] === 'up'
                ? $currentIndex - 1
                : $currentIndex + 1;

            if ($targetIndex < 0 || $targetIndex >= $siblings->count()) {
                return;
            }

            $moving = $siblings[$currentIndex];
            $target = $siblings[$targetIndex];
            [$siblings[$currentIndex], $siblings[$targetIndex]] = [$target, $moving];

            foreach ($siblings as $index => $sibling) {
                $sibling->update(['sort_order' => ($index + 1) * 10]);
            }
        });

        return redirect()->route('admin.designations.index')
            ->with('success', 'Hierarchy position updated.');
    }

    private function isDescendant(Designation $designation, int $candidateParentId): bool
    {
        $childIds = $designation->children()->pluck('id');

        while ($childIds->isNotEmpty()) {
            if ($childIds->contains($candidateParentId)) {
                return true;
            }

            $childIds = Designation::whereIn('parent_id', $childIds)->pluck('id');
        }

        return false;
    }
}
