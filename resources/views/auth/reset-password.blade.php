<x-layouts.guest title="Atur ulang kata sandi">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Atur ulang kata sandi</h1>
        <p class="mt-1 text-sm text-muted-foreground">Buat kata sandi baru untuk akun Anda.</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <x-ui.input name="email" type="email" label="Email" :value="old('email', $email)" required
                autocomplete="username" />

            <x-ui.input name="password" type="password" label="Kata sandi baru" required
                autocomplete="new-password" />

            <x-ui.input name="password_confirmation" type="password" label="Konfirmasi kata sandi baru" required
                autocomplete="new-password" />

            <x-ui.button type="submit" class="w-full">Simpan kata sandi baru</x-ui.button>
        </form>

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" class="text-primary hover:underline">Kembali ke halaman masuk</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
