<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type',30)->index();
            $table->string('disk',30)->default('local');
            $table->string('path',500);
            $table->string('original_name',255);
            $table->string('mime_type',120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedSmallInteger('cycle')->default(1);
            $table->timestamps();
            $table->index(['event_id','document_type','cycle']);
        });
    }
    public function down(): void { Schema::dropIfExists('event_documents'); }
};
