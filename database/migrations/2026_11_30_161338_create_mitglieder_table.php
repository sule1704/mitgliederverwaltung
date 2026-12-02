<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitglieder', function (Blueprint $table) {
            $table->id();
            $table->string('externe_mitgliedsnummer', 50)->nullable();
            $table->foreignId('adresstyp_id')->constrained('adresstypen')->restrictOnDelete();
            $table->char('personenart', 1)->default('n');
            $table->string('anrede', 40)->nullable();
            $table->string('titel', 40)->nullable();
            $table->string('name', 40);
            $table->string('vorname', 40)->nullable();
            $table->string('adressierungszusatz', 40)->nullable();
            $table->string('strasse', 40);
            $table->string('plz', 10);
            $table->string('ort', 40);
            $table->string('staat', 50)->nullable();
            $table->unsignedInteger('zahlungsweg')->nullable();
            $table->unsignedInteger('zahlungsrhythmus')->nullable();
            $table->unsignedInteger('zahlungstermin')->nullable();
            $table->date('mandat_datum')->nullable();
            $table->unsignedInteger('mandat_version')->nullable();
            $table->string('mandat_sequence', 4)->nullable();
            $table->string('mandat_id', 35)->nullable();
            $table->string('bic', 11)->nullable();
            $table->string('iban', 34)->nullable();
            $table->string('kontoinhaber', 70)->nullable();
            $table->char('ktoi_personenart', 1)->nullable();
            $table->string('ktoi_anrede', 40)->nullable();
            $table->string('ktoi_titel', 40)->nullable();
            $table->string('ktoi_name', 40)->nullable();
            $table->string('ktoi_vorname', 40)->nullable();
            $table->string('ktoi_strasse', 40)->nullable();
            $table->string('ktoi_adressierungszusatz', 40)->nullable();
            $table->string('ktoi_plz', 10)->nullable();
            $table->string('ktoi_ort', 40)->nullable();
            $table->string('ktoi_staat', 50)->nullable();
            $table->string('ktoi_email', 255)->nullable();
            $table->string('ktoi_geschlecht', 1)->nullable();
            $table->date('geburtsdatum')->nullable();
            $table->string('geschlecht', 1)->nullable();
            $table->string('telefon_privat', 20)->nullable();
            $table->string('telefon_dienstlich', 20)->nullable();
            $table->string('handy', 20)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('leitweg_id', 50)->nullable();
            $table->date('eintritt')->nullable();
            $table->foreignId('beitragsgruppe_id')->nullable()->constrained('beitragsgruppen')->restrictOnDelete();
            $table->decimal('individueller_beitrag', 10, 2)->nullable();
            $table->date('austritt')->nullable();
            $table->date('kuendigung')->nullable();
            $table->date('sterbetag')->nullable();
            $table->string('vermerk1', 2000)->nullable();
            $table->string('vermerk2', 2000)->nullable();
            $table->date('eingabedatum')->nullable();
            $table->date('letzte_aenderung')->nullable();
            $table->timestamps();

            $table->index(['name', 'vorname']);
            $table->index('austritt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitglieder');
    }
};
