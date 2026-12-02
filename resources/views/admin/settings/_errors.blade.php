@if ($errors->any())
    <x-ui.alert variant="danger">
        <p>Periksa kembali nilai pengaturan:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif
