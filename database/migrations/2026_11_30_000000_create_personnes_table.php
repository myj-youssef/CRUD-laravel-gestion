<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnes', function (Blueprint $table): void {
            $table->id();
            $table->string('cin', 20)->unique();
            $table->string('nom', 60);
            $table->string('prenom', 60);
            $table->string('email', 100)->unique();
            $table->string('telephone', 30);
            $table->date('date_naissance')->index();
            $table->decimal('moyenne_generale', 4, 2);
            $table->string('mention', 30)->index();
            $table->string('cv_path')->nullable();
            $table->timestamps();
            $table->index(['nom', 'prenom']);
        });

        Schema::create('pending_cv_deletions', function (Blueprint $table): void {
            $table->string('path')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_cv_deletions');
        Schema::dropIfExists('personnes');
    }
};
