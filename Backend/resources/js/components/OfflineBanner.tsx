import { useEffect, useState } from 'react';
import Icon from './ui/Icon';

/** Franja superior que avisa cuando el dispositivo pierde la conexión. */
export default function OfflineBanner() {
    const [offline, setOffline] = useState(
        typeof navigator !== 'undefined' ? !navigator.onLine : false,
    );

    useEffect(() => {
        const update = () => setOffline(!navigator.onLine);
        window.addEventListener('online', update);
        window.addEventListener('offline', update);

        return () => {
            window.removeEventListener('online', update);
            window.removeEventListener('offline', update);
        };
    }, []);

    if (!offline) {
        return null;
    }

    return (
        <div className="offline-banner" role="status">
            <Icon name="offline" size={16} />
            <span>Sin conexión · verás lo último que se guardó</span>
        </div>
    );
}
