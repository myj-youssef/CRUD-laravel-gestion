<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personne_ai_reviews', function (Blueprint $table): void {
            $table->foreignId('personne_id')->primary()->constrained('personnes')->cascadeOnDelete();
            $table->timestamp('personne_updated_at')->nullable();
            $table->timestamp('reviewed_at')->index();
            $table->boolean('has_warnings');
            $table->json('warnings');
        });

        Schema::create('personne_birthday_emails', function (Blueprint $table): void {
            $table->foreignId('personne_id')->constrained('personnes')->cascadeOnDelete();
            $table->date('birthday_date');
            $table->timestamp('attempted_at');
            $table->timestamp('sent_at')->nullable();
            $table->unique(['personne_id', 'birthday_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personne_birthday_emails');
        Schema::dropIfExists('personne_ai_reviews');
    }
};
