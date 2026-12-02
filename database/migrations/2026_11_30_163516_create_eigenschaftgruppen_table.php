<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eigenschaftgruppen', function (Blueprint $table) {
            $table->id();
            $table->string('bezeichnung', 30);
            $table->string('name', 30)->nullable();
            $table->boolean('pflicht')->default(false);
            $table->boolean('max1')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eigenschaftgruppen');
    }
};
