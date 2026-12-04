<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\NewDeviceLogin;
use App\Support\NotificationGate;
use Illuminate\Http\Request;

/**
 * Mengirim email peringatan saat akun masuk dari perangkat (user agent) yang belum pernah berhasil masuk.
 * Login pertama tidak memicu email karena belum ada pembanding. Panggil sebelum Audit::log('login.success').
 *
 * shortcut: perangkat dikenali dari string user agent persis di log aktivitas; ganti dengan cookie perangkat
 * bila pembaruan peramban yang sering mengubah user agent menimbulkan terlalu banyak email.
 */
class NewDeviceAlert
{
    public function __construct(private readonly UserAgentService $agents) {}

    public function check(Request $request, User $user): void
    {
        $userAgent = (string) $request->userAgent();

        $history = Activity::query()
            ->where('description', 'login.success')
            ->where('causer_type', $user->getMorphClass())
            ->where('causer_id', $user->getKey());

        if (! (clone $history)->exists() || (clone $history)->where('user_agent', $userAgent)->exists()) {
            return;
        }

        $device = $this->agents->parse($userAgent);

        try {
            NotificationGate::send($user, new NewDeviceLogin($device['browser'], $device['os'], $request->ip(), now()->format('d M Y H:i')), 'security');
        } catch (\Throwable $e) {
            // Gagal kirim email tidak boleh menggagalkan login.
            report($e);
        }
    }
}
