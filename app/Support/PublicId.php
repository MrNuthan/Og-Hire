<?php

namespace App\Support;

final class PublicId
{
    private const ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

    /**
     * Generate a collision-resistant prefixed public identifier (e.g. CND_4k8m2p9xqa).
     */
    public static function generate(string $prefix, int $length = 10): string
    {
        $bytes = random_bytes($length);
        $chars = '';
        $max = strlen(self::ALPHABET);

        for ($i = 0; $i < $length; $i++) {
            $chars .= self::ALPHABET[ord($bytes[$i]) % $max];
        }

        return strtoupper($prefix) . '_' . $chars;
    }
}
