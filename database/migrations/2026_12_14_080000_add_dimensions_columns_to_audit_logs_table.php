<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::table('audit_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_logs', 'actor_id')) {
                $table->foreignId('actor_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('audit_logs', 'module')) {
                $table->string('module', 64)->nullable()->after('action')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'description')) {
                $table->text('description')->nullable()->after('auditable_id');
            }

            $table->index(['user_id', 'action', 'created_at'], 'audit_logs_user_action_created_idx');
            $table->index(['user_id', 'created_at'], 'audit_logs_user_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_user_action_created_idx');
            $table->dropIndex('audit_logs_user_created_idx');

            if (Schema::hasColumn('audit_logs', 'actor_id')) {
                $table->dropConstrainedForeignId('actor_id');
            }
            if (Schema::hasColumn('audit_logs', 'module')) {
                $table->dropIndex(['module']);
                $table->dropColumn('module');
            }
            if (Schema::hasColumn('audit_logs', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
