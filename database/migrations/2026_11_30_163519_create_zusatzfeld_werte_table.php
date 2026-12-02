<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zusatzfeld_werte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitglied_id')->constrained('mitglieder')->cascadeOnDelete();
            $table->foreignId('zusatzfeld_id')->constrained('zusatzfelder')->cascadeOnDelete();
            $table->string('feld', 1000)->nullable();
            $table->date('felddatum')->nullable();
            $table->integer('feldganzzahl')->nullable();
            $table->decimal('feldwaehrung', 15, 2)->nullable();
            $table->boolean('feldjanein')->nullable();
            $table->timestamps();

            $table->unique(['mitglied_id', 'zusatzfeld_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zusatzfeld_werte');
    }
};
