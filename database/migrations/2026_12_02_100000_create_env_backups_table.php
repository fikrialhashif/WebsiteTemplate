<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('env_backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('environment', 30);
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64);
            $table->string('key_id', 16);
            $table->string('reason', 30)->default('manual');
            $table->boolean('is_last_known_good')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['environment', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('env_backups');
    }
};
