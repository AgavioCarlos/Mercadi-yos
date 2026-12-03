<?php

use App\Support\WeeklySchedule;

test('parses a single range for every day', function () {
    $days = WeeklySchedule::parse('Lun - Dom, 06:30 - 15:30');

    expect($days)->toHaveCount(7)
        ->and($days['lun'])->toBe([['06:30', '15:30']])
        ->and($days['dom'])->toBe([['06:30', '15:30']]);
});

test('parses several blocks and split shifts', function () {
    expect(WeeklySchedule::parse('Lun - Sáb, 07:30 - 20:00 · Dom, 09:00 - 15:00'))
        ->toMatchArray(['sab' => [['07:30', '20:00']], 'dom' => [['09:00', '15:00']]]);

    expect(WeeklySchedule::parse('Lun - Dom, 08:00 - 13:30 y 18:00 - 22:30')['mie'])
        ->toBe([['08:00', '13:30'], ['18:00', '22:30']]);

    expect(WeeklySchedule::parse('Lun-Vie 9:00-19:00, Sáb 9:00-14:00'))
        ->toHaveKeys(['lun', 'vie', 'sab'])
        ->not->toHaveKey('dom');
});

test('parses day lists and ranges that wrap the week', function () {
    expect(array_keys(WeeklySchedule::parse('Lun, Mié, Vie 9-14')))->toBe(['lun', 'mie', 'vie']);
    expect(array_keys(WeeklySchedule::parse('Mié - Lun, 17:30 - 23:30')))->toBe(['lun', 'mie', 'jue', 'vie', 'sab', 'dom']);
});

test('returns null when the text has no schedule', function () {
    expect(WeeklySchedule::parse('Cerrado temporalmente'))->toBeNull();
});

test('formats grouped days and keeps the original text when stored', function () {
    $days = ['lun' => [['09:00', '18:00']], 'mar' => [['09:00', '18:00']], 'sab' => [['10:00', '14:00']]];

    expect(WeeklySchedule::format($days))->toBe('Lun - Mar, 09:00 - 18:00 · Sáb, 10:00 - 14:00');

    $stored = WeeklySchedule::fromStored('{"texto": "Lun - Sáb, 09:30 - 19:30 · Dom con cita previa"}');

    expect($stored['texto'])->toBe('Lun - Sáb, 09:30 - 19:30 · Dom con cita previa')
        ->and($stored['dias'])->toHaveKey('sab')
        ->and($stored['dias'])->not->toHaveKey('dom');
});

test('sanitize drops invalid ranges', function () {
    expect(WeeklySchedule::sanitize(['lun' => [['25:00', '10:00'], ['08:00', '08:00'], ['08:00', '12:00']], 'xyz' => [['08:00', '12:00']]]))
        ->toBe(['lun' => [['08:00', '12:00']]]);

    expect(WeeklySchedule::sanitize([]))->toBeNull();
});
