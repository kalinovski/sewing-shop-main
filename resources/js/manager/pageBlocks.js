// Page builder: block types as the editor knows them. The server (App\Support\PageBlocks)
// cleans whatever is saved, so these defaults only need to match it.

export const PADDINGS = [
    { value: 'none', label: 'Нет' },
    { value: 'sm', label: 'S' },
    { value: 'md', label: 'M' },
    { value: 'lg', label: 'L' },
    { value: 'xl', label: 'XL' },
];

export const BLOCK_TYPES = {
    container: {
        label: 'Контейнер',
        hint: '1–4 ячейки в ряд, в каждой по блоку',
        icon: 'columns',
        defaults: () => ({ columns: 2, gap: 'md', valign: 'start', padding: 'md', background: 'none' }),
    },
    text: {
        label: 'Текст',
        hint: 'Заголовок и текст',
        icon: 'type',
        defaults: () => ({ eyebrow: '', heading: '', level: 'h2', text: '', heading_align: 'left', text_align: 'left', buttons: [], padding: 'md' }),
    },
    image: {
        label: 'Изображение',
        hint: 'Фото с подгонкой и ссылкой',
        icon: 'image',
        defaults: () => ({ media_id: null, alt: '', fit: 'cover', align: 'center', height: 'md', width: 'full', link: '', rounded: true, padding: 'md' }),
    },
    contact_form: {
        label: 'Контактная форма',
        hint: 'Имя, email, тема, сообщение',
        icon: 'form',
        defaults: () => ({ heading: '', text: '', padding: 'md' }),
    },
    map: {
        label: 'Карта',
        hint: 'Адрес на Google Maps',
        icon: 'map',
        defaults: () => ({ address: '', zoom: 14, height: 'md', padding: 'md' }),
    },
    video: {
        label: 'Видео YouTube',
        hint: 'Одно или несколько видео',
        icon: 'play',
        defaults: () => ({ heading: '', urls: [], per_row: 2, padding: 'md' }),
    },
    social: {
        label: 'Соцсети',
        hint: 'Ссылки из настроек',
        icon: 'share',
        defaults: () => ({ heading: 'Follow along', padding: 'md' }),
    },
    contact_info: {
        label: 'Контакты',
        hint: 'Email, телефон, адрес из настроек',
        icon: 'contact',
        defaults: () => ({ heading: '', show_email: true, show_phone: true, show_address: true, show_hours: true, show_social: false, padding: 'md' }),
    },
};

/** Types that can go into a container cell (everything but another container). */
export const CELL_TYPES = Object.keys(BLOCK_TYPES).filter((type) => type !== 'container');

export function blockId() {
    return `b${Math.random().toString(36).slice(2, 12)}`;
}

export function newBlock(type) {
    const block = { id: blockId(), type, settings: BLOCK_TYPES[type].defaults() };
    if (type === 'container') block.cells = Array.from({ length: block.settings.columns }, () => null);

    return block;
}

/** Deep copy with fresh ids (for "duplicate"). */
export function cloneBlock(block) {
    const copy = JSON.parse(JSON.stringify(block));
    copy.id = blockId();
    if (copy.cells) copy.cells = copy.cells.map((cell) => (cell ? { ...cell, id: blockId() } : null));

    return copy;
}

/** Container cells follow the column count: extra cells are kept aside, not lost, until saved. */
export function resizeCells(block) {
    const cells = block.cells || [];
    const columns = block.settings.columns;
    block.cells = Array.from({ length: columns }, (_, i) => cells[i] ?? null);
}

/** One line under the block in the sidebar. */
export function blockSummary(block, contacts = null) {
    const s = block.settings || {};
    switch (block.type) {
        case 'container': return `${s.columns} ${s.columns === 1 ? 'ячейка' : s.columns < 5 ? 'ячейки' : 'ячеек'}`;
        case 'text': return s.heading || (s.text || '').slice(0, 60) || 'пусто';
        case 'image': return s.media_id ? (s.alt || 'фото выбрано') : 'фото не выбрано';
        case 'contact_form': return s.heading || 'форма';
        case 'map': return s.address || contacts?.address || 'адрес не задан';
        case 'video': return s.urls?.length ? `${s.urls.length} видео` : 'нет видео';
        case 'social': return s.heading || 'соцсети';
        case 'contact_info': return s.heading || 'из настроек';
        default: return '';
    }
}

/** YouTube id from a link, same rules as the server. */
export function youtubeId(url) {
    const value = String(url || '').trim();
    if (/^[A-Za-z0-9_-]{11}$/.test(value)) return value;
    const match = value.match(/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i);

    return match ? match[1] : null;
}
