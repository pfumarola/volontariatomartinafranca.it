<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Redirect da un vecchio indirizzo WordPress al nuovo.
 */
class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status', 'source'];

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    /**
     * Forma canonica di un percorso: con la barra iniziale, senza quella
     * finale, decodificato (come lo passa Laravel).
     */
    public static function normalize(string $path): string
    {
        $path = rawurldecode((string) parse_url($path, PHP_URL_PATH));

        return '/'.trim($path, '/');
    }

    /**
     * Cerca il redirect per un percorso: prima esatto, poi senza il
     * suffisso delle miniature WordPress (-300x200), poi per prefisso.
     */
    public static function lookup(string $path): ?self
    {
        $path = static::normalize($path);

        if ($found = static::query()->where('from_path', $path)->first()) {
            return $found;
        }

        if (preg_match('/^(.+)-\d+x\d+(\.[A-Za-z0-9]+)$/', $path, $m)) {
            // Miniatura: si cerca l'originale (anche nella forma "-scaled" di WordPress 5.3+).
            $found = static::query()->whereIn('from_path', [$m[1].$m[2], $m[1].'-scaled'.$m[2]])->first();

            if ($found) {
                return $found;
            }
        }

        // Regole per prefisso ("/ser-avetrana/*"): vince la più lunga.
        return static::query()
            ->where('from_path', 'like', '%/*')
            ->get()
            ->filter(fn (self $rule): bool => str_starts_with($path.'/', substr($rule->from_path, 0, -1)))
            ->sortByDesc(fn (self $rule): int => strlen($rule->from_path))
            ->first();
    }
}
