<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sent_logs', function (Blueprint $table): void {
            $table->string('agent_id')->nullable()->after('idempotency_key');
            $table->timestamp('scheduled_at')->nullable()->after('agent_id');
        });
    }

    public function down(): void
    {
        Schema::table('sent_logs', function (Blueprint $table): void {
            $table->dropColumn(['agent_id', 'scheduled_at']);
        });
    }
};
