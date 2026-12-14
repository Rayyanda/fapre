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
        Schema::create('academic_calendar_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('category')->default('kegiatan'); // perkuliahan|ujian|libur|akreditasi|administrasi|kegiatan
            $t->date('start_date');
            $t->date('end_date')->nullable();
            $t->text('description')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->index(['academic_year_id', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_calendar_items');
    }
};
