<?php

return [

    'disk' => 'local',

    'directory' => 'uploads',

    // Lokasi file hasil dekripsi sementara sebelum dikirim (dihapus setelah dikirim).
    'tmp_path' => storage_path('app/tmp'),

    // Batas ukuran unggahan lewat halaman Berkas (KB); PHP upload_max_filesize tetap berlaku.
    'max_kb' => 10240,

    'keys_path' => storage_path('app/keys/uploads'),

    'active_key_setting' => 'uploads.active_key_id',

    'chunk_size' => 1024 * 1024,

    'key_size' => 32,

    'nonce_prefix_size' => 8,

    'tag_length' => 16,

    'header_magic' => 'FENC',

    'version' => 1,

];
