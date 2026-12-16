<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    protected array $coords = [
        'Nairobi' => ['lat' => -1.2921, 'lon' => 36.8219, 'tz' => 'Africa/Nairobi'],
        'Mombasa' => ['lat' => -4.0435, 'lon' => 39.6682, 'tz' => 'Africa/Nairobi'],
        'Kisumu' => ['lat' => -0.0917, 'lon' => 34.7679, 'tz' => 'Africa/Nairobi'],
    ];

    public function getWeather($city = 'Nairobi', $country = 'KE')
    {
        $cacheKey = 'weather_v3_'.strtolower($city);

        return Cache::remember($cacheKey, 300, function () use ($city) {
            $apiKey = config('services.openweather.key');

            if (isset($this->coords[$city])) {
                $lat = $this->coords[$city]['lat'];
                $lon = $this->coords[$city]['lon'];
                $tz = $this->coords[$city]['tz'];
            } else {
                $geo = $apiKey
                    ? $this->geocodeOpenWeather($city, $apiKey)
                    : $this->geocodeOpenMeteo($city);

                $lat = $geo['lat'] ?? -1.2921;
                $lon = $geo['lon'] ?? 36.8219;
                $tz = $geo['tz'] ?? 'Africa/Nairobi';
            }

            if (! $apiKey) {
                return $this->fetchFromOpenMeteo($lat, $lon, $city);
            }

            return $this->fetchFromApi($lat, $lon, $tz, $city);
        });
    }

    public function getWeatherByCoords($lat, $lon, $cityName = null)
    {
        $apiKey = config('services.openweather.key');
        if (! $apiKey) {
            return $this->fetchFromOpenMeteo($lat, $lon, $cityName ?? 'Your Location');
        }

        $tz = $this->resolveTimezone($lat, $lon, $apiKey);
        $city = $cityName ?? $this->reverseGeocode($lat, $lon, $apiKey) ?? 'Your Location';

        return $this->fetchFromApi($lat, $lon, $tz, $city);
    }

    public function getWeatherByIp($ip = null)
    {
        $ip = $ip ?? request()->ip();

        if ($ip === '127.0.0.1' || $ip === '::1') {
            return $this->getWeather('Nairobi');
        }

        try {
            $geoRes = Http::timeout(3)->get("http://ip-api.com/json/{$ip}", [
                'fields' => 'city,lat,lon,countryCode,query',
            ]);

            if ($geoRes->successful()) {
                $data = $geoRes->json();
                $city = $data['city'] ?? 'Nairobi';
                $lat = $data['lat'] ?? -1.2921;
                $lon = $data['lon'] ?? 36.8219;

                return $this->getWeatherByCoords($lat, $lon, $city);
            }
        } catch (\Exception $e) {
            \Log::warning('IP geolocation failed: '.$e->getMessage());
        }

        return $this->getWeather('Nairobi');
    }

    protected function fetchFromApi($lat, $lon, $tz, $city)
    {
        $apiKey = config('services.openweather.key');
        if (! $apiKey) {
            return $this->fetchFromOpenMeteo($lat, $lon, $city);
        }

        try {
            $res = Http::timeout(5)->get(
                'https://api.openweathermap.org/data/3.0/onecall',
                [
                    'lat' => $lat,
                    'lon' => $lon,
                    'appid' => $apiKey,
                    'units' => 'metric',
                    'exclude' => 'hourly,daily',
                ]
            );

            if (! $res->successful()) {
                return $this->fetchFromOpenMeteo($lat, $lon, $city);
            }

            $body = $res->json();
            $c = $body['current'];
            $now = Carbon::now($tz);
            $sunrise = Carbon::createFromTimestamp($c['sunrise'])->setTimezone($tz);
            $sunset = Carbon::createFromTimestamp($c['sunset'])->setTimezone($tz);

            $minuteTrend = collect($body['minutely'] ?? [])
                ->take(5)
                ->map(fn ($m) => [
                    'time' => Carbon::createFromTimestamp($m['dt'])->setTimezone($tz)->format('H:i'),
                    'precipitation' => round($m['precipitation'] ?? 0, 2),
                ])
                ->values()
                ->toArray();

            $alerts = collect($body['alerts'] ?? [])
                ->map(fn ($a) => [
                    'event' => $a['event'] ?? 'Weather Alert',
                    'source' => $a['sender_name'] ?? '',
                    'description' => $a['description'] ?? '',
                    'start' => Carbon::createFromTimestamp($a['start'])->setTimezone($tz)->format('d M H:i'),
                    'end' => Carbon::createFromTimestamp($a['end'])->setTimezone($tz)->format('d M H:i'),
                ])
                ->toArray();

            return [
                'temperature' => round($c['temp']),
                'feels_like' => round($c['feels_like']),
                'condition' => $c['weather'][0]['main'],
                'description' => ucfirst($c['weather'][0]['description']),
                'icon' => $c['weather'][0]['icon'],
                'humidity' => $c['humidity'],
                'pressure' => $c['pressure'] ?? null,
                'dew_point' => isset($c['dew_point']) ? round($c['dew_point']) : null,
                'wind_speed' => round($c['wind_speed']),
                'wind_deg' => $c['wind_deg'] ?? null,
                'uvi' => $c['uvi'] ?? null,
                'cloud_cover' => $c['clouds'] ?? null,
                'visibility' => isset($c['visibility']) ? round($c['visibility'] / 1000, 1) : null,
                'city' => $city,
                'local_time' => $now->format('g:i A'),
                'local_date' => $now->format('l, d M Y'),
                'timezone' => $tz,
                'sunrise' => $sunrise->format('H:i'),
                'sunset' => $sunset->format('H:i'),
                'minute_trend' => $minuteTrend,
                'alerts' => $alerts,
            ];

        } catch (\Exception $e) {
            \Log::warning('Weather API failed: '.$e->getMessage());

            return $this->fetchFromOpenMeteo($lat, $lon, $city);
        }
    }

    protected function resolveTimezone($lat, $lon, $apiKey)
    {
        try {
            $tzRes = Http::timeout(3)->get('https://api.openweathermap.org/data/3.0/onecall/timezone', [
                'lat' => $lat,
                'lon' => $lon,
                'appid' => $apiKey,
            ]);
            if ($tzRes->successful()) {
                return $tzRes->json()['timezone'] ?? 'UTC';
            }
        } catch (\Exception $e) {
        }

        $abbr = timezone_name_from_abbr('', (int) ($lon / 15) * 3600, false);

        return $abbr ?: 'UTC';
    }

    protected function reverseGeocode($lat, $lon, $apiKey)
    {
        try {
            $geoRes = Http::timeout(3)->get('http://api.openweathermap.org/geo/1.0/reverse', [
                'lat' => $lat,
                'lon' => $lon,
                'limit' => 1,
                'appid' => $apiKey,
            ]);
            if ($geoRes->successful() && count($geoRes->json()) > 0) {
                return $geoRes->json()[0]['name'] ?? null;
            }
        } catch (\Exception $e) {
        }

        return null;
    }

    protected function geocodeOpenWeather($city, $apiKey)
    {
        try {
            $geoRes = Http::timeout(4)->get('http://api.openweathermap.org/geo/1.0/direct', [
                'q' => $city,
                'limit' => 1,
                'appid' => $apiKey,
            ]);
            if ($geoRes->successful() && count($geoRes->json()) > 0) {
                $geo = $geoRes->json()[0];
                $tz = Carbon::now('UTC')->setTimezone(
                    timezone_name_from_abbr('', (int) ($geo['lon'] / 15) * 3600, false) ?: 'UTC'
                )->getTimezone()->getName();

                return ['lat' => $geo['lat'], 'lon' => $geo['lon'], 'tz' => $tz];
            }
        } catch (\Exception $e) {
        }

        return null;
    }

    protected function geocodeOpenMeteo($city)
    {
        try {
            $res = Http::timeout(4)->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $city,
                'count' => 1,
                'language' => 'en',
                'format' => 'json',
            ]);
            if ($res->successful() && count($res->json('results') ?? []) > 0) {
                $geo = $res->json('results')[0];

                return [
                    'lat' => $geo['latitude'],
                    'lon' => $geo['longitude'],
                    'tz' => $geo['timezone'] ?? 'Africa/Nairobi',
                ];
            }
        } catch (\Exception $e) {
        }

        return null;
    }

    protected function fetchFromOpenMeteo($lat, $lon, $city)
    {
        try {
            $res = Http::timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,weather_code,wind_speed_10m,surface_pressure',
                'timezone' => 'auto',
            ]);

            if (! $res->successful()) {
                return $this->fallbackWeather($city);
            }

            $body = $res->json();
            $current = $body['current'] ?? [];
            if (! isset($current['temperature_2m'])) {
                return $this->fallbackWeather($city);
            }

            $tz = $body['timezone'] ?? 'Africa/Nairobi';
            $now = Carbon::now($tz);
            $info = $this->weatherCodeInfo((int) ($current['weather_code'] ?? 0), (bool) ($current['is_day'] ?? 1));

            return [
                'temperature' => round((float) $current['temperature_2m']),
                'feels_like' => round((float) ($current['apparent_temperature'] ?? $current['temperature_2m'])),
                'condition' => $info['condition'],
                'description' => $info['description'],
                'icon' => $info['icon'],
                'humidity' => $current['relative_humidity_2m'] ?? null,
                'pressure' => isset($current['surface_pressure']) ? round($current['surface_pressure']) : null,
                'dew_point' => null,
                'wind_speed' => round((float) ($current['wind_speed_10m'] ?? 0)),
                'wind_deg' => null,
                'uvi' => null,
                'cloud_cover' => null,
                'visibility' => null,
                'city' => $city,
                'local_time' => $now->format('g:i A'),
                'local_date' => $now->format('l, d M Y'),
                'timezone' => $tz,
                'sunrise' => null,
                'sunset' => null,
                'minute_trend' => [],
                'alerts' => [],
            ];
        } catch (\Exception $e) {
            \Log::warning('Open-Meteo weather failed: '.$e->getMessage());

            return $this->fallbackWeather($city);
        }
    }

    protected function weatherCodeInfo(int $code, bool $isDay = true): array
    {
        if ($code === 0) {
            return ['condition' => 'Clear', 'description' => 'Clear sky', 'icon' => $isDay ? '01d' : '01n'];
        }
        if (in_array($code, [1, 2], true)) {
            return ['condition' => 'Clouds', 'description' => 'Partly cloudy', 'icon' => '02d'];
        }
        if ($code === 3) {
            return ['condition' => 'Clouds', 'description' => 'Overcast', 'icon' => '04d'];
        }
        if (in_array($code, [45, 48], true)) {
            return ['condition' => 'Fog', 'description' => 'Fog', 'icon' => '50d'];
        }
        if ($code >= 51 && $code <= 57) {
            return ['condition' => 'Rain', 'description' => 'Drizzle', 'icon' => '09d'];
        }
        if ($code >= 61 && $code <= 67) {
            return ['condition' => 'Rain', 'description' => 'Rain', 'icon' => '10d'];
        }
        if ($code >= 71 && $code <= 77) {
            return ['condition' => 'Snow', 'description' => 'Snow', 'icon' => '13d'];
        }
        if ($code >= 80 && $code <= 82) {
            return ['condition' => 'Rain', 'description' => 'Rain showers', 'icon' => '09d'];
        }
        if ($code >= 85 && $code <= 86) {
            return ['condition' => 'Snow', 'description' => 'Snow showers', 'icon' => '13d'];
        }
        if ($code >= 95) {
            return ['condition' => 'Thunderstorm', 'description' => 'Thunderstorm', 'icon' => '11d'];
        }

        return ['condition' => 'Clouds', 'description' => 'Cloudy', 'icon' => '03d'];
    }

    private function fallbackWeather($city = 'Nairobi')
    {
        return [
            'temperature' => null,
            'feels_like' => null,
            'condition' => 'Unavailable',
            'description' => 'Weather unavailable',
            'icon' => 'unknown',
            'humidity' => null,
            'wind_speed' => null,
            'uvi' => null,
            'visibility' => null,
            'city' => $city,
        ];
    }
}
