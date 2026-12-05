<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vecchi indirizzi del sito WordPress che non esistono più con lo
     * stesso percorso. Un percorso che finisce con "/*" vale per tutto
     * ciò che sta sotto.
     */
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 700)->unique();
            $table->string('to_path', 700);
            $table->unsignedSmallInteger('status')->default(301);
            $table->string('source')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
