<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Cache::flush();
});

test('hoy returns unconfigured weather state when OpenWeather API key is missing', function () {
    config()->set('services.openweather.key', '');
    Http::fake();

    $this->get('/hoy')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/section')
            ->where('section', 'hoy')
            ->where('weather.status', 'unconfigured')
            ->where('weather.current', null)
            ->has('weather.daily', 0));

    Http::assertNothingSent();
});

test('hoy falls back to OpenWeather 2.5 current and 5-day forecast and caches result', function () {
    config()->set('services.openweather.key', 'test-free-key');
    config()->set('services.openweather.location', 'Plan de Arroyos, Veracruz');

    $tzOffset = -21600; // UTC-6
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
        '*/data/3.0/onecall*' => Http::response(['cod' => 401, 'message' => 'Invalid API key'], 401),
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

    $this->get('/hoy')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/section')
            ->where('weather.status', 'ok')
            ->where('weather.location', 'Plan de Arroyos, Veracruz')
            ->where('weather.current.temp', 25)
            ->where('weather.current.feelsLike', 25)
            ->where('weather.current.tempMin', 18)
            ->where('weather.current.tempMax', 28)
            ->where('weather.current.windKmh', 13)
            ->where('weather.current.description', 'Cielo claro')
            ->has('weather.daily', 5)
            ->where('weather.daily.0.date', '2026-11-30')
            ->where('weather.daily.0.tempMin', 16)
            ->where('weather.daily.0.tempMax', 27)
            ->where('weather.daily.0.pop', 45)
            ->where('weather.daily.0.description', 'Lluvia ligera'));

    // Second request uses cache without hitting HTTP again
    $this->get('/hoy')->assertOk();
    Http::assertSentCount(3);
});

test('hoy uses OpenWeather One Call 3.0 when available to provide extended 7-day forecast', function () {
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
                ['id' => 802, 'description' => 'nubes dispersas', 'icon' => '03d'],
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

    $this->get('/hoy')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/section')
            ->where('weather.status', 'ok')
            ->where('weather.current.temp', 23)
            ->where('weather.current.tempMin', 14)
            ->where('weather.current.tempMax', 25)
            ->where('weather.current.pop', 30)
            ->has('weather.daily', 7));
});

test('other guide sections do not fetch weather', function () {
    config()->set('services.openweather.key', 'test-key');
    Http::fake();

    $this->get('/visita')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/section')
            ->where('weather', null));

    Http::assertNothingSent();
});
