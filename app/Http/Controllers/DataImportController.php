<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Industry;
use App\Services\DataCsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataImportController extends Controller
{
    private const PENDING_IMPORT_KEY = 'pending_data_import';

    public function sample(): StreamedResponse
    {
        $headers = [
            'Data Type', 'Calling Date', 'S.No', '(F1) Business Name', '(F2) Contact No',
            '(F3) Busniess No', '(F4) Contact Name', '(F5) Website Link', '(F6) Facebook Page',
            '(F7) Instagram ID', '(F8) Email ID', 'Data Status', 'Meeting (S) Date', 'Meeting (D) Date', 'Notes',
        ];

        return response()->streamDownload(function () use ($headers): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $headers);
            fputcsv($output, ['Industry name', '2026-11-28', '1', 'Example Business', '9876543210', '', 'Jane Doe', 'https://example.com', 'https://facebook.com/example', '@example', 'jane@example.com', 'New', '2026-12-01', '2026-12-05', 'Optional notes']);
            fclose($output);
        }, 'data-import-sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function index(): View
    {
        return view('data.import', [
            'importResult' => session('data_import_result'),
            'industries' => Industry::query()->orderBy('name')->get(['id', 'name']),
            'cities' => City::query()
                ->with('state.country')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function preview(Request $request, DataCsvImportService $importer): View|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:10240'],
            'industry_id' => ['required', 'integer', 'exists:industries,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
        ]);
        $dataMonth = now()->startOfMonth()->toDateString();
        $industry = Industry::query()->findOrFail($validated['industry_id']);
        $city = City::query()->with('state.country')->findOrFail($validated['city_id']);

        $file = $request->file('file');
        $realPath = $file->getRealPath();

        if (! is_string($realPath)) {
            return back()->withErrors(['file' => 'The uploaded CSV could not be read. Please try again.']);
        }

        $preview = $importer->preview($realPath, $dataMonth, $city, $industry);
        $token = (string) Str::uuid();
        $path = $file->storeAs('data-imports/pending', $token.'.csv', 'local');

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
            'data_month' => $dataMonth,
            'industry_id' => $industry->id,
            'city_id' => $city->id,
        ]);

        return view('data.import-preview', [
            'preview' => [
                ...$preview,
                'rows' => array_slice($preview['rows'], 0, 50),
            ],
            'token' => $token,
            'dataMonth' => now()->format('F Y'),
            'industryLabel' => $industry->name,
            'cityLabel' => "{$city->name}, {$city->state->name} ({$city->state->country->name})",
        ]);
    }

    public function confirm(Request $request, DataCsvImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);
        $pendingImport = $request->session()->get(self::PENDING_IMPORT_KEY);

        abort_unless(
            is_array($pendingImport)
                && isset($pendingImport['token'], $pendingImport['path'], $pendingImport['user_id'])
                && isset($pendingImport['data_month'], $pendingImport['industry_id'], $pendingImport['city_id'])
                && hash_equals($pendingImport['token'], $validated['token'])
                && $pendingImport['user_id'] === $request->user()->id,
            403,
        );

        $city = City::query()->find($pendingImport['city_id']);
        $industry = Industry::query()->find($pendingImport['industry_id']);
        if ($city === null || $industry === null) {
            $this->deletePendingFile($pendingImport['path']);
            $request->session()->forget(self::PENDING_IMPORT_KEY);

            return redirect()->route('data.imports.index')
                ->withErrors(['industry_id' => 'The selected industry or city is no longer available. Please upload the CSV again.']);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($pendingImport['path'])) {
            $request->session()->forget(self::PENDING_IMPORT_KEY);

            return redirect()->route('data.imports.index')
                ->withErrors(['file' => 'The preview file has expired. Please upload the CSV again.']);
        }

        $result = $importer->import(
            $disk->path($pendingImport['path']),
            $request->user(),
            $pendingImport['data_month'],
            $city,
            $industry,
        );
        $this->deletePendingFile($pendingImport['path']);
        $request->session()->forget(self::PENDING_IMPORT_KEY);

        return redirect()->route('data.imports.index')
            ->with('data_import_result', $result);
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
                && isset($pendingImport['data_month'])
                && hash_equals($pendingImport['token'], $validated['token'])
                && $pendingImport['user_id'] === $request->user()->id,
            403,
        );

        $this->deletePendingFile($pendingImport['path']);
        $request->session()->forget(self::PENDING_IMPORT_KEY);

        return redirect()->route('data.imports.index')
            ->with('success', 'Data import cancelled.');
    }

    private function deletePendingFile(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            throw new \RuntimeException('Unable to remove the temporary data CSV file.');
        }
    }
}
