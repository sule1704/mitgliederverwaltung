<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::create('bestellungen', function (Blueprint $table) {
            $table->id();
            // Benutzer liegen in der Hauptdatenbank, daher kein Fremdschlüssel.
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedInteger('anzahl_tickets');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bestellungen');
    }
};
