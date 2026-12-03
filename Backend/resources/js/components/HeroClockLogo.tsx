import type { CSSProperties, PointerEvent } from 'react';
import { useRef } from 'react';
import logo from '../../../public/logo-transparente.png';

const HOUR_TICKS = Array.from({ length: 12 }, (_, index) => index * 30);

export default function HeroClockLogo() {
    const stageRef = useRef<HTMLDivElement>(null);

    const handlePointerMove = (event: PointerEvent<HTMLDivElement>) => {
        const element = stageRef.current;

        if (!element) {
            return;
        }

        const rect = element.getBoundingClientRect();
        const x = (event.clientX - rect.left) / rect.width - 0.5;
        const y = (event.clientY - rect.top) / rect.height - 0.5;

        element.style.setProperty('--parallax-x', x.toFixed(3));
        element.style.setProperty('--parallax-y', y.toFixed(3));
    };

    const handlePointerLeave = () => {
        const element = stageRef.current;

        if (!element) {
            return;
        }

        element.style.setProperty('--parallax-x', '0');
        element.style.setProperty('--parallax-y', '0');
    };

    const sheenStyle: CSSProperties = {
        maskImage: `url(${logo})`,
        WebkitMaskImage: `url(${logo})`,
    };

    return (
        <div
            ref={stageRef}
            className="hero-logo-stage"
            onPointerMove={handlePointerMove}
            onPointerLeave={handlePointerLeave}
        >
            <div className="hero-logo-halo" aria-hidden="true" />

            <div className="hero-logo-clockwork" aria-hidden="true">
                <span className="hero-logo-chime hero-logo-chime-primary" />
                <span className="hero-logo-chime hero-logo-chime-secondary" />
                <svg
                    className="hero-logo-dial-ring"
                    viewBox="0 0 200 200"
                    fill="none"
                >
                    <circle
                        cx="100"
                        cy="100"
                        r="86"
                        stroke="currentColor"
                        strokeWidth="1"
                        strokeDasharray="3 7"
                        opacity="0.45"
                    />
                    <circle
                        cx="100"
                        cy="100"
                        r="70"
                        stroke="currentColor"
                        strokeWidth="1"
                        opacity="0.24"
                    />
                    {HOUR_TICKS.map((angle) => (
                        <line
                            key={angle}
                            x1="100"
                            y1="10"
                            x2="100"
                            y2="18"
                            stroke="currentColor"
                            strokeWidth="1.6"
                            strokeLinecap="round"
                            opacity="0.55"
                            transform={`rotate(${angle} 100 100)`}
                        />
                    ))}
                </svg>
            </div>

            <div className="hero-logo-shadow" aria-hidden="true" />

            <div className="hero-logo-figure">
                <img
                    src={logo}
                    alt="Reloj emblemático de Plan de Arroyos, símbolo de Mercadi-yos"
                    className="hero-logo"
                    decoding="async"
                />
                <div
                    className="hero-logo-sheen"
                    style={sheenStyle}
                    aria-hidden="true"
                />
            </div>
        </div>
    );
}
