<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('disk', 50)->default('backups');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('method', 20)->nullable();
            $table->string('checksum', 64)->nullable();
            $table->string('encryption', 20)->default('key-file');
            $table->string('key_id', 16)->nullable();
            $table->string('trigger_type', 20)->default('manual');
            $table->string('status', 20)->default('pending');
            $table->text('error')->nullable();
            $table->string('database_name')->nullable();
            $table->string('database_version', 100)->nullable();
            $table->string('migration_version')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
