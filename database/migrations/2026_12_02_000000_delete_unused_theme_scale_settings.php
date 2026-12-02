<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereIn('key', ['theme.primary_scale', 'theme.secondary_scale'])->delete();
    }

    public function down(): void
    {
        // Skala dihitung ulang dari warna dasar saat render; tidak ada yang perlu dipulihkan.
    }
};
