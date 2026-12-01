<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->text('original_name');
            $table->text('stored_name');
            $table->string('key_id', 16);
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size');
            $table->string('content_hmac', 64);
            $table->unsignedInteger('chunk_count');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploaded_files');
    }
};
