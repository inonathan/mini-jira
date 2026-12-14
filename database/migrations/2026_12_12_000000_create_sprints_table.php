<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('goal', 300)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            // Planifié : les deux sont vides. Actif : started_at. Terminé : completed_at.
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'name']);
            $table->index(['project_id', 'starts_on']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('sprint_id')->nullable()->after('assignee_id')->constrained()->nullOnDelete();
            $table->index(['project_id', 'sprint_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sprint_id');
        });

        Schema::dropIfExists('sprints');
    }
};
