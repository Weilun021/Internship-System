/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */
export const clamp = (value, minimum, maximum) => Math.min(maximum, Math.max(minimum, value));

export function cropGeometry(imageWidth, imageHeight, previewSize, zoom, offsetX, offsetY) {
    const scale = Math.max(previewSize / imageWidth, previewSize / imageHeight) * clamp(zoom, 1, 3);
    const width = imageWidth * scale;
    const height = imageHeight * scale;
    const x = clamp(offsetX, -(width - previewSize) / 2, (width - previewSize) / 2);
    const y = clamp(offsetY, -(height - previewSize) / 2, (height - previewSize) / 2);
    const sourceSize = previewSize / scale;

    return {
        offsetX: x,
        offsetY: y,
        drawX: (previewSize - width) / 2 + x,
        drawY: (previewSize - height) / 2 + y,
        width,
        height,
        sourceX: (imageWidth - sourceSize) / 2 - x / scale,
        sourceY: (imageHeight - sourceSize) / 2 - y / scale,
        sourceSize,
    };
}
