<x-layouts.app title="Sesi aktif">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold">Sesi aktif</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sesi aktif: {{ $sessions->count() }} · Percobaan gagal: {{ $failedAttempts }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
            <x-ui.button variant="secondary" :href="route('admin.sessions.history')"><x-heroicon-o-clock class="size-4" />Riwayat sesi</x-ui.button>
            <form method="POST" action="{{ route('admin.sessions.destroy-others') }}"
                data-confirm="Cabut semua sesi lain milik akun Anda? Perangkat lain akan keluar dan harus masuk lagi.">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="outline">Cabut sesi lain</x-ui.button>
            </form>
            </div>
        </div>
        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Pengguna</th>
                            <th class="px-6 py-3 font-medium">Peramban / OS</th>
                            <th class="px-6 py-3 font-medium">IP</th>
                            <th class="px-6 py-3 font-medium">Aktivitas terakhir</th>
                            <th class="px-6 py-3 font-medium">Gagal masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($sessions as $session)
                            @php
                                $lastSeen = \Illuminate\Support\Carbon::createFromTimestamp($session->last_activity, config('app.timezone'));
                                $isCurrent = $session->id === session()->getId();
                                $isActive = $lastSeen->gt(now()->subMinutes(5));
                            @endphp
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-medium">{{ $session->name }}</p>
                                        @if ($isCurrent)
                                            <x-ui.badge variant="primary">Sesi ini</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-muted-foreground">{{ $session->email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-computer-desktop class="size-4 shrink-0 text-muted-foreground" />
                                        {{ $session->client['browser'] }} / {{ $session->client['os'] }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-muted-foreground">{{ $session->ip_address }}</td>
                                <td class="px-6 py-4">
                                    @if ($isActive)
                                        <span class="inline-flex items-center gap-2 text-success">
                                            <span class="size-2 rounded-full bg-success"></span>Aktif sekarang
                                        </span>
                                    @else
                                        <span class="text-muted-foreground">{{ $lastSeen->diffForHumans() }}</span>
                                    @endif
                                    <span class="block text-xs text-muted-foreground">{{ $lastSeen->translatedFormat('d M Y H:i') }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($session->failed_login_attempts > 0)
                                        <x-ui.badge variant="warning">{{ $session->failed_login_attempts }}</x-ui.badge>
                                    @else
                                        <span class="text-muted-foreground">0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-muted-foreground">Tidak ada sesi aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
