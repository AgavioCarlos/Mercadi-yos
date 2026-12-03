<?php

namespace App\Domain\Weather;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * @phpstan-type CurrentWeather array{
 *     temp: int,
 *     feelsLike: int,
 *     tempMin: int,
 *     tempMax: int,
 *     humidity: int,
 *     windKmh: int,
 *     pop: int|null,
 *     description: string,
 *     conditionCode: int,
 *     icon: string,
 *     isDay: bool,
 * }
 * @phpstan-type DailyWeather array{
 *     date: string,
 *     tempMin: int,
 *     tempMax: int,
 *     humidity: int,
 *     windKmh: int,
 *     pop: int,
 *     description: string,
 *     conditionCode: int,
 *     icon: string,
 * }
 * @phpstan-type WeatherPayload array{
 *     status: 'ok'|'unconfigured'|'unavailable',
 *     location: string,
 *     updatedAt: string|null,
 *     source: string,
 *     current: CurrentWeather|null,
 *     daily: list<DailyWeather>,
 * }
 */
class OpenWeatherService
{
    private const DEFAULT_TIMEZONE_OFFSET = -21600; // UTC-6 (Veracruz)

    /**
     * Obtiene el clima actual y el pronóstico por días desde OpenWeather.
     * Soporta tanto One Call 3.0 (hasta 7 días próximos) como el plan estándar
     * 2.5 (/weather + /forecast, hasta 5 días próximos), guardando el resultado en caché.
     *
     * @return WeatherPayload
     */
    public function getForecast(): array
    {
        $apiKey = trim((string) config('services.openweather.key', ''));
        $location = (string) config('services.openweather.location', 'Plan de Arroyos, Veracruz');

        if ($apiKey === '') {
            return $this->emptyPayload('unconfigured', $location);
        }

        $lat = (float) config('services.openweather.lat', 19.893);
        $lon = (float) config('services.openweather.lon', -97.1095);
        $units = (string) config('services.openweather.units', 'metric');
        $lang = (string) config('services.openweather.lang', 'es');
        $ttl = max(60, (int) config('services.openweather.cache_ttl', 1800));
        $baseUrl = rtrim((string) config('services.openweather.base_url', 'https://api.openweathermap.org'), '/');

        $fingerprint = md5(implode('|', [$apiKey, $lat, $lon, $units, $lang]));
        $cacheKey = "openweather:forecast:{$fingerprint}";
        $staleKey = "openweather:stale:{$fingerprint}";

        $cached = Cache::get($cacheKey);

        if (is_array($cached) && ($cached['status'] ?? null) === 'ok') {
            /** @var WeatherPayload $cached */
            return $cached;
        }

        $fresh = $this->fetchFromApi($baseUrl, $apiKey, $lat, $lon, $units, $lang, $location, $fingerprint);

        if ($fresh !== null) {
            Cache::put($cacheKey, $fresh, now()->addSeconds($ttl));
            Cache::put($staleKey, $fresh, now()->addHours(12));

            return $fresh;
        }

        $stale = Cache::get($staleKey);

        if (is_array($stale) && ($stale['status'] ?? null) === 'ok') {
            /** @var WeatherPayload $stale */
            return $stale;
        }

        return $this->emptyPayload('unavailable', $location);
    }

    /**
     * @return array{
     *     status: 'ok',
     *     location: string,
     *     updatedAt: string,
     *     source: string,
     *     current: array{
     *         temp: int,
     *         feelsLike: int,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int|null,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *         isDay: bool,
     *     },
     *     daily: list<array{
     *         date: string,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *     }>
     * }|null
     */
    private function fetchFromApi(
        string $baseUrl,
        string $apiKey,
        float $lat,
        float $lon,
        string $units,
        string $lang,
        string $location,
        string $fingerprint,
    ): ?array {
        $oneCallDisabledKey = "openweather:onecall_disabled:{$fingerprint}";

        if (! Cache::get($oneCallDisabledKey)) {
            $oneCallResult = $this->tryOneCall($baseUrl, $apiKey, $lat, $lon, $units, $lang, $location, $oneCallDisabledKey);

            if ($oneCallResult !== null) {
                return $oneCallResult;
            }
        }

        return $this->fetchStandard25($baseUrl, $apiKey, $lat, $lon, $units, $lang, $location);
    }

