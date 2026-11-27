<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $selectedMonth = $validated['month'] ?? null;
        $monthStart = $selectedMonth === null
            ? null
            : \DateTimeImmutable::createFromFormat('!Y-m', $selectedMonth);
        $nextMonth = $monthStart?->modify('+1 month')->format('Y-m-d');

        $leads = Lead::query()
            ->with(['industry', 'owner'])
            ->when(
                ! auth()->user()->isSuperAdmin(),
                fn ($query) => $query->where('owner_id', auth()->id()),
            )
            ->when(
                $monthStart !== null && $nextMonth !== null,
                fn ($query) => $query
                    ->where('lead_month', '>=', $monthStart->format('Y-m-d'))
                    ->where('lead_month', '<', $nextMonth),
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('leads.index', [
            'leads' => $leads,
            'selectedMonth' => $selectedMonth,
        ]);
    }
}
