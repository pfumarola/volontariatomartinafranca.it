<?php

namespace Tests\Unit;

use App\Support\Wordpress\PasswordWordpress;
use PHPUnit\Framework\TestCase;

class PasswordWordpressTest extends TestCase
{
    public function test_phpass_hashes_from_older_wordpress(): void
    {
        // Generati con passlib (implementazione indipendente di phpass).
        $this->assertTrue(PasswordWordpress::verifica('segreto-123', '$P$BabcdefghasI5XppCp8lRCKZrf1OWD.'));
        $this->assertTrue(PasswordWordpress::verifica('àèì password', '$P$6XyZ12345ikrJ1JSTgsRBiT2F3VJA9/'));
        $this->assertFalse(PasswordWordpress::verifica('segreto-124', '$P$BabcdefghasI5XppCp8lRCKZrf1OWD.'));
    }

    public function test_bcrypt_hashes_from_wordpress_6_8(): void
    {
        // Come wp_hash_password() dalla 6.8: "$wp" + bcrypt(base64(HMAC-SHA384)).
        $hash = '$wp'.password_hash(base64_encode(hash_hmac('sha384', 'segreto-123', 'wp-sha384', true)), PASSWORD_BCRYPT);

        $this->assertTrue(PasswordWordpress::verifica('segreto-123', $hash));
        $this->assertFalse(PasswordWordpress::verifica('segreto', $hash));
    }

    public function test_plain_md5_and_garbage(): void
    {
        $this->assertTrue(PasswordWordpress::verifica('abc', md5('abc')));
        $this->assertFalse(PasswordWordpress::verifica('abc', null));
        $this->assertFalse(PasswordWordpress::verifica('abc', '$2y$10$nonwordpress'));
    }
}
