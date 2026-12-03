<?php

namespace App\Support;

/**
 * Horario semanal estructurado de una sucursal.
 *
 * Formato guardado en `sistem_sucursales.horario` (JSONB):
 *   {"texto": "Lun - Sáb, 07:30 - 20:00 · Dom, 09:00 - 15:00",
 *    "dias": {"lun": [["07:30","20:00"]], ..., "dom": [["09:00","15:00"]]}}
 *
 * `dias` usa claves lun..dom; un día sin clave o con lista vacía está
 * cerrado. Un rango cuyo fin es menor que su inicio cruza la medianoche.
 * `texto` se conserva para mostrar y para horarios que no se pudieron
 * interpretar (en ese caso `dias` es null y el estado "abierto" no se
 * calcula).
 */
class WeeklySchedule
{
    public const DAYS = ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'];

    private const LABELS = [
        'lun' => 'Lun', 'mar' => 'Mar', 'mie' => 'Mié', 'jue' => 'Jue',
        'vie' => 'Vie', 'sab' => 'Sáb', 'dom' => 'Dom',
    ];

    private const ALIASES = [
        'lunes' => 'lun', 'lun' => 'lun', 'lu' => 'lun',
        'martes' => 'mar', 'mar' => 'mar', 'ma' => 'mar',
        'miercoles' => 'mie', 'mie' => 'mie', 'mi' => 'mie',
        'jueves' => 'jue', 'jue' => 'jue', 'ju' => 'jue',
        'viernes' => 'vie', 'vie' => 'vie', 'vi' => 'vie',
        'sabado' => 'sab', 'sab' => 'sab', 'sa' => 'sab',
        'domingo' => 'dom', 'dom' => 'dom', 'do' => 'dom',
    ];

    /**
     * Normaliza el valor guardado en BD (string JSON, array o null).
     *
     * @return array{texto: string|null, dias: array<string, list<array{0: string, 1: string}>>|null}
     */
    public static function fromStored(mixed $stored): array
    {
        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : ['texto' => $stored];
        }

        if (! is_array($stored)) {
            return ['texto' => null, 'dias' => null];
        }

        $days = isset($stored['dias']) && is_array($stored['dias']) ? self::sanitize($stored['dias']) : null;
        $text = isset($stored['texto']) && is_string($stored['texto']) && trim($stored['texto']) !== '' ? trim($stored['texto']) : null;

        if ($days === null && $text !== null) {
            $days = self::parse($text);
        }

        if ($text === null && $days !== null) {
            $text = self::format($days);
        }

