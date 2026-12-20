// Helpers shared by the catalog list and the product media tab (ported from smm-admin).

/** Copies text; falls back to a hidden textarea where the Clipboard API is not allowed. */
export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        area.remove();

        return ok;
    }
}

async function fetchAsFile(url, index) {
    const response = await fetch(url, { credentials: 'same-origin' });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    const blob = await response.blob();
    const fromUrl = decodeURIComponent(url.split('?')[0].split('/').pop() || '');
    const extension = (blob.type.split('/')[1] || 'jpg').replace('jpeg', 'jpg');
    const name = fromUrl.includes('.') ? fromUrl : `image-${index + 1}.${extension}`;

    return new File([blob], name, { type: blob.type || 'image/jpeg' });
}

/**
 * "В галерею": on iPhone the share sheet offers "Save Image" for all files at once;
 * on a computer the files are downloaded one by one.
 *
 * @returns {Promise<'shared'|'downloaded'|'cancelled'>}
 */
export async function saveImagesToGallery(urls) {
    const files = await Promise.all(urls.map((url, index) => fetchAsFile(url, index)));

    if (!files.length) {
        return 'cancelled';
    }

    if (navigator.canShare && navigator.share && navigator.canShare({ files })) {
        try {
            await navigator.share({ files });

            return 'shared';
        } catch (error) {
            if (error?.name === 'AbortError') {
                return 'cancelled';
            }
        }
    }

    for (const file of files) {
        const href = URL.createObjectURL(file);
        const link = document.createElement('a');
        link.href = href;
        link.download = file.name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(href), 4000);
    }

    return 'downloaded';
}

function parseHex(color) {
    const match = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(String(color || '').trim());

    if (!match) {
        return null;
    }

    let hex = match[1];
    if (hex.length === 3) {
        hex = hex.split('').map((c) => c + c).join('');
    }

    return [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16));
}

function luminance([r, g, b]) {
    const channel = (v) => {
        const c = v / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    };

    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

function mix(rgb, target, amount) {
    const [r, g, b] = rgb.map((v) => Math.round(v + (target - v) * amount));

    return `rgb(${r}, ${g}, ${b})`;
}

/** The shop's colour as a chip: its own background, readable text, a border of the same hue. */
export function shopChipStyle(color) {
    const rgb = parseHex(color) || [17, 24, 39];
    const light = luminance(rgb) > 0.55;

    return {
        backgroundColor: `rgb(${rgb.join(', ')})`,
        color: light ? '#111827' : '#ffffff',
        borderColor: luminance(rgb) > 0.35 ? mix(rgb, 0, 0.55) : mix(rgb, 255, 0.35),
    };
}
