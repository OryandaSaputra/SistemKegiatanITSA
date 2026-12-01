<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'status'], 'users_role_status_idx');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->index(['applicant_id', 'submission_date'], 'events_applicant_submission_idx');
            $table->index(['stage', 'event_date'], 'events_stage_date_idx');
            $table->index(['stage', 'submission_date'], 'events_stage_submission_idx');
        });

        Schema::table('event_approvals', function (Blueprint $table): void {
            $table->index(['reviewer_role', 'document_stage', 'decision', 'cycle', 'event_id'], 'approvals_reviewer_queue_idx');
        });

        Schema::table('admin_access_requests', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'admin_requests_status_created_idx');
            $table->index('created_at', 'admin_requests_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('admin_access_requests', function (Blueprint $table): void {
            $table->dropIndex('admin_requests_created_idx');
            $table->dropIndex('admin_requests_status_created_idx');
        });

        Schema::table('event_approvals', function (Blueprint $table): void {
            $table->dropIndex('approvals_reviewer_queue_idx');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex('events_applicant_submission_idx');
            $table->dropIndex('events_stage_date_idx');
            $table->dropIndex('events_stage_submission_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_status_idx');
        });
    }
};
