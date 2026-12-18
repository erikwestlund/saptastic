<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->index(['user_id', 'id']);
            $table->string('title');
            $table->text('authors')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('doi')->nullable();
            $table->text('abstract')->nullable();
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('disk');
            $table->string('path');
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->string('extraction_status')->default('queued');
            $table->unsignedInteger('page_count')->nullable();
            $table->timestamps();
        });

        Schema::create('publication_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->longText('content');
            $table->boolean('ocr')->default(false);
            $table->timestamps();
            $table->unique(['publication_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_pages');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('publications');
    }
};
