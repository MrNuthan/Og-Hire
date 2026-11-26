<?php

namespace App\Services;

class PhoneNormalizationService
{
    /**
     * Normalize phone numbers per OG Hire §6.4 policy.
     *
     * Bare local numbers without a '+' or '00' international prefix are NEVER
     * silently assumed to be '+91'; an explicit $countryCode must be provided
     * or MISSING_COUNTRY_CODE is returned.
     *
     * @return array{raw:?string, normalized:?string, has_missing_mobile:bool, error:?string}
     */
    public function normalize(?string $raw, ?string $countryCode = null): array
    {
        $trimmed = $raw !== null ? trim($raw) : '';
        if ($trimmed === '') {
            return [
                'raw' => null,
                'normalized' => null,
                'has_missing_mobile' => true,
                'error' => null,
            ];
        }

        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', $trimmed) ?? '';

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '+')) {
            if (!preg_match('/^\+[1-9]\d{6,14}$/', $cleaned)) {
                return [
                    'raw' => $trimmed,
                    'normalized' => null,
                    'has_missing_mobile' => false,
                    'error' => 'INVALID_PHONE_FORMAT',
                ];
            }

            return [
                'raw' => $trimmed,
                'normalized' => $cleaned,
                'has_missing_mobile' => false,
                'error' => null,
            ];
        }

        // Bare local number: never silently assume +91
        $ccDigits = preg_replace('/\D+/', '', (string) $countryCode) ?? '';
        if ($ccDigits === '') {
            return [
                'raw' => $trimmed,
                'normalized' => null,
                'has_missing_mobile' => false,
                'error' => 'MISSING_COUNTRY_CODE',
            ];
        }

        $localDigits = preg_replace('/\D+/', '', $cleaned) ?? '';
        $localDigits = ltrim($localDigits, '0');
        $e164 = '+' . $ccDigits . $localDigits;

        if (!preg_match('/^\+[1-9]\d{6,14}$/', $e164)) {
            return [
                'raw' => $trimmed,
                'normalized' => null,
                'has_missing_mobile' => false,
                'error' => 'INVALID_PHONE_FORMAT',
            ];
        }

        return [
            'raw' => $trimmed,
            'normalized' => $e164,
            'has_missing_mobile' => false,
            'error' => null,
        ];
    }
}
