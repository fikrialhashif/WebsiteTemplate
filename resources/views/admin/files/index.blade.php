<x-layouts.app title="Berkas">
    @php
        $user = auth()->user();
        $canUpload = $user->can(\App\Enums\Permission::FilesUpload->value);
        $canDownload = $user->can(\App\Enums\Permission::FilesDownload->value);
        $canDelete = $user->can(\App\Enums\Permission::FilesDelete->value);
    @endphp

    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Berkas</h2>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                Setiap berkas dienkripsi sebelum disimpan; nama aslinya juga terenkripsi di basis data. Halaman ini adalah contoh pemakaian <code>UploadService</code>.
            </p>
        </div>

        @if ($canUpload)
            <x-ui.card title="Unggah berkas" description="Maksimal {{ number_format(config('uploads.max_kb') / 1024, 0) }} MB per berkas, hingga 20 berkas sekali unggah.">
                <form method="POST" action="{{ route('admin.files.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-ui.file-list />
                    @error('files')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                    @foreach ($errors->get('files.*') as $messages)
                        <p class="text-sm text-danger">{{ $messages[0] }}</p>
                    @endforeach
                    <x-ui.button type="submit">Unggah</x-ui.button>
                </form>
            </x-ui.card>
        @elseif ($errors->has('files'))
            <x-ui.alert variant="danger">{{ $errors->first('files') }}</x-ui.alert>
        @endif

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Nama</th>
                            <th class="px-6 py-3 font-medium">Ukuran</th>
                            <th class="px-6 py-3 font-medium">Diunggah</th>
                            <th class="px-6 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($files as $file)
                            <tr>
                                <td class="px-6 py-4">
                                    <p class="font-medium break-all">{{ $file->original_name }}</p>
                                    <p class="mt-1 text-xs text-muted-foreground">{{ $file->mime }}</p>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">{{ \App\Support\Format::bytes($file->size) }}</td>
                                <td class="px-6 py-4 text-muted-foreground">{{ $file->created_at?->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        @if ($canDownload)
                                            <x-ui.button variant="outline" size="sm" :href="route('admin.files.download', $file)">Unduh</x-ui.button>
                                        @endif
                                        @if ($canDelete)
                                            <form method="POST" action="{{ route('admin.files.destroy', $file) }}" data-confirm="Hapus berkas ini? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="outline" size="sm">Hapus</x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <p class="text-sm font-medium">Belum ada berkas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $files->links() }}
    </div>
</x-layouts.app>
