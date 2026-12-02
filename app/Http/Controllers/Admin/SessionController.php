<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\UserAgentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(Request $request, UserAgentService $userAgent): View
    {
        $sessions = DB::table('sessions')
            ->join('users', 'users.id', '=', 'sessions.user_id')
            ->select('sessions.*', 'users.name', 'users.email', 'users.failed_login_attempts')
            ->orderByDesc('sessions.last_activity')
            ->get()
            ->map(function (object $session) use ($userAgent): object {
                $session->client = $userAgent->parse($session->user_agent);

                return $session;
            });

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'failedAttempts' => $sessions->unique('user_id')->sum('failed_login_attempts'),
        ]);
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $request->user()->revokeOtherSessions($request->session()->getId());

        return back()->with('status', __('Sesi lain dicabut.'));
    }
}
