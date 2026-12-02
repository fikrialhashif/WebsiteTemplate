<x-layouts.guest title="Masuk">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Masuk</h1>
        <p class="mt-1 text-sm text-muted-foreground">Gunakan akun yang diberikan oleh admin.</p>

        @if (session('status'))
            <x-ui.alert variant="success" class="mt-4">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf

            <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autofocus
                autocomplete="username" placeholder="nama@contoh.com" />

            <x-ui.input name="password" type="password" label="Kata sandi" required
                autocomplete="current-password" placeholder="••••••••" />

            @if ($captchaEnabled)
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ route('login.captcha.image') }}" alt="Gambar captcha" width="180" height="60"
                            class="h-[60px] w-[180px] rounded-md border border-border bg-white" id="captcha-image">
                        <button type="button" class="text-sm text-primary hover:underline"
                            onclick="document.getElementById('captcha-image').src = '{{ route('login.captcha.image') }}?t=' + Date.now()">
                            Gambar baru
                        </button>
                    </div>

                    <x-ui.input name="captcha" label="Kode pada gambar" autocomplete="off" autocapitalize="characters"
                        maxlength="10" required placeholder="Ketik huruf dan angka di gambar" />
                </div>
            @endif

            <label class="flex items-center gap-2 text-sm text-muted-foreground">
                <input type="checkbox" name="remember" value="1"
                    class="size-4 rounded border-border text-primary focus:ring-ring">
                Ingat saya
            </label>

            <x-ui.button type="submit" class="w-full">Masuk</x-ui.button>
        </form>

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('password.request') }}" class="text-primary hover:underline">Lupa kata sandi?</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
