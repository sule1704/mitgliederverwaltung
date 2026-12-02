<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eigenschaften', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eigenschaftgruppe_id')->constrained('eigenschaftgruppen')->restrictOnDelete();
            $table->string('bezeichnung', 30);
            $table->string('name', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eigenschaften');
    }
};
