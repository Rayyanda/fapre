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
        Schema::create('files', function (Blueprint $t) {
           $t->id();
            $t->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('drive_file_id')->unique();
            $t->string('mime_type')->nullable();
            $t->unsignedBigInteger('size')->nullable();
            $t->string('web_view_link')->nullable();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
