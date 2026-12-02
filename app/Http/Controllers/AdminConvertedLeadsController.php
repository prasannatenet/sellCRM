<?php

namespace App\Http\Controllers;

use App\Models\Data;
use App\Models\EmployeeDataActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminConvertedLeadsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeAdmin($user);

        $leadTypes = collect(array_keys(Data::DATA_TYPE_COLORS))
            ->reject(fn (string $type): bool => in_array($type, ['No Leads', 'Unreliable Data'], true))
            ->values();
        $qualifiedTypes = $leadTypes
            ->filter(fn (string $type): bool => str_starts_with(mb_strtolower($type), 'qualified'))
            ->values();
        $validated = $request->validate([
            'lead_type' => ['nullable', 'string', Rule::in($leadTypes->all())],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $convertedQuery = Data::query()->whereIn('data_type', $leadTypes);
        $totalLeads = (clone $convertedQuery)->count();
        $totalConverted = (clone $convertedQuery)->whereIn('data_type', $qualifiedTypes)->count();
        $search = trim($validated['search'] ?? '');

        $leads = (clone $convertedQuery)
            ->when(filled($validated['lead_type'] ?? null), fn (Builder $query) => $query->where('data_type', $validated['lead_type']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query->where(function (Builder $query) use ($pattern): void {
                    $query
                        ->where('business_name', 'like', $pattern)
                        ->orWhere('contact_name', 'like', $pattern)
                        ->orWhere('phone_number', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhereHas('owner', fn (Builder $owner) => $owner->where('name', 'like', $pattern))
                        ->orWhereHas('industry', fn (Builder $industry) => $industry->where('name', 'like', $pattern));
                });
            })
            ->with(['owner:id,name', 'industry:id,name', 'city:id,name', 'callNotes.author:id,name'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'leadTypes' => $leadTypes,
            'totalLeads' => $totalLeads,
            'totalConverted' => $totalConverted,
            'filters' => [
                'lead_type' => $validated['lead_type'] ?? '',
                'search' => $search,
            ],
        ]);
    }

    public function update(Request $request, Data $data): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeAdmin($user);

        $validated = $request->validate([
            'data_type' => ['required', 'string', Rule::in(array_keys(Data::DATA_TYPE_COLORS))],
            'project_quotation' => ['nullable', 'string', 'max:5000'],
            'client_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $user, $validated): void {
            $typeChanged = $data->data_type !== $validated['data_type'];
            $data->update([
                'data_type' => $validated['data_type'],
                'project_quotation' => filled($validated['project_quotation'] ?? null) ? trim($validated['project_quotation']) : null,
                'client_amount' => $validated['client_amount'] ?? null,
            ]);

            if ($typeChanged) {
                EmployeeDataActivity::query()->create([
                    'user_id' => $user->id,
                    'data_id' => $data->id,
                    'event_type' => 'lead_type',
                    'data_type' => $data->data_type,
                    'occurred_at' => now(),
                ]);
            }

            if (filled($validated['note'] ?? null)) {
                $data->callNotes()->create(['user_id' => $user->id, 'note' => trim($validated['note'])]);
                EmployeeDataActivity::query()->create([
                    'user_id' => $user->id,
                    'data_id' => $data->id,
                    'event_type' => 'note',
                    'occurred_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Lead details updated.');
    }

    private function authorizeAdmin(?User $user): void
    {
        abort_unless($user instanceof User, 403);
        $designation = mb_strtolower((string) ($user->designationRecord?->name ?? $user->designation));
        abort_unless($user->isSuperAdmin()
            || in_array($user->role, ['admin', 'head'], true)
            || str_contains($designation, 'admin')
            || str_contains($designation, 'head'), 403);
    }
}
