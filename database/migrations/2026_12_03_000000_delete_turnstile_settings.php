<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereIn('key', ['security.turnstile_site_key', 'security.turnstile_secret_key'])->delete();
    }

    public function down(): void
    {
        // Captcha kini lokal; kunci Turnstile lama tidak dipulihkan.
    }
};
