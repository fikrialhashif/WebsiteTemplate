<x-layouts.guest title="Masuk">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Masuk</h1>
        <p class="mt-1 text-sm text-muted-foreground">Gunakan akun yang diberikan oleh admin.</p>

        @if (session('status'))
            <x-ui.alert variant="success" class="mt-4">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4"
            x-data="{ caps: false, submitting: false, captchaBusy: false,
                refreshCaptcha() {
                    const image = this.$refs.captcha;
                    this.captchaBusy = true;
                    image.onload = image.onerror = () => { this.captchaBusy = false };
                    image.src = '{{ route('login.captcha.image') }}?t=' + Date.now();
                    this.$refs.code.value = '';
                    this.$refs.code.focus();
                } }"
            @submit="submitting = $el.checkValidity()" @pageshow.window="submitting = false">
            @csrf

            <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autofocus
                autocomplete="username" placeholder="nama@contoh.com" />

            <div x-data="{ show: false }" class="relative">
                <x-ui.input name="password" ::type="show ? 'text' : 'password'" type="password" label="Kata sandi" required
                    autocomplete="current-password" placeholder="••••••••" class="pr-10"
                    @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                    @keydown="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                    @blur="caps = false" />
                <button type="button" @click="show = ! show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="absolute right-2 top-[2.1rem] rounded p-1 text-muted-foreground transition-colors hover:text-foreground">
                    <x-heroicon-o-eye class="size-5" x-show="! show" />
                    <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak />
                </button>
                <p data-capslock-warning x-show="caps" x-cloak x-transition.opacity class="mt-1 flex items-center gap-1.5 text-xs text-warning" role="status">
                    <x-heroicon-o-exclamation-triangle class="size-4 shrink-0" />Caps Lock aktif
                </p>
            </div>

            @if ($captchaEnabled)
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <button type="button" data-captcha-image @click="refreshCaptcha()" title="Klik untuk gambar baru"
                            class="relative overflow-hidden rounded-md border border-border bg-white transition-shadow hover:shadow-md focus-visible:outline-2 focus-visible:outline-ring">
                            <img src="{{ route('login.captcha.image') }}" alt="Gambar captcha" width="180" height="60"
                                class="h-[60px] w-[180px] transition-opacity" :class="captchaBusy ? 'opacity-40' : ''" x-ref="captcha">
                        </button>
                        <button type="button" data-captcha-refresh @click="refreshCaptcha()" aria-label="Muat gambar baru"
                            class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-sm text-primary transition-colors hover:bg-primary/10">
                            <x-heroicon-o-arrow-path class="size-4" ::class="captchaBusy ? 'animate-spin' : ''" />
                            Gambar baru
                        </button>
                    </div>

                    <x-ui.input name="captcha" label="Kode pada gambar" autocomplete="off" autocapitalize="characters"
                        class="uppercase tracking-widest placeholder:normal-case placeholder:tracking-normal" oninput="this.value = this.value.toUpperCase()" x-ref="code"
                        maxlength="10" required placeholder="Ketik huruf dan angka di gambar" />
                </div>
            @endif

            <label class="flex w-fit cursor-pointer items-center gap-2 text-sm text-muted-foreground">
                <input type="checkbox" name="remember" value="1"
                    class="size-4 rounded border-border text-primary focus:ring-ring">
                Ingat saya
            </label>

            <x-ui.button type="submit" class="w-full" data-login-submit x-bind:class="submitting ? 'pointer-events-none' : ''">
                <x-heroicon-o-arrow-path class="size-4 animate-spin" x-show="submitting" x-cloak />
                <span x-text="submitting ? 'Memproses…' : 'Masuk'">Masuk</span>
            </x-ui.button>
        </form>

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('password.request') }}" class="text-primary hover:underline">Lupa kata sandi?</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
