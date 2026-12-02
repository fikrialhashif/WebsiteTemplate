<x-layouts.app title="Sesi aktif">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold">Sesi aktif</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sesi aktif: {{ $sessions->count() }} · Percobaan gagal: {{ $failedAttempts }}
                </p>
            </div>
            <form method="POST" action="{{ route('admin.sessions.destroy-others') }}">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="outline">Cabut sesi lain</x-ui.button>
            </form>
        </div>
        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr><th class="px-6 py-3">Pengguna</th><th class="px-6 py-3">Peramban / OS</th><th class="px-6 py-3">IP</th><th class="px-6 py-3">Aktivitas</th><th class="px-6 py-3">Gagal masuk</th></tr></thead>
                    <tbody>
                        @foreach ($sessions as $session)
                            <tr class="border-t border-border">
                                <td class="px-6 py-4">{{ $session->name }}<span class="block text-xs text-muted-foreground">{{ $session->email }}</span></td>
                                <td class="px-6 py-4">{{ $session->client['browser'] }} / {{ $session->client['os'] }}</td>
                                <td class="px-6 py-4">{{ $session->ip_address }}</td>
                                <td class="px-6 py-4">{{ date('Y-m-d H:i:s', $session->last_activity) }}</td>
                                <td class="px-6 py-4">{{ $session->failed_login_attempts }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
