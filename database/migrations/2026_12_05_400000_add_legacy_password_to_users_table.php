<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hash della password del vecchio WordPress (phpass "$P$" o bcrypt "$wp$").
     * Al primo accesso riuscito viene sostituito da un hash di Laravel e svuotato.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('legacy_password')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('legacy_password');
        });
    }
};
