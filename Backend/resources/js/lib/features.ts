import { usePage } from '@inertiajs/react';

type FeatureProps = { features?: { pedidos?: boolean } };

/** Banderas de módulos compartidas por HandleInertiaRequests. */
export function useFeatures(): { pedidos: boolean } {
    const page = usePage<FeatureProps>();

    return { pedidos: Boolean(page.props.features?.pedidos) };
}
