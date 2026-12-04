<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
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
            // Hanya sesi yang masih berlaku; sesi lewat masa berlaku adalah riwayat.
            ->where('sessions.last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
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

    /**
     * Riwayat sesi: catatan masuk dan keluar dari log aktivitas (sesi aktif sendiri dihapus saat kedaluwarsa).
     */
    public function history(UserAgentService $userAgent): View
    {
        $events = Activity::query()->with('causer')
            ->whereIn('description', ['login.success', 'logout'])
            ->latest()
            ->paginate(20)
            ->through(function (Activity $activity) use ($userAgent): Activity {
                $activity->setAttribute('client', $userAgent->parse($activity->user_agent));

                return $activity;
            });

        return view('admin.sessions.history', ['events' => $events]);
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $request->user()->revokeOtherSessions($request->session()->getId());

        return back()->with('status', __('Sesi lain dicabut.'));
    }
}
