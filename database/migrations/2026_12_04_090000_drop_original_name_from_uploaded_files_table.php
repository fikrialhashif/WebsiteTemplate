<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Isi berkas sudah terenkripsi dan nama tersimpannya acak, jadi nama asli tidak perlu disimpan.
    public function up(): void
    {
        Schema::table('uploaded_files', function (Blueprint $table) {
            $table->dropColumn('original_name');
        });
    }

    public function down(): void
    {
        Schema::table('uploaded_files', function (Blueprint $table) {
            $table->text('original_name')->nullable()->after('id');
        });
    }
};
