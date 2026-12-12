<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['audit_requests', 'contact_submissions'] as $name) {
            Schema::connection(config('database.leads_connection', 'mysql'))->table($name, function (Blueprint $table) {
                $table->timestamp('read_at')->nullable()->after('status');
                $table->text('admin_note')->nullable()->after('read_at');
            });
        }
    }

    public function down(): void
    {
        foreach (['audit_requests', 'contact_submissions'] as $name) {
            Schema::connection(config('database.leads_connection', 'mysql'))->table($name, function (Blueprint $table) {
                $table->dropColumn(['read_at', 'admin_note']);
            });
        }
    }
};