        return ['texto' => $text, 'dias' => $days];
    }

    /**
     * Valida y ordena un arreglo de días capturado en el panel.
     *
     * @param  array<mixed>  $days
     * @return array<string, list<array{0: string, 1: string}>>|null
     */
    public static function sanitize(array $days): ?array
    {
        $clean = [];

        foreach (self::DAYS as $day) {
            $ranges = $days[$day] ?? [];

            if (! is_array($ranges)) {
                continue;
            }

            foreach ($ranges as $range) {
                if (! is_array($range) || count($range) !== 2) {
                    continue;
                }

                $start = self::time((string) ($range[0] ?? ''));
                $end = self::time((string) ($range[1] ?? ''));

                if ($start === null || $end === null || $start === $end) {
                    continue;
                }

                $clean[$day][] = [$start, $end];
            }
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * Interpreta textos como "Lun - Dom, 06:30 - 15:30",
     * "Lun-Vie 9:00-19:00, Sáb 9:00-14:00" o
     * "Lun - Dom, 08:00 - 13:30 y 18:00 - 22:30".
     *
     * @return array<string, list<array{0: string, 1: string}>>|null
     */
    public static function parse(string $text): ?array
    {
        $normalized = self::fold($text);
        $dayPattern = '(?:'.implode('|', array_map('preg_quote', array_keys(self::ALIASES))).')\.?';

        if (preg_match('/\b(diario|todos los dias|lunes a domingo)\b/', $normalized)) {
            $normalized = preg_replace('/\b(diario|todos los dias|lunes a domingo)\b/', 'lun - dom', $normalized);
        }

        // Separa bloques "días + horas" por punto medio, punto y coma, salto
        // de línea o una coma seguida de un día.
        $blocks = preg_split('/\s*(?:·|;|\||\n|,(?=\s*'.$dayPattern.'\b))\s*/u', (string) $normalized) ?: [];
        $result = [];
        $pendingDays = [];

        foreach ($blocks as $block) {
            if (! preg_match('/^(.*?)(\d.*)$/s', $block, $parts)) {
                // "Lun, Mié, Vie 9-14": los días sueltos se acumulan para el
                // siguiente bloque que sí trae horas.
                $pendingDays = [...$pendingDays, ...self::parseDays($block)];

                continue;
            }

            $days = array_values(array_unique([...$pendingDays, ...self::parseDays($parts[1])]));
            $pendingDays = [];

            preg_match_all('/(\d{1,2}(?::\d{2})?)\s*(?:am|pm)?\s*(?:-|–|a)\s*(\d{1,2}(?::\d{2})?)/', $parts[2], $times, PREG_SET_ORDER);

            if ($days === [] || $times === []) {
                continue;
            }

            foreach ($days as $day) {
                foreach ($times as $time) {
                    $start = self::time($time[1]);
                    $end = self::time($time[2]);

                    if ($start !== null && $end !== null && $start !== $end) {
                        $result[$day][] = [$start, $end];
                    }
                }
            }
        }

        if ($result === []) {
            return null;
        }

        $ordered = [];

        foreach (self::DAYS as $day) {
            if (isset($result[$day])) {
                $ordered[$day] = $result[$day];
            }
        }

        return $ordered;
    }

    /**
     * Texto legible agrupando días consecutivos con el mismo horario.
     *
     * @param  array<string, list<array{0: string, 1: string}>>  $days
     */
    public static function format(array $days): ?string
    {
        /** @var list<array{from: string, to: string, hours: string}> $groups */
        $groups = [];

        foreach (self::DAYS as $day) {
            $ranges = $days[$day] ?? [];

            if ($ranges === []) {
                continue;
            }

            $hours = implode(' y ', array_map(fn (array $range): string => "{$range[0]} - {$range[1]}", $ranges));
            $last = count($groups) - 1;
            $previousDay = self::DAYS[array_search($day, self::DAYS, true) - 1] ?? null;

            if ($last >= 0 && $groups[$last]['hours'] === $hours && $groups[$last]['to'] === $previousDay) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'hours' => $hours];
            }
        }

        if ($groups === []) {
            return null;
        }

        return implode(' · ', array_map(function (array $group): string {
            $label = $group['from'] === $group['to']
                ? self::LABELS[$group['from']]
                : self::LABELS[$group['from']].' - '.self::LABELS[$group['to']];

            return "{$label}, {$group['hours']}";
        }, $groups));
    }

    /**
     * @param  array<string, list<array{0: string, 1: string}>>|null  $days
     * @return array{texto: string|null, dias: array<string, list<array{0: string, 1: string}>>|null}
     */
    public static function toStored(?array $days, ?string $fallbackText = null): ?array
    {
        $days = $days !== null ? self::sanitize($days) : null;
        $text = $days !== null ? self::format($days) : (trim((string) $fallbackText) ?: null);

        if ($days === null && $text !== null) {
            $days = self::parse($text);
        }

        return $text === null && $days === null ? null : ['texto' => $text, 'dias' => $days];
    }

    /** @return list<string> */
    private static function parseDays(string $text): array
    {
        $text = trim($text, " \t,:");

        if ($text === '') {
            return [];
        }

        if (preg_match('/^([a-z]+)\.?\s*(?:-|–|a|al)\s*([a-z]+)\.?$/', $text, $range)
            && isset(self::ALIASES[$range[1]], self::ALIASES[$range[2]])) {
            $from = array_search(self::ALIASES[$range[1]], self::DAYS, true);
            $to = array_search(self::ALIASES[$range[2]], self::DAYS, true);
            $days = [];

            for ($i = $from, $steps = 0; $steps < 7; $i = ($i + 1) % 7, $steps++) {
                $days[] = self::DAYS[$i];

                if ($i === $to) {
                    break;
                }
            }

            return $days;
        }

        $days = [];

        foreach (preg_split('/\s*(?:,|y|\s)\s*/', $text) ?: [] as $token) {
            $token = rtrim($token, '.');

            if (isset(self::ALIASES[$token])) {
                $days[] = self::ALIASES[$token];
            }
        }

        return array_values(array_unique($days));
    }

    private static function time(string $value): ?string
    {
        if (! preg_match('/^(\d{1,2})(?::(\d{2}))?$/', trim($value), $match)) {
            return null;
        }

        $hour = (int) $match[1];
        $minute = (int) ($match[2] ?? 0);

        if ($hour === 24 && $minute === 0) {
            return '24:00';
        }

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private static function fold(string $text): string
    {
        $text = mb_strtolower($text);

        return strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'hrs' => '', 'hr' => '', 'h.' => '']);
    }
}