    /**
     * @return array{
     *     status: 'ok',
     *     location: string,
     *     updatedAt: string,
     *     source: string,
     *     current: array{
     *         temp: int,
     *         feelsLike: int,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int|null,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *         isDay: bool,
     *     },
     *     daily: list<array{
     *         date: string,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *     }>
     * }|null
     */
    private function tryOneCall(
        string $baseUrl,
        string $apiKey,
        float $lat,
        float $lon,
        string $units,
        string $lang,
        string $location,
        string $oneCallDisabledKey,
    ): ?array {
        try {
            $response = Http::timeout(6)
                ->connectTimeout(4)
                ->acceptJson()
                ->get("{$baseUrl}/data/3.0/onecall", [
                    'lat' => $lat,
                    'lon' => $lon,
                    'exclude' => 'minutely,hourly,alerts',
                    'units' => $units,
                    'lang' => $lang,
                    'appid' => $apiKey,
                ]);

            if (in_array($response->status(), [401, 403, 404], true)) {
                Cache::put($oneCallDisabledKey, true, now()->addHours(6));

                return null;
            }

            if (! $response->successful()) {
                return null;
            }

            /** @var mixed $payload */
            $payload = $response->json();

            if (! is_array($payload) || ! isset($payload['current']) || ! is_array($payload['current'])) {
                return null;
            }

            $offset = isset($payload['timezone_offset']) && is_numeric($payload['timezone_offset'])
                ? (int) $payload['timezone_offset']
                : self::DEFAULT_TIMEZONE_OFFSET;

            $currentRaw = $payload['current'];
            $currentDt = isset($currentRaw['dt']) && is_numeric($currentRaw['dt']) ? (int) $currentRaw['dt'] : time();
            $todayLocal = gmdate('Y-m-d', $currentDt + $offset);

            $currentTemp = $this->roundNumber($currentRaw['temp'] ?? 0);
            $todayMin = $currentTemp;
            $todayMax = $currentTemp;
            $todayPop = null;

            $dailyItems = [];
            $rawDaily = isset($payload['daily']) && is_array($payload['daily']) ? $payload['daily'] : [];

            foreach ($rawDaily as $day) {
                if (! is_array($day) || ! isset($day['dt']) || ! is_numeric($day['dt'])) {
                    continue;
                }

                $dayDate = gmdate('Y-m-d', ((int) $day['dt']) + $offset);
                $tempBlock = isset($day['temp']) && is_array($day['temp']) ? $day['temp'] : [];
                $min = $this->roundNumber($tempBlock['min'] ?? $currentTemp);
                $max = $this->roundNumber($tempBlock['max'] ?? $currentTemp);
                $pop = $this->normalizePop($day['pop'] ?? 0);

                if ($dayDate === $todayLocal) {
                    $todayMin = min($currentTemp, $min);
                    $todayMax = max($currentTemp, $max);
                    $todayPop = $pop;

                    continue;
                }

                if ($dayDate < $todayLocal) {
                    continue;
                }

                $weatherMeta = $this->extractWeatherMeta($day['weather'] ?? null, true);

                $dailyItems[] = [
                    'date' => $dayDate,
                    'tempMin' => min($min, $max),
                    'tempMax' => max($min, $max),
                    'humidity' => $this->clampPercent($day['humidity'] ?? 0),
                    'windKmh' => $this->toKmh($day['wind_speed'] ?? 0, $units),
                    'pop' => $pop,
                    'description' => $weatherMeta['description'],
                    'conditionCode' => $weatherMeta['conditionCode'],
                    'icon' => $weatherMeta['icon'],
                ];
            }

            usort($dailyItems, static fn (array $a, array $b): int => $a['date'] <=> $b['date']);

            $currentMeta = $this->extractWeatherMeta($currentRaw['weather'] ?? null, false);

            return [
                'status' => 'ok',
                'location' => $location,
                'updatedAt' => now()->toIso8601String(),
                'source' => 'OpenWeather',
                'current' => [
                    'temp' => $currentTemp,
                    'feelsLike' => $this->roundNumber($currentRaw['feels_like'] ?? $currentTemp),
                    'tempMin' => $todayMin,
                    'tempMax' => $todayMax,
                    'humidity' => $this->clampPercent($currentRaw['humidity'] ?? 0),
                    'windKmh' => $this->toKmh($currentRaw['wind_speed'] ?? 0, $units),
                    'pop' => $todayPop,
                    'description' => $currentMeta['description'],
                    'conditionCode' => $currentMeta['conditionCode'],
                    'icon' => $currentMeta['icon'],
                    'isDay' => ! str_ends_with($currentMeta['icon'], 'n'),
                ],
                'daily' => $dailyItems,
            ];
        } catch (Throwable $exception) {
            Log::warning('OpenWeather One Call request failed', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{
     *     status: 'ok',
     *     location: string,
     *     updatedAt: string,
     *     source: string,
     *     current: array{
     *         temp: int,
     *         feelsLike: int,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int|null,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *         isDay: bool,
     *     },
     *     daily: list<array{
     *         date: string,
     *         tempMin: int,
     *         tempMax: int,
     *         humidity: int,
     *         windKmh: int,
     *         pop: int,
     *         description: string,
     *         conditionCode: int,
     *         icon: string,
     *     }>
     * }|null
     */
    private function fetchStandard25(
        string $baseUrl,
        string $apiKey,
        float $lat,
        float $lon,
        string $units,
        string $lang,
        string $location,
    ): ?array {
        $query = [
            'lat' => $lat,
            'lon' => $lon,
            'units' => $units,
            'lang' => $lang,
            'appid' => $apiKey,
        ];

        try {
            $responses = Http::pool(fn (Pool $pool): array => [
                $pool->as('current')->timeout(6)->connectTimeout(4)->acceptJson()->get("{$baseUrl}/data/2.5/weather", $query),
                $pool->as('forecast')->timeout(6)->connectTimeout(4)->acceptJson()->get("{$baseUrl}/data/2.5/forecast", $query),
            ]);

            $currentResponse = $responses['current'] ?? null;
            $forecastResponse = $responses['forecast'] ?? null;

            if (! $currentResponse instanceof Response || ! $forecastResponse instanceof Response) {
                return null;
            }

            if (! $currentResponse->successful() || ! $forecastResponse->successful()) {
                return null;
            }

            /** @var mixed $currentPayload */
            $currentPayload = $currentResponse->json();
            /** @var mixed $forecastPayload */
            $forecastPayload = $forecastResponse->json();

            if (! is_array($currentPayload) || ! is_array($forecastPayload)) {
                return null;
            }

            $cityBlock = isset($forecastPayload['city']) && is_array($forecastPayload['city'])
                ? $forecastPayload['city']
                : [];
            $offset = isset($cityBlock['timezone']) && is_numeric($cityBlock['timezone'])
                ? (int) $cityBlock['timezone']
                : (isset($currentPayload['timezone']) && is_numeric($currentPayload['timezone'])
                    ? (int) $currentPayload['timezone']
                    : self::DEFAULT_TIMEZONE_OFFSET);

            $currentDt = isset($currentPayload['dt']) && is_numeric($currentPayload['dt'])
                ? (int) $currentPayload['dt']
                : time();
            $todayLocal = gmdate('Y-m-d', $currentDt + $offset);

            $main = isset($currentPayload['main']) && is_array($currentPayload['main'])
                ? $currentPayload['main']
                : [];
            $wind = isset($currentPayload['wind']) && is_array($currentPayload['wind'])
                ? $currentPayload['wind']
                : [];

            $currentTemp = $this->roundNumber($main['temp'] ?? 0);
            $todayMinFloat = isset($main['temp_min']) && is_numeric($main['temp_min'])
                ? (float) $main['temp_min']
                : (float) $currentTemp;
            $todayMaxFloat = isset($main['temp_max']) && is_numeric($main['temp_max'])
                ? (float) $main['temp_max']
                : (float) $currentTemp;
            $todayPops = [];

            /** @var array<string, list<array<string, mixed>>> $groupedByDate */
            $groupedByDate = [];
            $rawList = isset($forecastPayload['list']) && is_array($forecastPayload['list'])
                ? $forecastPayload['list']
                : [];

            foreach ($rawList as $slot) {
                if (! is_array($slot) || ! isset($slot['dt']) || ! is_numeric($slot['dt'])) {
                    continue;
                }

                $slotLocalTs = ((int) $slot['dt']) + $offset;
                $slotDate = gmdate('Y-m-d', $slotLocalTs);
                $slotMain = isset($slot['main']) && is_array($slot['main']) ? $slot['main'] : [];

                if ($slotDate === $todayLocal) {
                    if (isset($slotMain['temp_min']) && is_numeric($slotMain['temp_min'])) {
                        $todayMinFloat = min($todayMinFloat, (float) $slotMain['temp_min']);
                    }

                    if (isset($slotMain['temp_max']) && is_numeric($slotMain['temp_max'])) {
                        $todayMaxFloat = max($todayMaxFloat, (float) $slotMain['temp_max']);
                    }

                    if (isset($slot['pop']) && is_numeric($slot['pop'])) {
                        $todayPops[] = (float) $slot['pop'];
                    }

                    continue;
                }

                if ($slotDate > $todayLocal) {
                    $groupedByDate[$slotDate][] = $slot;
                }
            }

            ksort($groupedByDate);

            $dailyItems = [];

            foreach ($groupedByDate as $date => $slots) {
                if ($slots === []) {
                    continue;
                }

                $mins = [];
                $maxs = [];
                $humidities = [];
                $winds = [];
                $pops = [];
                $representativeSlot = $slots[0];
                $closestMiddayDiff = 24;

                foreach ($slots as $slot) {
                    $slotMain = isset($slot['main']) && is_array($slot['main']) ? $slot['main'] : [];
                    $slotWind = isset($slot['wind']) && is_array($slot['wind']) ? $slot['wind'] : [];

                    $tempVal = isset($slotMain['temp']) && is_numeric($slotMain['temp']) ? (float) $slotMain['temp'] : 0.0;
                    $mins[] = isset($slotMain['temp_min']) && is_numeric($slotMain['temp_min'])
                        ? (float) $slotMain['temp_min']
                        : $tempVal;
                    $maxs[] = isset($slotMain['temp_max']) && is_numeric($slotMain['temp_max'])
                        ? (float) $slotMain['temp_max']
                        : $tempVal;
                    $humidities[] = isset($slotMain['humidity']) && is_numeric($slotMain['humidity'])
                        ? (float) $slotMain['humidity']
                        : 0.0;
                    $winds[] = isset($slotWind['speed']) && is_numeric($slotWind['speed'])
                        ? (float) $slotWind['speed']
                        : 0.0;
                    $pops[] = isset($slot['pop']) && is_numeric($slot['pop'])
                        ? (float) $slot['pop']
                        : 0.0;

                    $slotHour = (int) gmdate('G', ((int) $slot['dt']) + $offset);
                    $diff = abs($slotHour - 13);

                    if ($diff < $closestMiddayDiff) {
                        $closestMiddayDiff = $diff;
                        $representativeSlot = $slot;
                    }
                }

                $meta = $this->extractWeatherMeta($representativeSlot['weather'] ?? null, true);
                $avgHumidity = array_sum($humidities) / count($humidities);

                $dailyItems[] = [
                    'date' => $date,
                    'tempMin' => (int) round(min($mins)),
                    'tempMax' => (int) round(max($maxs)),
                    'humidity' => $this->clampPercent($avgHumidity),
                    'windKmh' => $this->toKmh(max($winds), $units),
                    'pop' => $this->normalizePop(max($pops)),
                    'description' => $meta['description'],
                    'conditionCode' => $meta['conditionCode'],
                    'icon' => $meta['icon'],
                ];
            }

            $currentMeta = $this->extractWeatherMeta($currentPayload['weather'] ?? null, false);

            return [
                'status' => 'ok',
                'location' => $location,
                'updatedAt' => now()->toIso8601String(),
                'source' => 'OpenWeather',
                'current' => [
                    'temp' => $currentTemp,
                    'feelsLike' => $this->roundNumber($main['feels_like'] ?? $currentTemp),
                    'tempMin' => min($currentTemp, (int) round($todayMinFloat)),
                    'tempMax' => max($currentTemp, (int) round($todayMaxFloat)),
                    'humidity' => $this->clampPercent($main['humidity'] ?? 0),
                    'windKmh' => $this->toKmh($wind['speed'] ?? 0, $units),
                    'pop' => count($todayPops) > 0 ? $this->normalizePop(max($todayPops)) : null,
                    'description' => $currentMeta['description'],
                    'conditionCode' => $currentMeta['conditionCode'],
                    'icon' => $currentMeta['icon'],
                    'isDay' => ! str_ends_with($currentMeta['icon'], 'n'),
                ],
                'daily' => $dailyItems,
            ];
        } catch (Throwable $exception) {
            Log::warning('OpenWeather 2.5 request failed', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{
     *     status: 'unconfigured'|'unavailable',
     *     location: string,
     *     updatedAt: null,
     *     source: string,
     *     current: null,
     *     daily: list<never>
     * }
     */
    private function emptyPayload(string $status, string $location): array
    {
        /** @var 'unconfigured'|'unavailable' $normalizedStatus */
        $normalizedStatus = $status === 'unconfigured' ? 'unconfigured' : 'unavailable';

        return [
            'status' => $normalizedStatus,
            'location' => $location,
            'updatedAt' => null,
            'source' => 'OpenWeather',
            'current' => null,
            'daily' => [],
        ];
    }

    /**
     * @return array{description: string, conditionCode: int, icon: string}
     */
    private function extractWeatherMeta(mixed $weatherList, bool $forceDayIcon): array
    {
        $first = is_array($weatherList) && isset($weatherList[0]) && is_array($weatherList[0])
            ? $weatherList[0]
            : [];

        $rawDescription = isset($first['description']) && is_string($first['description'])
            ? trim($first['description'])
            : 'Condición variable';
        $description = $rawDescription !== ''
            ? mb_strtoupper(mb_substr($rawDescription, 0, 1)).mb_substr($rawDescription, 1)
            : 'Condición variable';

        $code = isset($first['id']) && is_numeric($first['id']) ? (int) $first['id'] : 800;
        $icon = isset($first['icon']) && is_string($first['icon']) && $first['icon'] !== ''
            ? $first['icon']
            : '01d';

        if ($forceDayIcon && str_ends_with($icon, 'n')) {
            $icon = substr($icon, 0, -1).'d';
        }

        return [
            'description' => $description,
            'conditionCode' => $code,
            'icon' => $icon,
        ];
    }

    private function roundNumber(mixed $value): int
    {
        return is_numeric($value) ? (int) round((float) $value) : 0;
    }

    private function clampPercent(mixed $value): int
    {
        $number = is_numeric($value) ? (int) round((float) $value) : 0;

        return max(0, min(100, $number));
    }

    private function normalizePop(mixed $value): int
    {
        $ratio = is_numeric($value) ? (float) $value : 0.0;

        return max(0, min(100, (int) round($ratio * 100)));
    }

    private function toKmh(mixed $speed, string $units): int
    {
        $numeric = is_numeric($speed) ? (float) $speed : 0.0;

        if ($units === 'imperial') {
            return max(0, (int) round($numeric * 1.60934));
        }

        return max(0, (int) round($numeric * 3.6));
    }
}
