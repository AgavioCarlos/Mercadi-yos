export type GuideEntry = {
    id: number;
    tipo: string;
    slug: string;
    titulo: string;
    resumen: string | null;
    contenido?: string | null;
    imagen_url?: string | null;
    direccion: string | null;
    latitud?: string | number | null;
    longitud?: string | number | null;
    telefono?: string | null;
    whatsapp?: string | null;
    fecha_inicio: string | null;
    fecha_fin?: string | null;
    vence_en?: string | null;
    fuente?: string | null;
    fuente_url?: string | null;
    verificado_en?: string | null;
};

export type CurrentWeather = {
    temp: number;
    feelsLike: number;
    tempMin: number;
    tempMax: number;
    humidity: number;
    windKmh: number;
    pop: number | null;
    description: string;
    conditionCode: number;
    icon: string;
    isDay: boolean;
};

export type DailyForecast = {
    date: string;
    tempMin: number;
    tempMax: number;
    humidity: number;
    windKmh: number;
    pop: number;
    description: string;
    conditionCode: number;
    icon: string;
};

export type WeatherReport = {
    status: 'ok' | 'unconfigured' | 'unavailable';
    location: string;
    updatedAt: string | null;
    source: string;
    current: CurrentWeather | null;
    daily: DailyForecast[];
};
