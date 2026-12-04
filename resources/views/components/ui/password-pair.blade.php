@props([
    'label' => 'Kata sandi baru',
    'confirmLabel' => 'Konfirmasi kata sandi baru',
])

{{-- Kata sandi baru + konfirmasi: tombol tampil/sembunyi, indikator kekuatan dan petunjuk kecocokan. Server mewajibkan minimal 8 karakter, huruf besar dan kecil, serta angka. --}}
<div x-data="{
        value: '',
        confirm: '',
        show: false,
        get checks() {
            return [
                { text: 'Minimal 8 karakter', ok: this.value.length >= 8 },
                { text: 'Huruf besar dan kecil', ok: /[a-z]/.test(this.value) && /[A-Z]/.test(this.value) },
                { text: 'Angka', ok: /\d/.test(this.value) },
                { text: 'Simbol atau 12 karakter lebih', ok: /[^A-Za-z0-9]/.test(this.value) || this.value.length >= 12 },
            ];
        },
        get score() { return this.value ? this.checks.filter((c) => c.ok).length : 0 },
        get meterLabel() { return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][this.score] || '' },
    }" class="space-y-4">
    <div class="relative">
        <label for="password" class="label">{{ $label }}</label>
        <input id="password" name="password" required autocomplete="new-password" x-model="value"
            :type="show ? 'text' : 'password'" type="password" class="input pr-10">
        <button type="button" @click="show = ! show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            class="absolute right-2 top-[2.1rem] rounded p-1 text-muted-foreground transition-colors hover:text-foreground">
            <x-heroicon-o-eye class="size-5" x-show="! show" />
            <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak />
        </button>
        @error('password')
            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
        @enderror

        <div data-password-meter class="mt-3 space-y-2" x-show="value" x-cloak>
            <div class="flex gap-1" aria-hidden="true">
                <template x-for="n in 4" :key="n">
                    <span class="h-1.5 flex-1 rounded-full bg-border transition-colors duration-200"
                        :class="n <= score ? ['', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'][score] : ''"></span>
                </template>
            </div>
            <p class="text-xs text-muted-foreground" aria-live="polite">Kekuatan: <span class="font-medium text-foreground" x-text="meterLabel"></span></p>
        </div>

        <ul class="mt-2 grid gap-1 text-xs sm:grid-cols-2">
            <template x-for="check in checks" :key="check.text">
                <li class="flex items-center gap-1.5 transition-colors" :class="check.ok ? 'text-success' : 'text-muted-foreground'">
                    <x-heroicon-o-check-circle class="size-4 shrink-0" x-show="check.ok" />
                    <x-heroicon-o-minus-circle class="size-4 shrink-0" x-show="! check.ok" />
                    <span x-text="check.text"></span>
                </li>
            </template>
        </ul>
        <p class="mt-1 text-xs text-muted-foreground">Tiga syarat pertama wajib dipenuhi; syarat terakhir membuat kata sandi lebih kuat.</p>
    </div>

    <div>
        <label for="password_confirmation" class="label">{{ $confirmLabel }}</label>
        <input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" x-model="confirm"
            :type="show ? 'text' : 'password'" type="password" class="input">
        <p class="mt-1 text-xs" x-show="confirm" x-cloak aria-live="polite"
            :class="confirm === value ? 'text-success' : 'text-danger'"
            x-text="confirm === value ? 'Kata sandi cocok' : 'Kata sandi belum sama'"></p>
    </div>
</div>
