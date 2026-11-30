<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalIntegrationService
{
    /**
     * Ambil konteks cuaca terkini untuk koordinat hub menggunakan Open-Meteo.
     * Menangani timeout, error HTTP, dan respons kosong secara aman.
     *
     * @return array<string, mixed>
     */
    public function fetchWeather(float $latitude, float $longitude, string $label = 'Lokasi'): array
    {
        $cacheKey = sprintf('weather_id_%.3f_%.3f', $latitude, $longitude);

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($latitude, $longitude, $label): array {
            $timeout = (int) config('cargotrace.external.http_timeout', 6);
            $url = (string) config('cargotrace.external.weather_url', 'https://api.open-meteo.com/v1/forecast');

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'User-Agent' => (string) config('cargotrace.external.user_agent', 'CargoTrace/1.0'),
                        'Accept' => 'application/json',
                    ])
                    ->get($url, [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
                        'timezone' => 'UTC',
                    ]);

                if ($response->failed()) {
                    Log::warning('External weather API returned non-2xx response.', [
                        'status' => $response->status(),
                        'lat' => $latitude,
                        'lon' => $longitude,
                    ]);

                    return $this->weatherUnavailable($label, "Layanan cuaca merespons HTTP {$response->status()}.");
                }

                $current = $response->json('current');
                if (! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                    return $this->weatherUnavailable($label, 'Penyedia cuaca mengembalikan data kosong atau tidak sesuai.');
                }

                $code = (int) ($current['weather_code'] ?? 0);

                return [
                    'available' => true,
                    'provider' => 'Open-Meteo Global Forecast API',
                    'location' => $label,
                    'temperature_c' => $current['temperature_2m'],
                    'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                    'precipitation_mm' => $current['precipitation'] ?? 0,
                    'weather_code' => $code,
                    'condition' => $this->describeWmoCode($code),
                    'advisory_note' => 'Data cuaca bersifat konteks situasi pelabuhan/bandara saja (bukan bukti prediksi keterlambatan).',
                    'fetched_at' => now()->toIso8601String(),
                ];
            } catch (Throwable $e) {
                Log::warning('External weather API failed.', [
                    'error' => $e->getMessage(),
                    'lat' => $latitude,
                    'lon' => $longitude,
                ]);

                return $this->weatherUnavailable($label, 'Layanan cuaca sedang tidak dapat dijangkau atau timeout.');
            }
        });
    }

    /**
     * Pencarian koordinat kota/pelabuhan global via OpenStreetMap Nominatim.
     *
     * @return array<string, mixed>
     */
    public function geocode(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return [
                'available' => false,
                'results' => [],
                'message' => 'Kata kunci lokasi tidak boleh kosong.',
            ];
        }

        $timeout = (int) config('cargotrace.external.http_timeout', 6);
        $url = (string) config('cargotrace.external.geocode_url', 'https://nominatim.openstreetmap.org/search');

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => (string) config('cargotrace.external.user_agent', 'CargoTrace/1.0'),
                    'Accept' => 'application/json',
                ])
                ->get($url, [
                    'q' => $trimmed,
                    'format' => 'json',
                    'limit' => 5,
                    'addressdetails' => 1,
                ]);

            if ($response->failed()) {
                return [
                    'available' => false,
                    'results' => [],
                    'message' => "Layanan geocoding merespons HTTP {$response->status()}.",
                ];
            }

            $payload = $response->json();
            if (! is_array($payload) || empty($payload)) {
                return [
                    'available' => true,
                    'results' => [],
                    'message' => 'Koordinat lokasi tidak ditemukan.',
                ];
            }

            $results = collect($payload)->map(fn (array $item) => [
                'display_name' => $item['display_name'] ?? $trimmed,
                'latitude' => isset($item['lat']) ? (float) $item['lat'] : null,
                'longitude' => isset($item['lon']) ? (float) $item['lon'] : null,
                'country' => $item['address']['country'] ?? null,
                'city' => $item['address']['city'] ?? ($item['address']['town'] ?? ($item['address']['state'] ?? null)),
            ])->values()->all();

            return [
                'available' => true,
                'provider' => 'OpenStreetMap Nominatim',
                'results' => $results,
            ];
        } catch (Throwable $e) {
            Log::warning('External geocoding API failed.', ['error' => $e->getMessage(), 'query' => $trimmed]);

            return [
                'available' => false,
                'results' => [],
                'message' => 'Layanan geocoding sedang tidak dapat dijangkau atau timeout.',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function weatherUnavailable(string $label, string $reason): array
    {
        return [
            'available' => false,
            'provider' => 'Open-Meteo Global Forecast API',
            'location' => $label,
            'condition' => 'Tidak Tersedia',
            'message' => $reason,
            'advisory_note' => 'Mode fallback aktif: pelacakan pengiriman inti tetap berjalan normal.',
        ];
    }

    private function describeWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Cerah',
            in_array($code, [1, 2, 3], true) => 'Berawan Sebagian',
            in_array($code, [45, 48], true) => 'Berkabut / Jarak Pandang Rendah',
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'Hujan / Gerimis',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'Salju / Es',
            in_array($code, [95, 96, 99], true) => 'Badai Petir / Angin Kencang',
            default => 'Kondisi Berubah-ubah',
        };
    }
}
