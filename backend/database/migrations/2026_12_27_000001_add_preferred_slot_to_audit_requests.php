<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('database.leads_connection'))->table('audit_requests', function (Blueprint $table) {
            $table->date('preferred_date')->nullable()->after('notes');
            $table->string('preferred_time', 16)->nullable()->after('preferred_date');
            $table->index(['preferred_date', 'preferred_time']);
        });
    }

    public function down(): void
    {
        Schema::connection(config('database.leads_connection'))->table('audit_requests', function (Blueprint $table) {
            $table->dropIndex(['preferred_date', 'preferred_time']);
            $table->dropColumn(['preferred_date', 'preferred_time']);
        });
    }
};
