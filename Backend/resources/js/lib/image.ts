/**
 * Reduce una foto antes de subirla (lado mayor ≤ maxSize, WebP o JPEG).
 * Mantiene bajo el costo de almacenamiento y acelera la carga con datos
 * móviles. Si el navegador no puede procesarla, devuelve el archivo original.
 */
export async function compressImage(file: File, maxSize = 1200, quality = 0.8): Promise<File> {
    if (!file.type.startsWith('image/') || file.type === 'image/gif' || file.type === 'image/svg+xml') {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
        const width = Math.round(bitmap.width * scale);
        const height = Math.round(bitmap.height * scale);
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');

        if (!context) {
            return file;
        }

        context.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const toBlob = (type: string) => new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, type, quality));
        const webp = await toBlob('image/webp');
        const output = webp && webp.type === 'image/webp' ? webp : await toBlob('image/jpeg');

        if (!output || output.size >= file.size) {
            return file;
        }

        const extension = output.type === 'image/webp' ? 'webp' : 'jpg';
        const name = file.name.replace(/\.[^.]+$/, '') || 'foto';

        return new File([output], `${name}.${extension}`, { type: output.type });
    } catch {
        return file;
    }
}
