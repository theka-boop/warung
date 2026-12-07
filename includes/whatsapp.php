<?php

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

/**
 * Normalisasi nomor HP Indonesia ke format WhatsApp (62xxxxxxxxxx)
 */
function normalize_whatsapp_phone(string $phone): ?string
{
    $digits = preg_replace('/\D/', '', trim($phone));

    if ($digits === '') {
        return null;
    }

    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif (!str_starts_with($digits, '62')) {
        $digits = '62' . $digits;
    }

    if (preg_match('/^62[0-9]{9,12}$/', $digits)) {
        return $digits;
    }

    return null;
}

function whatsapp_chat_url(string $phone, string $message = ''): string
{
    $normalized = normalize_whatsapp_phone($phone);
    if ($normalized === null) {
        return '';
    }

    $url = 'https://wa.me/' . $normalized;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }

    return $url;
}

function validate_signup_phone(string $phone): array
{
    $trimmed = trim($phone);
    if ($trimmed === '') {
        return [
            'ok' => false,
            'message' => 'Nomor WhatsApp wajib diisi agar admin dapat menghubungi Anda.',
            'normalized' => null,
        ];
    }

    $normalized = normalize_whatsapp_phone($trimmed);
    if ($normalized === null) {
        return [
            'ok' => false,
            'message' => 'Format nomor tidak valid. Gunakan contoh: 081234567890.',
            'normalized' => null,
        ];
    }

    return ['ok' => true, 'message' => '', 'normalized' => $normalized];
}
