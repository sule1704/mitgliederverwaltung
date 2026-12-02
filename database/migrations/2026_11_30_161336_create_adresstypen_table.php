<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adresstypen', function (Blueprint $table) {
            $table->id();
            $table->string('bezeichnung', 30);
            $table->string('bezeichnung_plural', 30)->nullable();
            $table->unsignedInteger('jverein_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adresstypen');
    }
};
