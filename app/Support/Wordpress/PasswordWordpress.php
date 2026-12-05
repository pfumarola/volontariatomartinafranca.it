<?php

namespace App\Support\Wordpress;

/**
 * Verifica delle password salvate da WordPress, senza dipendere da WordPress.
 *
 * - "$wp$2y$...": WordPress 6.8+, bcrypt sull'HMAC-SHA384 della password;
 * - "$P$..." / "$H$...": phpass portabile (MD5 iterato), WordPress fino alla 6.7;
 * - 32 caratteri esadecimali: MD5 semplice, account molto vecchi.
 */
class PasswordWordpress
{
    protected const ITOA64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    public static function verifica(string $password, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            return false;
        }

        if (str_starts_with($hash, '$wp$')) {
            $prehash = base64_encode(hash_hmac('sha384', $password, 'wp-sha384', true));

            return password_verify($prehash, substr($hash, 3));
        }

        if (str_starts_with($hash, '$P$') || str_starts_with($hash, '$H$')) {
            $calcolato = static::phpass($password, $hash);

            return $calcolato !== null && hash_equals($hash, $calcolato);
        }

        if (preg_match('/^[a-f0-9]{32}$/i', $hash)) {
            return hash_equals(strtolower($hash), md5($password));
        }

        return false;
    }

    /**
     * Riconosce un hash WordPress (per non confonderlo con uno di Laravel).
     */
    public static function riconosce(?string $hash): bool
    {
        return $hash !== null && (bool) preg_match('/^(\$wp\$|\$P\$|\$H\$)|^[a-f0-9]{32}$/i', $hash);
    }

    /**
     * crypt_private() di phpass, versione portabile.
     */
    protected static function phpass(string $password, string $impostazioni): ?string
    {
        $conteggioLog2 = strpos(static::ITOA64, $impostazioni[3] ?? '');

        if ($conteggioLog2 === false || $conteggioLog2 < 7 || $conteggioLog2 > 30) {
            return null;
        }

        $conteggio = 1 << $conteggioLog2;
        $sale = substr($impostazioni, 4, 8);

        if (strlen($sale) !== 8) {
            return null;
        }

        $hash = md5($sale.$password, true);

        do {
            $hash = md5($hash.$password, true);
        } while (--$conteggio);

        return substr($impostazioni, 0, 12).static::codifica64($hash, 16);
    }

    protected static function codifica64(string $input, int $conteggio): string
    {
        $output = '';
        $i = 0;

        do {
            $valore = ord($input[$i++]);
            $output .= static::ITOA64[$valore & 0x3F];

            if ($i < $conteggio) {
                $valore |= ord($input[$i]) << 8;
            }

            $output .= static::ITOA64[($valore >> 6) & 0x3F];

            if ($i++ >= $conteggio) {
                break;
            }

            if ($i < $conteggio) {
                $valore |= ord($input[$i]) << 16;
            }

            $output .= static::ITOA64[($valore >> 12) & 0x3F];

            if ($i++ >= $conteggio) {
                break;
            }

            $output .= static::ITOA64[($valore >> 18) & 0x3F];
        } while ($i < $conteggio);

        return $output;
    }
}
