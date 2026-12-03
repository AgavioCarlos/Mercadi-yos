<?php

use App\Domain\Weather\OpenWeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Cache::flush();
});

test('returns unconfigured state when OpenWeather API key is empty', function () {
    config()->set('services.openweather.key', '');
    Http::fake();

    $service = app(OpenWeatherService::class);
    $result = $service->getForecast();

    expect($result['status'])->toBe('unconfigured')
        ->and($result['current'])->toBeNull()
        ->and($result['daily'])->toBe([]);

    Http::assertNothingSent();
});

test('falls back to OpenWeather 2.5 current and 5-day forecast and caches result', function () {
    config()->set('services.openweather.key', 'test-free-key');
    config()->set('services.openweather.location', 'Plan de Arroyos, Veracruz');

    $tzOffset = -21600;
    $baseLocalNoon = strtotime('2026-11-29 12:00:00 UTC') - $tzOffset;

    $forecastSlots = [];
    for ($day = 1; $day <= 5; $day++) {
        $slotDt = $baseLocalNoon + ($day * 86400);
        $forecastSlots[] = [
            'dt' => $slotDt - 10800,
            'main' => [
                'temp' => 17 + $day,
                'temp_min' => 15 + $day,
                'temp_max' => 19 + $day,
                'humidity' => 70,
            ],
            'wind' => ['speed' => 3.0],
            'pop' => 0.2,
            'weather' => [
                ['id' => 801, 'description' => 'algo de nubes', 'icon' => '02d'],
            ],
        ];
        $forecastSlots[] = [
            'dt' => $slotDt,
            'main' => [
                'temp' => 24 + $day,
                'temp_min' => 22 + $day,
                'temp_max' => 26 + $day,
                'humidity' => 60,
            ],
            'wind' => ['speed' => 5.0],
            'pop' => 0.45,
            'weather' => [
                ['id' => 500, 'description' => 'lluvia ligera', 'icon' => '10d'],
            ],
        ];
    }

    Http::fake([
        '*/data/3.0/onecall*' => Http::response(['cod' => 401], 401),
        '*/data/2.5/weather*' => Http::response([
            'dt' => $baseLocalNoon,
            'timezone' => $tzOffset,
            'main' => [
                'temp' => 24.6,
                'feels_like' => 25.2,
                'temp_min' => 18.2,
                'temp_max' => 27.9,
                'humidity' => 68,
            ],
            'wind' => ['speed' => 3.5],
            'weather' => [
                ['id' => 800, 'description' => 'cielo claro', 'icon' => '01d'],
            ],
        ], 200),
        '*/data/2.5/forecast*' => Http::response([
            'city' => ['timezone' => $tzOffset],
            'list' => $forecastSlots,
        ], 200),
    ]);

    $service = app(OpenWeatherService::class);
    $result = $service->getForecast();

    expect($result['status'])->toBe('ok')
        ->and($result['location'])->toBe('Plan de Arroyos, Veracruz')
        ->and($result['current'])->not->toBeNull()
        ->and($result['current']['temp'] ?? null)->toBe(25)
        ->and($result['current']['tempMin'] ?? null)->toBe(18)
        ->and($result['current']['tempMax'] ?? null)->toBe(28)
        ->and($result['current']['windKmh'] ?? null)->toBe(13)
        ->and($result['current']['description'] ?? null)->toBe('Cielo claro')
        ->and($result['daily'])->toHaveCount(5)
        ->and($result['daily'][0]['date'])->toBe('2026-11-30')
        ->and($result['daily'][0]['tempMin'])->toBe(16)
        ->and($result['daily'][0]['tempMax'])->toBe(27)
        ->and($result['daily'][0]['pop'])->toBe(45)
        ->and($result['daily'][0]['description'])->toBe('Lluvia ligera');

    // Second call is served from cache
    $cachedResult = $service->getForecast();
    expect($cachedResult['status'])->toBe('ok');
    Http::assertSentCount(3);
});

test('uses OpenWeather One Call 3.0 when available to return 7 upcoming days', function () {
    config()->set('services.openweather.key', 'test-onecall-key');

    $tzOffset = -21600;
    $baseLocalNoon = strtotime('2026-11-29 12:00:00 UTC') - $tzOffset;

    $daily = [];
    for ($day = 0; $day <= 7; $day++) {
        $daily[] = [
            'dt' => $baseLocalNoon + ($day * 86400),
            'temp' => [
                'min' => 14 + $day,
                'max' => 25 + $day,
            ],
            'humidity' => 65,
            'wind_speed' => 4.0,
            'pop' => 0.3,
            'weather' => [
                ['id' => 802, 'description' => 'nubes dispersas', 'icon' => '03n'],
            ],
        ];
    }

    Http::fake([
        '*/data/3.0/onecall*' => Http::response([
            'timezone_offset' => $tzOffset,
            'current' => [
                'dt' => $baseLocalNoon,
                'temp' => 23.4,
                'feels_like' => 23.8,
                'humidity' => 64,
                'wind_speed' => 4.2,
                'weather' => [
                    ['id' => 800, 'description' => 'cielo despejado', 'icon' => '01d'],
                ],
            ],
            'daily' => $daily,
        ], 200),
    ]);

    $service = app(OpenWeatherService::class);
    $result = $service->getForecast();

    expect($result['status'])->toBe('ok')
        ->and($result['current']['temp'] ?? null)->toBe(23)
        ->and($result['current']['tempMin'] ?? null)->toBe(14)
        ->and($result['current']['tempMax'] ?? null)->toBe(25)
        ->and($result['current']['pop'] ?? null)->toBe(30)
        ->and($result['daily'])->toHaveCount(7)
        ->and($result['daily'][0]['icon'])->toBe('03d');
});

test('returns unavailable state gracefully when OpenWeather endpoints fail', function () {
    config()->set('services.openweather.key', 'test-key');

    Http::fake([
        '*' => Http::response(['message' => 'Server Error'], 500),
    ]);

    $service = app(OpenWeatherService::class);
    $result = $service->getForecast();

    expect($result['status'])->toBe('unavailable')
        ->and($result['current'])->toBeNull()
        ->and($result['daily'])->toBe([]);
});
