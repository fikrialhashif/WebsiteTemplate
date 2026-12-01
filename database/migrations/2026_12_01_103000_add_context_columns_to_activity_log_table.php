<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->string('ip', 45)->nullable()->after('batch_uuid');
            $table->text('user_agent')->nullable()->after('ip');
            $table->text('url')->nullable()->after('user_agent');
            $table->string('method', 10)->nullable()->after('url');
            $table->string('route')->nullable()->after('method');
            $table->string('session_id')->nullable()->index()->after('route');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex(['session_id']);
            $table->dropColumn(['ip', 'user_agent', 'url', 'method', 'route', 'session_id']);
        });
    }
};
