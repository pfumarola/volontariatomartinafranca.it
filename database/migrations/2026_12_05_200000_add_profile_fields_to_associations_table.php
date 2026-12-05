<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('associations', function (Blueprint $table) {
            $table->string('activity_area')->nullable()->after('slug');
            $table->string('logo')->nullable()->after('about');
            $table->string('cover_image')->nullable()->after('logo');
            $table->string('instagram_url')->nullable()->after('facebook_url');
            $table->decimal('latitude', 10, 7)->nullable()->after('map_embed');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->boolean('accepts_volunteers')->default(true)->after('is_published');
            $table->boolean('always_visible')->default(false)->after('accepts_volunteers');
        });
    }

    public function down(): void
    {
        Schema::table('associations', function (Blueprint $table) {
            $table->dropColumn([
                'activity_area', 'logo', 'cover_image', 'instagram_url',
                'latitude', 'longitude', 'accepts_volunteers', 'always_visible',
            ]);
        });
    }
};
