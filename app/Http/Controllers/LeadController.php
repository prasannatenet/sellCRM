<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(): View
    {
        $leads = Lead::query()
            ->with(['industry', 'owner'])
            ->when(
                ! auth()->user()->isSuperAdmin(),
                fn ($query) => $query->where('owner_id', auth()->id()),
            )
            ->latest()
            ->paginate(25);

        return view('leads.index', ['leads' => $leads]);
    }
}
