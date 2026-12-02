<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::create('sitzplaetze', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prunksitzung_id')->constrained('prunksitzungen')->cascadeOnDelete();
            $table->unsignedInteger('tisch');
            $table->unsignedInteger('platz');
            $table->string('status', 30)->default('frei');
            $table->string('kategorie', 50)->nullable();
            $table->string('externe_id', 50)->nullable();
            $table->timestamps();

            $table->unique(['prunksitzung_id', 'tisch', 'platz']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitzplaetze');
    }
};
