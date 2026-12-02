<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eigenschaft_mitglied', function (Blueprint $table) {
            $table->foreignId('mitglied_id')->constrained('mitglieder')->cascadeOnDelete();
            $table->foreignId('eigenschaft_id')->constrained('eigenschaften')->cascadeOnDelete();
            $table->primary(['mitglied_id', 'eigenschaft_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eigenschaft_mitglied');
    }
};
