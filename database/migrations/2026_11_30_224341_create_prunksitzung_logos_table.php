<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        // Eigene Tabelle, damit die Bilddaten nicht bei jeder Abfrage der Veranstaltungen mitgeladen werden.
        Schema::create('prunksitzung_logos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prunksitzung_id')->unique()->constrained('prunksitzungen')->cascadeOnDelete();
            $table->string('dateiname', 255);
            $table->string('mime', 30);
            $table->unsignedInteger('breite');
            $table->unsignedInteger('hoehe');
            $table->unsignedInteger('groesse');
            // Base64-kodiert, damit das Logo mit der Datenbank gesichert wird und beim Neu-Hochladen der App nicht verloren geht.
            $table->longText('daten');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prunksitzung_logos');
    }
};
