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
            $table->timestamp('storniert_am')->nullable()->after('summe');
            // Benutzer liegen in der Hauptdatenbank, daher kein Fremdschlüssel.
            $table->unsignedBigInteger('storniert_von_user_id')->nullable()->after('storniert_am');
        });
    }

    public function down(): void
    {
        Schema::table('bestellungen', function (Blueprint $table) {
            $table->dropColumn(['storniert_am', 'storniert_von_user_id']);
        });
    }
};
