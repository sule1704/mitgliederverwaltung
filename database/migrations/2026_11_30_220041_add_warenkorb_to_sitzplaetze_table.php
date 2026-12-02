<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::table('sitzplaetze', function (Blueprint $table) {
            // Plätze mit Status "verkauft" liegen im Warenkorb dieses Benutzers, bis der Checkout erfolgt.
            $table->unsignedBigInteger('warenkorb_user_id')->nullable()->index()->after('externe_id');
            // Status vor dem Einlegen in den Warenkorb (z. B. "aus" bei einem Zusatzplatz).
            $table->string('status_vor_warenkorb', 30)->nullable()->after('warenkorb_user_id');
            $table->unsignedBigInteger('bestellung_id')->nullable()->index()->after('status_vor_warenkorb');
        });
    }

    public function down(): void
    {
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->dropIndex(['warenkorb_user_id']);
            $table->dropIndex(['bestellung_id']);
        });
        Schema::table('sitzplaetze', function (Blueprint $table) {
            $table->dropColumn(['warenkorb_user_id', 'status_vor_warenkorb', 'bestellung_id']);
        });
    }
};
