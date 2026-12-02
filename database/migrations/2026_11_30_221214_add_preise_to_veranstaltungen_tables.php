<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::table('prunksitzungen', function (Blueprint $table) {
            // Feste Kategorien: normal, aktiv, frei
            $table->decimal('preis_normal', 8, 2)->default(0)->after('beginn');
            $table->decimal('preis_aktiv', 8, 2)->default(0)->after('preis_normal');
            $table->decimal('preis_frei', 8, 2)->default(0)->after('preis_aktiv');
        });

        Schema::table('bestellungen', function (Blueprint $table) {
            $table->decimal('summe', 10, 2)->default(0)->after('anzahl_tickets');
        });

        Schema::table('bestellpositionen', function (Blueprint $table) {
            $table->decimal('summe', 10, 2)->default(0)->after('anzahl');
            // JSON: Aufschlüsselung je Kategorie mit Anzahl, Einzelpreis und Summe zum Zeitpunkt des Kaufs
            $table->text('kategorien')->nullable()->after('plaetze');
        });

        // Fest definierte Kategorien: unbekannte oder leere Werte aus früheren Importen werden zu "normal".
        DB::connection('veranstaltungen')->table('sitzplaetze')
            ->where(fn ($q) => $q->whereNull('kategorie')->orWhereNotIn('kategorie', ['normal', 'aktiv', 'frei']))
            ->update(['kategorie' => 'normal']);
    }

    public function down(): void
    {
        Schema::table('bestellpositionen', function (Blueprint $table) {
            $table->dropColumn(['summe', 'kategorien']);
        });
        Schema::table('bestellungen', function (Blueprint $table) {
            $table->dropColumn('summe');
        });
        Schema::table('prunksitzungen', function (Blueprint $table) {
            $table->dropColumn(['preis_normal', 'preis_aktiv', 'preis_frei']);
        });
    }
};
