<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'veranstaltungen';

    public function up(): void
    {
        Schema::create('prunksitzungen', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->date('datum');
            $table->time('einlass');
            $table->time('beginn');
            $table->string('saalaufteilung', 100)->nullable();
            $table->timestamps();

            $table->index('datum');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prunksitzungen');
    }
};
