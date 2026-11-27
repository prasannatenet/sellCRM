<?php

namespace App\Http\Controllers;

use App\Services\LeadCsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LeadImportController extends Controller
{
    private const PENDING_IMPORT_KEY = 'pending_lead_import';

    public function index(): View
    {
        return view('leads.import', [
            'importResult' => session('lead_import_result'),
        ]);
    }

    public function preview(Request $request, LeadCsvImportService $importer): View|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:10240'],
            'lead_month' => ['required', 'date_format:Y-m'],
        ]);
        $leadMonth = $validated['lead_month'].'-01';

        $file = $request->file('file');
        $realPath = $file->getRealPath();

        if (! is_string($realPath)) {
            return back()->withErrors(['file' => 'The uploaded CSV could not be read. Please try again.']);
        }

        $preview = $importer->preview($realPath, $leadMonth);
        $token = (string) Str::uuid();
        $path = $file->storeAs('lead-imports/pending', $token.'.csv', 'local');

        if (! is_string($path)) {
            return back()->withErrors(['file' => 'The uploaded CSV could not be staged. Please try again.']);
        }

        $previousImport = $request->session()->get(self::PENDING_IMPORT_KEY);
        if (is_array($previousImport) && isset($previousImport['path'])) {
            Storage::disk('local')->delete($previousImport['path']);
        }

        $request->session()->put(self::PENDING_IMPORT_KEY, [
            'token' => $token,
            'path' => $path,
            'user_id' => $request->user()->id,
            'lead_month' => $leadMonth,
        ]);

        return view('leads.import-preview', [
            'preview' => [
                ...$preview,
                'rows' => array_slice($preview['rows'], 0, 50),
            ],
            'token' => $token,
            'leadMonth' => $validated['lead_month'],
        ]);
    }

    public function confirm(Request $request, LeadCsvImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);
        $pendingImport = $request->session()->get(self::PENDING_IMPORT_KEY);

        abort_unless(
            is_array($pendingImport)
                && isset($pendingImport['token'], $pendingImport['path'], $pendingImport['user_id'])
                && isset($pendingImport['lead_month'])
                && hash_equals($pendingImport['token'], $validated['token'])
                && $pendingImport['user_id'] === $request->user()->id,
            403,
        );

        $disk = Storage::disk('local');
        if (! $disk->exists($pendingImport['path'])) {
            $request->session()->forget(self::PENDING_IMPORT_KEY);

            return redirect()->route('leads.imports.index')
                ->withErrors(['file' => 'The preview file has expired. Please upload the CSV again.']);
        }

        $result = $importer->import(
            $disk->path($pendingImport['path']),
            $request->user(),
            $pendingImport['lead_month'],
        );
        $this->deletePendingFile($pendingImport['path']);
        $request->session()->forget(self::PENDING_IMPORT_KEY);

        return redirect()->route('leads.imports.index')
            ->with('lead_import_result', $result);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);
        $pendingImport = $request->session()->get(self::PENDING_IMPORT_KEY);

        abort_unless(
            is_array($pendingImport)
                && isset($pendingImport['token'], $pendingImport['path'], $pendingImport['user_id'])
                && isset($pendingImport['lead_month'])
                && hash_equals($pendingImport['token'], $validated['token'])
                && $pendingImport['user_id'] === $request->user()->id,
            403,
        );

        $this->deletePendingFile($pendingImport['path']);
        $request->session()->forget(self::PENDING_IMPORT_KEY);

        return redirect()->route('leads.imports.index')
            ->with('success', 'Lead import cancelled.');
    }

    private function deletePendingFile(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            throw new \RuntimeException('Unable to remove the temporary lead CSV file.');
        }
    }
}
