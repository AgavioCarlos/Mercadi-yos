/**
 * Estado "Abierto ahora" a partir del horario estructurado de la sucursal.
 * Se calcula en la zona horaria de la comunidad, no en la del dispositivo.
 */
export type DayKey = 'lun' | 'mar' | 'mie' | 'jue' | 'vie' | 'sab' | 'dom';
export type TimeRange = [string, string];
export type WeekSchedule = Partial<Record<DayKey, TimeRange[]>>;

export type Notice = { texto: string; tipo: 'I' | 'C'; vence_en: string } | null;

export type ScheduleStatus = {
    state: 'open' | 'closing' | 'closed' | 'unknown';
    label: string;
};

export const DAY_KEYS: DayKey[] = ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'];

export const DAY_LABELS: Record<DayKey, string> = {
    lun: 'Lunes',
    mar: 'Martes',
    mie: 'Miércoles',
    jue: 'Jueves',
    vie: 'Viernes',
    sab: 'Sábado',
    dom: 'Domingo',
};

const TIME_ZONE = 'America/Mexico_City';
const WEEKDAY_TO_KEY: Record<string, DayKey> = {
    Mon: 'lun',
    Tue: 'mar',
    Wed: 'mie',
    Thu: 'jue',
    Fri: 'vie',
    Sat: 'sab',
    Sun: 'dom',
};

type Interval = { start: number; end: number; startLabel: string; endLabel: string; day: number };

function minutes(time: string): number {
    const [hours, mins] = time.split(':').map(Number);

    return hours * 60 + (mins || 0);
}

function communityNow(date: Date): { day: number; minute: number } {
    const parts = new Intl.DateTimeFormat('en-US', {
        timeZone: TIME_ZONE,
        weekday: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(date);
    const get = (type: string) => parts.find((part) => part.type === type)?.value ?? '';
    const dayKey = WEEKDAY_TO_KEY[get('weekday')] ?? 'lun';

    return {
        day: DAY_KEYS.indexOf(dayKey),
        minute: Number(get('hour')) * 60 + Number(get('minute')),
    };
}

function display(time: string): string {
    return time === '24:00' ? '00:00' : time;
}

/**
 * Convierte el horario a intervalos absolutos de la semana (minutos desde el
 * lunes 00:00), resolviendo los rangos que cruzan la medianoche.
 */
function weekIntervals(schedule: WeekSchedule): Interval[] {
    const intervals: Interval[] = [];

    DAY_KEYS.forEach((key, day) => {
        (schedule[key] ?? []).forEach(([from, to]) => {
            const start = day * 1440 + minutes(from);
            let end = day * 1440 + minutes(to);

            if (end <= start) {
                end += 1440;
            }

            intervals.push({ start, end, startLabel: display(from), endLabel: display(to), day });
        });
    });

    return intervals;
}

export function scheduleStatus(schedule: WeekSchedule | null | undefined, notice?: Notice, now: Date = new Date()): ScheduleStatus {
    if (notice?.tipo === 'C') {
        return { state: 'closed', label: 'Cerrado hoy' };
    }

    if (!schedule || Object.keys(schedule).length === 0) {
        return { state: 'unknown', label: 'Horario no informado' };
    }

    const { day, minute } = communityNow(now);
    const current = day * 1440 + minute;
    const week = 7 * 1440;
    const intervals = weekIntervals(schedule);

    // Un rango del domingo que pasa de medianoche cubre el lunes temprano.
    const openInterval = intervals.find((interval) =>
        [current, current + week].some((value) => value >= interval.start && value < interval.end),
    );

    if (openInterval) {
        const end = openInterval.end > current ? openInterval.end : openInterval.end - week;
        const remaining = end - current;

        return remaining <= 30
            ? { state: 'closing', label: `Cierra pronto · ${openInterval.endLabel}` }
            : { state: 'open', label: `Abierto · cierra ${openInterval.endLabel}` };
    }

    const next = intervals
        .map((interval) => ({ ...interval, delta: (interval.start - current + week) % week }))
        .sort((a, b) => a.delta - b.delta)[0];

    if (!next) {
        return { state: 'unknown', label: 'Horario no informado' };
    }

    const daysAhead = Math.floor((minute + next.delta) / 1440);
    const when = daysAhead === 0 ? 'hoy' : daysAhead === 1 ? 'mañana' : `el ${DAY_LABELS[DAY_KEYS[next.day]].toLowerCase()}`;

    return { state: 'closed', label: `Cerrado · abre ${when} ${next.startLabel}` };
}
