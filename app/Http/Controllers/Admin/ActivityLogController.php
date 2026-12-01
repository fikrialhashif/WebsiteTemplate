<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        return view('admin.activity-log.index', [
            'activities' => Activity::query()->with('causer')->latest()->paginate(20),
        ]);
    }
}
