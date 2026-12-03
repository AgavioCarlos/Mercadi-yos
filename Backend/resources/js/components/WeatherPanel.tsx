import { useState } from 'react';
import Icon from '@/components/ui/Icon';
import type { WeatherReport } from '@/types/guide';

type Props = {
    weather: WeatherReport;
};

type GlyphKind =
    | 'clear-day'
    | 'clear-night'
    | 'partly-cloudy'
    | 'cloudy'
    | 'rain'
    | 'storm'
    | 'snow'
    | 'mist';

function resolveGlyph(conditionCode: number, isDay: boolean): GlyphKind {
    if (conditionCode >= 200 && conditionCode < 300) {
        return 'storm';
    }

    if (conditionCode >= 300 && conditionCode < 600) {
        return 'rain';
    }

    if (conditionCode >= 600 && conditionCode < 700) {
        return 'snow';
    }

    if (conditionCode >= 700 && conditionCode < 800) {
        return 'mist';
    }

    if (conditionCode === 800) {
        return isDay ? 'clear-day' : 'clear-night';
    }

    if (conditionCode === 801 || conditionCode === 802) {
        return isDay ? 'partly-cloudy' : 'cloudy';
    }

    return 'cloudy';
}

function WeatherGlyph({
    conditionCode,
    isDay = true,
    size = 44,
}: {
    conditionCode: number;
    isDay?: boolean;
    size?: number;
}) {
    const kind = resolveGlyph(conditionCode, isDay);

    return (
        <svg
            viewBox="0 0 48 48"
            width={size}
            height={size}
            fill="none"
            aria-hidden="true"
            focusable="false"
            className={`weather-glyph weather-glyph--${kind}`}
        >
            {kind === 'clear-day' ? (
                <>
                    <circle
                        cx="24"
                        cy="24"
                        r="10"
                        className="weather-glyph-sun"
                    />
                    <path
                        d="M24 6v4M24 38v4M6 24h4M38 24h4M11.3 11.3l2.8 2.8M33.9 33.9l2.8 2.8M36.7 11.3l-2.8 2.8M14.1 33.9l-2.8 2.8"
                        stroke="currentColor"
                        strokeWidth="2.4"
                        strokeLinecap="round"
                    />
                </>
            ) : null}

            {kind === 'clear-night' ? (
                <path
                    d="M30.5 10.5a13.5 13.5 0 1 0 7 25.1A11.5 11.5 0 0 1 30.5 10.5Z"
                    className="weather-glyph-moon"
                    stroke="currentColor"
                    strokeWidth="2.2"
                    strokeLinejoin="round"
                />
            ) : null}

            {kind === 'partly-cloudy' ? (
                <>
                    <circle
                        cx="18"
                        cy="18"
                        r="7.5"
                        className="weather-glyph-sun"
                    />
                    <path
                        d="M18 6.5v3M8.5 18h-3M11.3 11.3 9.2 9.2M24.7 11.3l2.1-2.1"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinecap="round"
                    />
                    <path
                        d="M17 36h17.5a6.5 6.5 0 0 0 .7-13 9 9 0 0 0-17.4-2.2A6 6 0 0 0 17 36Z"
                        className="weather-glyph-cloud"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    />
                </>
            ) : null}

            {kind === 'cloudy' ? (
                <path
                    d="M14.5 35h20a7 7 0 0 0 .8-14 10 10 0 0 0-19.3-2.5A6.5 6.5 0 0 0 14.5 35Z"
                    className="weather-glyph-cloud"
                    stroke="currentColor"
                    strokeWidth="2.2"
                    strokeLinejoin="round"
                />
            ) : null}

            {kind === 'rain' ? (
                <>
                    <path
                        d="M14.5 30h20a6.5 6.5 0 0 0 .7-13 9.5 9.5 0 0 0-18.4-2.4A6 6 0 0 0 14.5 30Z"
                        className="weather-glyph-cloud"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M17 34.5 15 40M24.5 34.5 22.5 40M32 34.5 30 40"
                        className="weather-glyph-rain"
                        stroke="currentColor"
                        strokeWidth="2.3"
                        strokeLinecap="round"
                    />
                </>
            ) : null}

            {kind === 'storm' ? (
                <>
                    <path
                        d="M14.5 29h20a6.5 6.5 0 0 0 .7-13 9.5 9.5 0 0 0-18.4-2.4A6 6 0 0 0 14.5 29Z"
                        className="weather-glyph-cloud"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M25 30 20.5 36.5h5L23 43"
                        className="weather-glyph-bolt"
                        stroke="currentColor"
                        strokeWidth="2.4"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                </>
            ) : null}

            {kind === 'snow' ? (
                <>
                    <path
                        d="M14.5 30h20a6.5 6.5 0 0 0 .7-13 9.5 9.5 0 0 0-18.4-2.4A6 6 0 0 0 14.5 30Z"
                        className="weather-glyph-cloud"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M17 36h.02M24 38h.02M31 36h.02"
                        stroke="currentColor"
                        strokeWidth="3.4"
                        strokeLinecap="round"
                    />
                </>
            ) : null}

            {kind === 'mist' ? (
                <path
                    d="M10 18h28M8 24h26M12 30h28M10 36h22"
                    stroke="currentColor"
                    strokeWidth="2.4"
                    strokeLinecap="round"
                />
            ) : null}
        </svg>
    );
}

