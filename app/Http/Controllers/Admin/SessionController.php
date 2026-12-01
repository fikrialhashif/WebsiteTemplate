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
        $sessions = DB::table('sessions')->where('user_id', $request->user()->id)->get()->map(function (object $session) use ($userAgent): object {
            $session->client = $userAgent->parse($session->user_agent);

            return $session;
        });

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'failedAttempts' => $request->user()->failed_login_attempts,
        ]);
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('status', __('Sesi lain dicabut.'));
    }
}
