<?php

/**
 * Region lock: Kecamatan Cicalengka, Kabupaten Bandung
 * Koordinat pusat ± radius (km) untuk toleransi GPS
 */

const CICALENGKA_CENTER_LAT = -6.9886111;
const CICALENGKA_CENTER_LNG = 107.8413889;
const CICALENGKA_RADIUS_KM = 12.0;

function region_haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

function is_within_cicalengka(float $lat, float $lng): bool
{
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return false;
    }

    $distance = region_haversine_km(CICALENGKA_CENTER_LAT, CICALENGKA_CENTER_LNG, $lat, $lng);

    return $distance <= CICALENGKA_RADIUS_KM;
}

function region_lock_validate_signup_location(?string $latRaw, ?string $lngRaw, ?string $accuracyRaw = null): array
{
    if ($latRaw === null || $lngRaw === null || $latRaw === '' || $lngRaw === '') {
        return [
            'ok' => false,
            'message' => 'Lokasi GPS wajib diaktifkan. Pendaftaran hanya untuk area Cicalengka, Kabupaten Bandung.',
        ];
    }

    if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
        return [
            'ok' => false,
            'message' => 'Data lokasi tidak valid.',
        ];
    }

    $lat = (float) $latRaw;
    $lng = (float) $lngRaw;

    if ($accuracyRaw !== null && $accuracyRaw !== '' && is_numeric($accuracyRaw)) {
        $accuracyM = (float) $accuracyRaw;
        if ($accuracyM > 5000) {
            return [
                'ok' => false,
                'message' => 'Akurasi GPS terlalu rendah. Coba di luar ruangan atau aktifkan GPS perangkat.',
            ];
        }
    }

    if (!is_within_cicalengka($lat, $lng)) {
        return [
            'ok' => false,
            'message' => 'Anda berada di luar area layanan. Pendaftaran hanya untuk warga Cicalengka, Kabupaten Bandung.',
        ];
    }

    return ['ok' => true, 'message' => ''];
}
