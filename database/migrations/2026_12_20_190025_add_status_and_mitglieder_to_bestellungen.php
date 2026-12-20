<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::table('bestellungen', function (Blueprint $table) {
            $table->string('status', 16)->default('unbezahlt')->after('summe')->index();
        });

        Schema::create('bestellung_mitglieder', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bestellung_id')->constrained('bestellungen')->cascadeOnDelete();
            // Mitglieder liegen in der Hauptdatenbank, daher kein Fremdschlüssel.
            $table->unsignedBigInteger('mitglied_id')->index();
            $table->timestamps();

            $table->unique(['bestellung_id', 'mitglied_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bestellung_mitglieder');

        Schema::table('bestellungen', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
