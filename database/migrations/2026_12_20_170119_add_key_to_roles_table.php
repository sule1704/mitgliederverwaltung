<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Systemrollen bekommen einen festen Schlüssel, an dem die Rechte hängen. Der Name ist damit frei änderbar.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('key', 32)->nullable()->unique()->after('id');
        });

        DB::table('roles')->where('name', 'Administrator')->update(['key' => 'administrator']);
        DB::table('roles')->where('name', 'Kassierer')->update(['key' => 'kassierer']);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('key');
        });
    }
};
