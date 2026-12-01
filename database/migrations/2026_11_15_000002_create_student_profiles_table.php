<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('student_number',40)->nullable()->index();
            $table->string('gender',20)->nullable();
            $table->string('generation',10)->nullable();
            $table->string('study_program',40)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('phone',25)->nullable();
            $table->string('address',500)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('student_profiles'); }
};
