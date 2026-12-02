<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::create('bestellpositionen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bestellung_id')->constrained('bestellungen')->cascadeOnDelete();
            // Name und Plätze werden festgehalten, auch wenn die Veranstaltung später gelöscht wird.
            $table->unsignedBigInteger('prunksitzung_id')->nullable()->index();
            $table->string('veranstaltung', 100);
            $table->unsignedInteger('anzahl');
            $table->text('plaetze');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bestellpositionen');
    }
};
