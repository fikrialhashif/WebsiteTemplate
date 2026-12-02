<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_runs', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 30);
            $table->json('results');
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['environment', 'created_at']);
        });

        Schema::create('checklist_states', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 30);
            $table->string('key');
            $table->string('status', 20)->default('manual');
            $table->text('note')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['environment', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_states');
        Schema::dropIfExists('checklist_runs');
    }
};
