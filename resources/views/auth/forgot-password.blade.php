<x-layouts.guest title="Lupa password">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Lupa password</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.
        </p>

        @if (session('status'))
            <x-ui.alert variant="success" class="mt-4">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <x-ui.input name="email" type="email" label="Email" :value="old('email')" required autofocus
                autocomplete="username" placeholder="nama@contoh.com" />

            <x-ui.button type="submit" class="w-full">Kirim tautan reset</x-ui.button>
        </form>

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" class="text-primary hover:underline">Kembali ke halaman masuk</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
