<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Testi del portale modificati dal pannello (solo quelli diversi dal
     * predefinito) e righe vuote per le pagine "Il progetto" e "Privacy",
     * così si possono modificare anche prima della migrazione da WordPress.
     */
    public function up(): void
    {
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        foreach (['il-progetto' => 'Il progetto', 'privacy' => 'Privacy'] as $slug => $title) {
            if (! DB::table('portal_pages')->where('slug', $slug)->exists()) {
                DB::table('portal_pages')->insert(['slug' => $slug, 'title' => $title, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_settings');
    }
};
