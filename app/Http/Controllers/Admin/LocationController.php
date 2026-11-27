<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('admin.locations.index', [
            'countries' => Country::with('states.cities')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeCountry(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:countries,name'],
        ]);

        Country::create($validated);

        return redirect()->route('admin.locations.index')
            ->with('success', 'Country created successfully.');
    }

    public function storeState(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('states', 'name')
                    ->where(fn ($query) => $query->where('country_id', $request->input('country_id'))),
            ],
        ]);

        State::create($validated);

        return redirect()->route('admin.locations.index')
            ->with('success', 'State created successfully.');
    }

    public function storeCity(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('cities', 'name')
                    ->where(fn ($query) => $query->where('state_id', $request->input('state_id'))),
            ],
        ]);

        City::create($validated);

        return redirect()->route('admin.locations.index')
            ->with('success', 'City created successfully.');
    }
}
