<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('association_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('news');
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('featured_image')->nullable();
            $table->json('gallery')->nullable();
            $table->string('status')->default('bozza');
            $table->timestamp('published_at')->nullable();
            // Dati dell'evento, distinti dalla data di pubblicazione.
            $table->dateTime('event_starts_at')->nullable();
            $table->dateTime('event_ends_at')->nullable();
            $table->string('event_location')->nullable();
            $table->string('event_address')->nullable();
            $table->timestamps();

            $table->unique(['association_id', 'slug']);
            $table->index(['status', 'published_at']);
            $table->index(['type', 'event_starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
