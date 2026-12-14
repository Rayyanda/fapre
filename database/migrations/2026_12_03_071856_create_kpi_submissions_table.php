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
        Schema::create('kpi_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kpi_assignment_id')->constrained('kpi_assignments')->cascadeOnDelete();
            $t->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $t->timestamp('submitted_at')->useCurrent();
            $t->timestamps();
            $t->unique(['kpi_assignment_id', 'file_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_submissions');
    }
};
