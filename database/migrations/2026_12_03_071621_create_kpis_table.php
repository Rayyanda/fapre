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
        Schema::create('kpis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('calendar_item_id')->nullable()->constrained('academic_calendar_items')->nullOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('due_type')->default('date');   // date | semester
            $t->date('due_date')->nullable();
            $t->unsignedTinyInteger('min_files')->default(1);
            $t->string('drive_folder_id')->nullable();
            $t->string('status')->default('active');   // active | closed
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpis');
    }
};