function formatDayHeading(
    dateIso: string,
    index: number,
): {
    dayLabel: string;
    dateLabel: string;
} {
    const parts = dateIso.split('-').map(Number);

    if (parts.length !== 3 || parts.some((n) => Number.isNaN(n))) {
        return { dayLabel: dateIso, dateLabel: '' };
    }

    const localDate = new Date(parts[0], parts[1] - 1, parts[2], 12, 0, 0);
    const shortDate = new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
    })
        .format(localDate)
        .replace('.', '');

    if (index === 0) {
        return { dayLabel: 'Mañana', dateLabel: shortDate };
    }

    const rawWeekday = new Intl.DateTimeFormat('es-MX', {
        weekday: 'long',
    }).format(localDate);
    const capitalizedWeekday =
        rawWeekday.charAt(0).toUpperCase() + rawWeekday.slice(1);

    return { dayLabel: capitalizedWeekday, dateLabel: shortDate };
}

function formatUpdatedTime(iso: string | null): string | null {
    if (!iso) {
        return null;
    }

    const parsed = new Date(iso);

    if (Number.isNaN(parsed.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
}

export default function WeatherPanel({ weather }: Props) {
    const [showMoreDays, setShowMoreDays] = useState(false);

    if (weather.status !== 'ok' || !weather.current) {
        return (
            <section
                className="weather-panel weather-panel--empty"
                aria-label="Clima en la comunidad"
            >
                <div className="weather-empty-row">
                    <div>
                        <p className="eyebrow weather-eyebrow">
                            Clima · {weather.location}
                        </p>
                        <p className="weather-empty-text">
                            {weather.status === 'unconfigured'
                                ? 'Pronóstico del clima pendiente de configurar con OpenWeather.'
                                : 'No fue posible actualizar el pronóstico del clima en este momento.'}
                        </p>
                    </div>
                </div>
            </section>
        );
    }

    const { current, daily } = weather;
    const initialDaysCount = 3;
    const hasExtraDays = daily.length > initialDaysCount;
    const visibleDays = showMoreDays ? daily : daily.slice(0, initialDaysCount);
    const updatedLabel = formatUpdatedTime(weather.updatedAt);

    return (
        <section
            className="weather-panel"
            aria-labelledby="weather-panel-heading"
        >
            <div className="weather-layout">
                <div className="weather-current">
                    <div className="weather-current-top">
                        <div>
                            <p className="eyebrow weather-eyebrow">
                                Clima ahora · {weather.location}
                            </p>
                            <div className="weather-temp-row">
                                <WeatherGlyph
                                    conditionCode={current.conditionCode}
                                    isDay={current.isDay}
                                    size={54}
                                />
                                <span className="weather-temp-value">
                                    {current.temp}°C
                                </span>
                            </div>
                        </div>
                    </div>

                    <h2
                        id="weather-panel-heading"
                        className="weather-description"
                    >
                        {current.description}
                    </h2>
                    <p className="weather-range">
                        Máx. {current.tempMax}° · Mín. {current.tempMin}° ·
                        Sensación {current.feelsLike}°C
                    </p>

                    <dl className="weather-metrics">
                        <div>
                            <dt>Humedad</dt>
                            <dd>{current.humidity}%</dd>
                        </div>
                        <div>
                            <dt>Viento</dt>
                            <dd>{current.windKmh} km/h</dd>
                        </div>
                        {current.pop !== null ? (
                            <div>
                                <dt>Prob. lluvia</dt>
                                <dd>{current.pop}%</dd>
                            </div>
                        ) : null}
                    </dl>

                    <p className="weather-source">
                        Fuente: {weather.source}
                        {updatedLabel ? ` · Actualizado ${updatedLabel}` : ''}
                    </p>
                </div>

                {daily.length > 0 ? (
                    <div className="weather-forecast">
                        <div className="weather-forecast-header">
                            <h3>
                                {showMoreDays
                                    ? `Próximos ${daily.length} días`
                                    : `Próximos ${Math.min(initialDaysCount, daily.length)} días`}
                            </h3>
                            {hasExtraDays ? (
                                <button
                                    type="button"
                                    className="weather-toggle-btn"
                                    aria-expanded={showMoreDays}
                                    aria-controls="weather-days-list"
                                    onClick={() =>
                                        setShowMoreDays((prev) => !prev)
                                    }
                                >
                                    <span>
                                        {showMoreDays
                                            ? 'Ver menos días'
                                            : `Ver más días (${daily.length})`}
                                    </span>
                                    <Icon
                                        name="chevron"
                                        size={16}
                                        className={`weather-toggle-chevron ${showMoreDays ? 'is-open' : ''}`}
                                    />
                                </button>
                            ) : null}
                        </div>

                        <ul
                            id="weather-days-list"
                            className={`weather-days-grid ${showMoreDays ? 'is-expanded' : ''}`}
                        >
                            {visibleDays.map((day, index) => {
                                const { dayLabel, dateLabel } =
                                    formatDayHeading(day.date, index);

                                return (
                                    <li
                                        key={day.date}
                                        className="weather-day-card"
                                    >
                                        <div className="weather-day-head">
                                            <div>
                                                <strong className="weather-day-name">
                                                    {dayLabel}
                                                </strong>
                                                {dateLabel ? (
                                                    <span className="weather-day-date">
                                                        {dateLabel}
                                                    </span>
                                                ) : null}
                                            </div>
                                            <WeatherGlyph
                                                conditionCode={
                                                    day.conditionCode
                                                }
                                                isDay
                                                size={34}
                                            />
                                        </div>

                                        <p className="weather-day-desc">
                                            {day.description}
                                        </p>

                                        <div className="weather-day-footer">
                                            <span className="weather-day-temps">
                                                <strong>{day.tempMax}°</strong>
                                                <span> / {day.tempMin}°</span>
                                            </span>
                                            {day.pop > 0 ? (
                                                <span
                                                    className="weather-day-pop"
                                                    title="Probabilidad de lluvia"
                                                >
                                                    Lluvia {day.pop}%
                                                </span>
                                            ) : null}
                                        </div>

                                        {showMoreDays ? (
                                            <div className="weather-day-extra">
                                                <span>
                                                    Humedad {day.humidity}%
                                                </span>
                                                <span>·</span>
                                                <span>
                                                    Viento {day.windKmh} km/h
                                                </span>
                                            </div>
                                        ) : null}
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ) : null}
            </div>
        </section>
    );
}
