@props([
    'name' => 'files',
])

{{-- Pemilih banyak berkas: daftar dengan tombol silang untuk membatalkan, dan pratinjau isi (gambar, PDF, teks) sebelum diunggah. --}}
<div x-data="{
        items: [],
        preview: null,
        add(list) {
            for (const file of list) {
                if (this.items.some((i) => i.file.name === file.name && i.file.size === file.size && i.file.lastModified === file.lastModified)) continue;
                const kind = file.type.startsWith('image/') ? 'image' : file.type === 'application/pdf' ? 'pdf' : (file.type.startsWith('text/') || /\.(txt|csv|json|md|log|xml|sql)$/i.test(file.name)) ? 'text' : 'none';
                this.items.push({ file, kind, url: kind === 'image' || kind === 'pdf' ? URL.createObjectURL(file) : null });
            }
            this.sync();
        },
        remove(index) {
            const [item] = this.items.splice(index, 1);
            if (item.url) URL.revokeObjectURL(item.url);
            if (this.preview === item) this.preview = null;
            this.sync();
        },
        clear() {
            this.items.forEach((i) => i.url && URL.revokeObjectURL(i.url));
            this.items = [];
            this.preview = null;
            this.sync();
        },
        sync() {
            const transfer = new DataTransfer();
            this.items.forEach((i) => transfer.items.add(i.file));
            this.$refs.input.files = transfer.files;
        },
        async show(item) {
            this.preview = item;
            if (item.kind === 'text' && item.text === undefined) {
                item.text = (await item.file.slice(0, 20000).text()) + (item.file.size > 20000 ? '\n… (dipotong, hanya 20 KB pertama)' : '');
            }
        },
        size(bytes) {
            return bytes < 1048576 ? (bytes / 1024).toFixed(1) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB';
        },
    }"
    @keydown.escape.window="preview = null" {{ $attributes->class('space-y-3') }}>
    <div class="flex flex-wrap items-center gap-3">
        <label class="btn btn-outline cursor-pointer focus-within:ring-2 focus-within:ring-ring">
            <x-heroicon-o-arrow-up-tray class="size-4" />
            <span x-text="items.length ? 'Tambah berkas' : 'Pilih berkas'">Pilih berkas</span>
            <input type="file" name="{{ $name }}[]" multiple x-ref="input" class="sr-only"
                @change="add($event.target.files); sync()">
        </label>

        <button type="button" x-show="items.length" x-cloak @click="clear()" class="text-sm text-muted-foreground transition-colors hover:text-danger">
            Kosongkan semua
        </button>

        <p class="text-xs text-muted-foreground" x-show="! items.length">Anda dapat memilih beberapa berkas sekaligus (maksimal 20).</p>
    </div>

    <ul class="grid gap-2 sm:grid-cols-2" x-show="items.length" x-cloak>
        <template x-for="(item, index) in items" :key="item.file.name + item.file.size + item.file.lastModified">
            <li class="flex items-center gap-3 rounded-lg border border-border bg-surface p-2 pr-3">
                <button type="button" @click="show(item)" class="group flex min-w-0 flex-1 items-center gap-3 rounded-md text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :aria-label="'Pratinjau ' + item.file.name">
                    <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-md bg-muted text-muted-foreground">
                        <img x-show="item.kind === 'image'" :src="item.url" alt="" class="size-full object-cover">
                        <x-heroicon-o-document-text class="size-6" x-show="item.kind !== 'image'" />
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium group-hover:text-primary" x-text="item.file.name"></span>
                        <span class="block text-xs text-muted-foreground" x-text="size(item.file.size)"></span>
                    </span>
                </button>

                <button type="button" @click="remove(index)" :aria-label="'Batalkan ' + item.file.name"
                    class="grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-danger/10 hover:text-danger focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                    <x-heroicon-o-x-mark class="size-5" />
                </button>
            </li>
        </template>
    </ul>

    <div x-show="preview" x-cloak class="fixed inset-0 z-50 mt-0! grid place-items-center p-4" role="dialog" aria-modal="true" aria-label="Pratinjau berkas">
        <div class="absolute inset-0 bg-foreground/50" @click="preview = null" x-show="preview" x-transition.opacity.duration.150ms></div>

        <div class="relative flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-border bg-surface shadow-xl" x-show="preview"
            x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold" x-text="preview?.file.name"></p>
                    <p class="text-xs text-muted-foreground" x-text="preview ? size(preview.file.size) : ''"></p>
                </div>
                <button type="button" @click="preview = null" aria-label="Tutup pratinjau"
                    class="grid size-8 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground">
                    <x-heroicon-o-x-mark class="size-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-auto bg-muted/40 p-4">
                <template x-if="preview?.kind === 'image'"><img :src="preview.url" alt="Pratinjau" class="mx-auto max-h-[65vh] rounded-md object-contain"></template>
                <template x-if="preview?.kind === 'pdf'"><iframe :src="preview.url" title="Pratinjau PDF" class="h-[65vh] w-full rounded-md bg-surface"></iframe></template>
                <template x-if="preview?.kind === 'text'"><pre class="whitespace-pre-wrap break-words font-mono text-xs" x-text="preview.text ?? 'Memuat…'"></pre></template>
                <template x-if="preview?.kind === 'none'">
                    <p class="py-12 text-center text-sm text-muted-foreground">Pratinjau tidak tersedia untuk jenis berkas ini. Berkas tetap bisa diunggah.</p>
                </template>
            </div>
        </div>
    </div>
</div>
