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
        Schema::create('event_requirement_files', function (Blueprint $t) {
           $t->id();
            $t->foreignId('event_requirement_id')->constrained()->cascadeOnDelete();
            $t->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $t->foreignId('attached_by')->constrained('users');
            $t->timestamps();
            $t->unique(['event_requirement_id', 'file_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_requirement_files');
    }
};
