<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('document_stage',20);
            $table->string('reviewer_role',20);
            $table->unsignedSmallInteger('cycle');
            $table->string('decision',20)->default('pending')->index();
            $table->text('comment')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id','document_stage','reviewer_role','cycle'],'event_approval_cycle_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('event_approvals'); }
};
