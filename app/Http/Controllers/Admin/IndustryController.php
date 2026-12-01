<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IndustryController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.industries.index', [
            'industries' => Industry::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $this->normalizeCode($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:industries,code'],
        ]);

        Industry::create($validated);

        return redirect()->route('admin.industries.index')
            ->with('success', 'Industry type created successfully.');
    }

    public function edit(Industry $industry): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.industries.edit', ['industry' => $industry]);
    }

    public function update(Request $request, Industry $industry): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $this->normalizeCode($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('industries', 'code')->ignore($industry->id),
            ],
        ]);

        $industry->update($validated);

        return redirect()->route('admin.industries.index')
            ->with('success', 'Industry type updated successfully.');
    }

    public function destroy(Industry $industry): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        if ($industry->data()->exists()) {
            return redirect()->route('admin.industries.index')
                ->withErrors(['industry' => 'This industry cannot be deleted while data records are assigned to it.']);
        }

        $industry->delete();

        return redirect()->route('admin.industries.index')
            ->with('success', 'Industry type deleted successfully.');
    }

    private function normalizeCode(Request $request): void
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
    }
}
