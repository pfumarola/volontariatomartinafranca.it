<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campi SEO facoltativi per tutto ciò che ha un indirizzo pubblico:
     * mini siti (associazioni), articoli, pagine libere e pagine del portale.
     * Se restano vuoti il sito usa titolo, riassunto e immagine del contenuto.
     */
    protected array $tables = ['associations', 'posts', 'pages', 'portal_pages'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('seo_title')->nullable();
                $table->string('seo_description', 320)->nullable();
                $table->string('seo_keywords', 500)->nullable();
                $table->string('seo_image')->nullable();
                $table->boolean('noindex')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['seo_title', 'seo_description', 'seo_keywords', 'seo_image', 'noindex']);
            });
        }
    }
};
