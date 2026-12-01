<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name',100);
            $table->string('email')->unique();
            $table->string('username',50)->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('role',20)->default('student')->index();
            $table->string('status',20)->default('active')->index();
            $table->string('google_id')->nullable()->unique();
            $table->string('avatar',500)->nullable();
            $table->string('class_name',40)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('users'); }
};
