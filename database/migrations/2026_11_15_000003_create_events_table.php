<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->foreignId('applicant_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_name',150);
            $table->text('event_description');
            $table->date('event_date')->index();
            $table->string('event_location',180);
            $table->date('submission_date')->index();
            $table->string('stage',30)->default('proposal_review')->index();
            $table->unsignedSmallInteger('proposal_cycle')->default(1);
            $table->unsignedSmallInteger('lpj_cycle')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('events'); }
};
