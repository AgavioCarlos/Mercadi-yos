import { DAY_KEYS, DAY_LABELS } from '../lib/schedule';
import type { DayKey, TimeRange, WeekSchedule } from '../lib/schedule';
import Icon from './ui/Icon';

type Props = {
    value: WeekSchedule;
    onChange: (value: WeekSchedule) => void;
    error?: string;
};

const DEFAULT_RANGE: TimeRange = ['09:00', '18:00'];

/**
 * Horario semanal por día: abierto/cerrado y hasta dos turnos.
 * Un turno cuya hora de cierre es menor que la de apertura cruza la
 * medianoche (por ejemplo 18:00 – 02:00).
 */
export default function ScheduleEditor({ value, onChange, error }: Props) {
    const update = (day: DayKey, ranges: TimeRange[]) => {
        const next: WeekSchedule = { ...value };

        if (ranges.length === 0) {
            delete next[day];
        } else {
            next[day] = ranges;
        }

        onChange(next);
    };

    const copyToAll = (day: DayKey) => {
        const ranges = value[day] ?? [];
        const next: WeekSchedule = {};

        DAY_KEYS.forEach((key) => {
            if (ranges.length > 0) {
                next[key] = ranges.map((range) => [...range] as TimeRange);
            }
        });

        onChange(next);
    };

    return (
        <fieldset className="schedule-editor">
            <legend>Horario por día</legend>
            {DAY_KEYS.map((day) => {
                const ranges = value[day] ?? [];
                const open = ranges.length > 0;

                return (
                    <div key={day} className={`schedule-row ${open ? '' : 'is-closed'}`}>
                        <label className="toggle-row schedule-day">
                            <input
                                type="checkbox"
                                className="switch"
                                checked={open}
                                onChange={(event) => update(day, event.target.checked ? [[...(value.lun?.[0] ?? DEFAULT_RANGE)] as TimeRange] : [])}
                            />
                            <span>{DAY_LABELS[day]}</span>
                        </label>
                        {open ? (
                            <div className="schedule-ranges">
                                {ranges.map((range, index) => (
                                    <div key={index} className="schedule-range">
                                        <input
                                            type="time"
                                            aria-label={`${DAY_LABELS[day]}: abre`}
                                            value={range[0]}
                                            onChange={(event) => update(day, ranges.map((item, i) => (i === index ? [event.target.value, item[1]] : item)))}
                                        />
                                        <span aria-hidden="true">–</span>
                                        <input
                                            type="time"
                                            aria-label={`${DAY_LABELS[day]}: cierra`}
                                            value={range[1]}
                                            onChange={(event) => update(day, ranges.map((item, i) => (i === index ? [item[0], event.target.value] : item)))}
                                        />
                                        {index > 0 ? (
                                            <button type="button" className="icon-button" aria-label="Quitar turno" onClick={() => update(day, ranges.filter((_, i) => i !== index))}>
                                                <Icon name="close" size={16} />
                                            </button>
                                        ) : null}
                                    </div>
                                ))}
                                <div className="schedule-actions">
                                    {ranges.length < 2 ? (
                                        <button type="button" className="link-button" onClick={() => update(day, [...ranges, ['17:00', '21:00']])}>
                                            + Segundo turno
                                        </button>
                                    ) : null}
                                    <button type="button" className="link-button" onClick={() => copyToAll(day)}>
                                        Usar en todos los días
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <span className="schedule-closed">Cerrado</span>
                        )}
                    </div>
                );
            })}
            {error ? <small className="field-error">{error}</small> : null}
        </fieldset>
    );
}
