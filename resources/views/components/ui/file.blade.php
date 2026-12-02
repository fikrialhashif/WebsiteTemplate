@props([
    'name',
    'accept' => null,
    'preview' => false,
    'current' => null,
])

{{-- Pemilih berkas berbahasa Indonesia: tombol, nama berkas, dan pratinjau gambar bila diminta. --}}
<div x-data="{ fileName: '', previewUrl: null }" class="flex items-center gap-4">
    @if ($preview)
        <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-border bg-muted">
            <img x-show="previewUrl" :src="previewUrl" alt="Pratinjau" class="size-full object-cover" x-cloak>
            @if ($current)
                <img x-show="! previewUrl" src="{{ $current }}" alt="Saat ini" class="size-full object-cover">
            @else
                <x-heroicon-o-photo x-show="! previewUrl" class="size-7 text-muted-foreground" />
            @endif
        </div>
    @endif

    <div class="min-w-0 flex-1">
        <label class="btn btn-outline btn-sm cursor-pointer focus-within:ring-2 focus-within:ring-ring">
            <x-heroicon-o-arrow-up-tray class="size-4" />
            <span x-text="fileName ? 'Ganti berkas' : 'Pilih berkas'">Pilih berkas</span>
            <input type="file" name="{{ $name }}" @if ($accept) accept="{{ $accept }}" @endif class="sr-only"
                {{ $attributes }}
                @change="const f = $event.target.files[0]; fileName = f ? f.name : ''; previewUrl = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null">
        </label>
        <p class="mt-2 truncate text-xs text-muted-foreground" x-text="fileName || 'Belum ada berkas dipilih'"></p>
    </div>
</div>
