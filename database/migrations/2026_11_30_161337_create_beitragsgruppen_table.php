<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beitragsgruppen', function (Blueprint $table) {
            $table->id();
            $table->string('bezeichnung', 30);
            $table->decimal('betrag', 10, 2)->nullable();
            $table->unsignedInteger('beitragsart')->default(0);
            $table->string('notiz', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beitragsgruppen');
    }
};
