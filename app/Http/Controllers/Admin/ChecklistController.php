<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ChecklistService;
use App\Services\HeartbeatService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ChecklistController extends Controller
{
    public function index(ChecklistService $checklists, HeartbeatService $heartbeat): View
    {
        $latest = $checklists->latest();
        $results = collect($latest?->results ?? [])->groupBy('group');

        return view('admin.checklist.index', [
            'latest' => $latest,
            'results' => $results,
            'counts' => $checklists->counts($latest?->results ?? []),
            'manualItems' => $checklists->manualItems(),
            'heartbeat' => $heartbeat->snapshot(),
            'environment' => app()->environment(),
        ]);
    }

    public function run(Request $request, ChecklistService $checklists): RedirectResponse
    {
        $run = $checklists->run($request->user());
        $counts = $checklists->counts($run->results);

        return redirect()
            ->route('admin.checklist.index')
            ->with('status', __('Daftar periksa dijalankan: :pass lulus, :warning peringatan, :fail gagal.', [
                'pass' => $counts['pass'],
                'warning' => $counts['warning'],
                'fail' => $counts['fail'],
            ]));
    }

    public function manual(Request $request, ChecklistService $checklists): RedirectResponse
    {
        $keys = array_column((array) config('checklist.manual_items', []), 'key');
        $validator = Validator::make($request->all(), [
            'key' => ['required', 'string', Rule::in($keys)],
            'status' => ['required', 'string', Rule::in(['pass', 'fail', 'not_applicable', 'manual'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.checklist.index')->withErrors($validator);
        }

        $validated = $validator->validated();

        try {
            $checklists->saveManual(
                (string) $validated['key'],
                (string) $validated['status'],
                $validated['note'] ?? null,
                $request->user(),
            );
        } catch (Throwable $exception) {
            return redirect()->route('admin.checklist.index')->withErrors(['checklist' => $exception->getMessage()]);
        }

        return redirect()->route('admin.checklist.index')->with('status', __('Item manual daftar periksa disimpan.'));
    }

    public function pdf(ChecklistService $checklists): Response
    {
        $latest = $checklists->latest();
        abort_if($latest === null, 404);

        $pdf = Pdf::loadView('admin.checklist.pdf', [
            'latest' => $latest,
            'results' => collect($latest->results)->groupBy('group'),
            'counts' => $checklists->counts($latest->results),
            'manualItems' => $checklists->manualItems(),
            'environment' => $latest->environment,
        ])->setPaper('a4');

        return $pdf->download('go-live-checklist-'.$latest->environment.'-'.$latest->created_at->format('Ymd-His').'.pdf');
    }
}
