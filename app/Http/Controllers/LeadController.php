<?php

namespace App\Http\Controllers;

use App\Models\Industry;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'regex:/^(?:\d{4}-(?:0[1-9]|1[0-2])|unassigned)$/'],
            'industry' => ['nullable', 'regex:/^(?:[1-9]\d*|unassigned)$/'],
        ]);
        $selectedMonth = $validated['month'] ?? null;
        $selectedIndustry = $validated['industry'] ?? null;
        abort_if($selectedMonth === null && $selectedIndustry !== null, 404);

        $isUnassignedFolder = $selectedMonth === 'unassigned';
        $monthStart = $selectedMonth === null || $isUnassignedFolder
            ? null
            : \DateTimeImmutable::createFromFormat('!Y-m', $selectedMonth);
        $nextMonth = $monthStart?->modify('+1 month')->format('Y-m-d');
        $selectedIndustryModel = $selectedIndustry !== null && $selectedIndustry !== 'unassigned'
            ? Industry::query()->findOrFail($selectedIndustry)
            : null;

        $ownerScope = fn (Builder $query) => $query->when(
            ! auth()->user()->isSuperAdmin(),
            fn (Builder $query) => $query->where('owner_id', auth()->id()),
        );
        $applyMonthFilter = function (Builder $query) use (
            $isUnassignedFolder,
            $monthStart,
            $nextMonth,
        ): Builder {
            return $query
                ->when(
                    $isUnassignedFolder,
                    fn (Builder $query) => $query->whereNull('lead_month'),
                )
                ->when(
                    ! $isUnassignedFolder && $monthStart !== null && $nextMonth !== null,
                    fn (Builder $query) => $query
                        ->where('lead_month', '>=', $monthStart->format('Y-m-d'))
                        ->where('lead_month', '<', $nextMonth),
                );
        };

        $monthRows = $ownerScope(Lead::query())
            ->whereNotNull('lead_month')
            ->selectRaw('lead_month, COUNT(*) as lead_count')
            ->groupBy('lead_month')
            ->get();

        $monthFolders = $monthRows
            ->groupBy(fn (Lead $lead): string => Carbon::parse($lead->lead_month)->format('Y-m'))
            ->map(fn ($rows): int => (int) $rows->sum('lead_count'))
            ->sortKeysDesc()
            ->map(fn (int $count, string $month): array => [
                'month' => $month,
                'label' => Carbon::createFromFormat('!Y-m', $month)->format('F Y'),
                'count' => $count,
            ])
            ->values();

        $unassignedCount = $ownerScope(Lead::query())->whereNull('lead_month')->count();

        $industryFolders = collect();
        $unassignedIndustryCount = 0;
        $leads = null;

        if ($selectedMonth !== null) {
            $industryFolders = Industry::query()
                ->select(['id', 'name'])
                ->whereHas(
                    'leads',
                    fn (Builder $query) => $applyMonthFilter($ownerScope($query)),
                )
                ->withCount([
                    'leads' => fn (Builder $query) => $applyMonthFilter($ownerScope($query)),
                ])
                ->orderBy('name')
                ->get()
                ->map(fn (Industry $industry): array => [
                    'industry' => (string) $industry->id,
                    'label' => $industry->name,
                    'count' => (int) $industry->leads_count,
                ])
                ->values();

            $unassignedIndustryCount = $applyMonthFilter($ownerScope(Lead::query()))
                ->whereNull('industry_id')
                ->count();

            if ($selectedIndustry !== null) {
                $leads = $applyMonthFilter($ownerScope(Lead::query()))
                    ->with(['industry', 'owner'])
                    ->when(
                        $selectedIndustry === 'unassigned',
                        fn (Builder $query) => $query->whereNull('industry_id'),
                    )
                    ->when(
                        $selectedIndustry !== 'unassigned',
                        fn (Builder $query) => $query->where('industry_id', $selectedIndustry),
                    )
                    ->latest()
                    ->paginate(25)
                    ->withQueryString();
            }
        }

        return view('leads.index', [
            'leads' => $leads,
            'selectedMonth' => $selectedMonth,
            'selectedIndustry' => $selectedIndustry,
            'selectedIndustryLabel' => $selectedIndustry === 'unassigned'
                ? 'Unassigned industry'
                : $selectedIndustryModel?->name,
            'selectedMonthLabel' => $isUnassignedFolder
                ? 'No month assigned'
                : ($monthStart?->format('F Y')),
            'monthFolders' => $monthFolders,
            'unassignedCount' => $unassignedCount,
            'industryFolders' => $industryFolders,
            'unassignedIndustryCount' => $unassignedIndustryCount,
        ]);
    }

    public function show(Lead $lead): View
    {
        abort_unless(
            auth()->user()->isSuperAdmin() || (int) $lead->owner_id === (int) auth()->id(),
            404,
        );

        $lead->load(['industry', 'owner']);

        return view('leads.show', ['lead' => $lead]);
    }

    public function edit(Lead $lead): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('leads.edit', [
            'lead' => $lead->load(['industry', 'owner']),
            'industries' => Industry::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'lead_month' => ['nullable', 'date_format:Y-m'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'business_number' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'string', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'lead_type' => ['nullable', 'string', 'max:255'],
            'calling_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_start_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_due_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_date' => ['nullable', 'date_format:Y-m-d'],
            'meeting_start' => ['nullable', 'date_format:H:i'],
            'meeting_end' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string'],
        ]);

        $phoneNumber = trim((string) ($validated['phone_number'] ?? ''));
        $businessNumber = trim((string) ($validated['business_number'] ?? ''));
        $normalizedPhone = preg_replace('/\D+/', '', $phoneNumber) ?: null;
        $normalizedBusinessNumber = preg_replace('/\D+/', '', $businessNumber) ?: null;
        $numbers = array_values(array_filter([$normalizedPhone, $normalizedBusinessNumber]));

        if ($numbers !== [] && Lead::query()
            ->where('id', '<>', $lead->getKey())
            ->where(fn (Builder $query) => $query
                ->whereIn('phone_number_normalized', $numbers)
                ->orWhereIn('business_number_normalized', $numbers))
            ->exists()) {
            return back()
                ->withErrors(['phone_number' => 'One of these numbers is already assigned to another lead.'])
                ->withInput();
        }

        $validated['lead_month'] = filled($validated['lead_month'] ?? null)
            ? $validated['lead_month'].'-01'
            : null;
        $validated['business_name'] = (string) ($validated['business_name'] ?? '');
        $validated['phone_number'] = $phoneNumber !== '' ? $phoneNumber : null;
        $validated['phone_number_normalized'] = $normalizedPhone;
        $validated['business_number'] = $businessNumber !== '' ? $businessNumber : null;
        $validated['business_number_normalized'] = $normalizedBusinessNumber;

        $lead->update($validated);

        return redirect()->route('leads.show', $lead)
            ->with('success', 'Lead details updated.');
    }
}
