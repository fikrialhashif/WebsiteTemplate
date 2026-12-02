<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Support\Label;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('kategori')->toString();
        $from = $this->date($request->string('dari')->toString());
        $until = $this->date($request->string('sampai')->toString());

        $activities = Activity::query()->with('causer')
            ->when($category !== '', fn ($query) => $query->where(function ($query) use ($category): void {
                // Kategori = bagian kode sebelum titik pertama (mis. "login" untuk login.success).
                $query->where('description', $category)->orWhere('description', 'like', addcslashes($category, '\\%_').'.%');
            }))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->startOfDay()))
            ->when($until, fn ($query) => $query->where('created_at', '<=', $until->endOfDay()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $categories = Activity::query()
            ->select(DB::raw("SUBSTRING_INDEX(description, '.', 1) as category"))
            ->distinct()->orderBy('category')->pluck('category')
            ->mapWithKeys(fn (string $code): array => [$code => Label::activityGroup($code)]);

        return view('admin.activity-log.index', [
            'activities' => $activities,
            'categories' => $categories,
            'filters' => ['kategori' => $category, 'dari' => $request->string('dari')->toString(), 'sampai' => $request->string('sampai')->toString()],
        ]);
    }

    private function date(string $value): ?Carbon
    {
        try {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? Carbon::parse($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
