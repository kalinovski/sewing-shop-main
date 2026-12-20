<template>
    <svg
        :class="sizeClass"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="stroke"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <template v-for="(shape, index) in shapes" :key="index">
            <path v-if="typeof shape === 'string'" :d="shape" />
            <circle v-else-if="shape.r" :cx="shape.cx" :cy="shape.cy" :r="shape.r" />
            <rect v-else :x="shape.x" :y="shape.y" :width="shape.w" :height="shape.h" :rx="shape.rx ?? 1" />
        </template>
    </svg>
</template>

<script setup>
/**
 * Thin line icons for the admin (Lucide-style outlines in currentColor).
 * Do not use emoji or Unicode pictographs as icons: Windows draws some of them in colour.
 */
import { computed } from 'vue';

const ICONS = {
    dashboard: [{ x: 3, y: 3, w: 7, h: 9 }, { x: 14, y: 3, w: 7, h: 5 }, { x: 14, y: 12, w: 7, h: 9 }, { x: 3, y: 16, w: 7, h: 5 }],
    bag: ['M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z', 'M3 6h18', 'M16 10a4 4 0 0 1-8 0'],
    chart: ['M3 3v18h18', 'M18 17V9', 'M13 17V5', 'M8 17v-3'],
    trend: ['M22 7 13.5 15.5 8.5 10.5 2 17', 'M16 7h6v6'],
    checklist: ['m3 17 2 2 4-4', 'm3 7 2 2 4-4', 'M13 6h8', 'M13 12h8', 'M13 18h8'],
    store: ['M3 9.5 4.5 4h15L21 9.5', 'M3 9.5a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0', 'M5 12.5V20h14v-7.5', 'M10 20v-4h4v4'],
    layers: ['m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z', 'm22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65', 'm22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65'],
    pen: ['M12 20h9', 'M16.38 3.62a1 1 0 0 1 3 3L7.37 18.64a2 2 0 0 1-.86.5l-2.87.84a.5.5 0 0 1-.62-.62l.84-2.87a2 2 0 0 1 .5-.86z'],
    page: ['M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z', 'M14 2v4a2 2 0 0 0 2 2h4', 'M16 13H8', 'M16 17H8', 'M10 9H8'],
    help: [{ cx: 12, cy: 12, r: 10 }, 'M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3', 'M12 17h.01'],
    gift: [{ x: 3, y: 8, w: 18, h: 4 }, 'M12 8v13', 'M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7', 'M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5'],
    inbox: ['M22 12h-6l-2 3h-4l-2-3H2', 'M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z'],
    mail: [{ x: 2, y: 4, w: 20, h: 16, rx: 2 }, 'm22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7'],
    search: [{ cx: 11, cy: 11, r: 8 }, 'm21 21-4.3-4.3'],
    scale: ['m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z', 'm2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z', 'M7 21h10', 'M12 3v18', 'M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2'],
    settings: [{ cx: 12, cy: 12, r: 3 }, 'M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z'],
    user: ['M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2', { cx: 12, cy: 7, r: 4 }],
    chevron: ['m9 18 6-6-6-6'],
    'chevron-down': ['m6 9 6 6 6-6'],
    users: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', { cx: 9, cy: 7, r: 4 }, 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    pulse: ['M22 12h-4l-3 9L9 3l-3 9H2'],
    cart: [{ cx: 8, cy: 21, r: 1 }, { cx: 19, cy: 21, r: 1 }, 'M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12'],
    image: [{ x: 3, y: 3, w: 18, h: 18, rx: 2 }, { cx: 9, cy: 9, r: 2 }, 'm21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21'],
    grid: [{ x: 3, y: 3, w: 7, h: 7 }, { x: 14, y: 3, w: 7, h: 7 }, { x: 14, y: 14, w: 7, h: 7 }, { x: 3, y: 14, w: 7, h: 7 }],
    library: ['m16 6 4 14', 'M12 6v14', 'M8 8v12', 'M4 4v16'],
    copy: [{ x: 8, y: 8, w: 14, h: 14, rx: 2 }, 'M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2'],
    check: ['M20 6 9 17l-5-5'],
    columns: [{ x: 3, y: 4, w: 18, h: 16, rx: 2 }, 'M9 4v16', 'M15 4v16'],
    type: ['M4 7V5h16v2', 'M9 19h6', 'M12 5v14'],
    form: [{ x: 3, y: 4, w: 18, h: 16, rx: 2 }, 'M7 9h10', 'M7 13h10', 'M7 17h5'],
    map: ['M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0', { cx: 12, cy: 10, r: 3 }],
    play: [{ x: 2, y: 5, w: 20, h: 14, rx: 3 }, 'm10 9 5 3-5 3z'],
    share: [{ cx: 18, cy: 5, r: 3 }, { cx: 6, cy: 12, r: 3 }, { cx: 18, cy: 19, r: 3 }, 'm8.59 13.51 6.83 3.98', 'm15.41 6.51-6.82 3.98'],
    contact: [{ x: 3, y: 4, w: 18, h: 16, rx: 2 }, { cx: 9, cy: 10, r: 2 }, 'M15 9h3', 'M15 13h3', 'M6 16a3 3 0 0 1 6 0'],
    plus: ['M12 5v14', 'M5 12h14'],
    trash: ['M3 6h18', 'M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6', 'M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'],
    duplicate: [{ x: 8, y: 8, w: 13, h: 13, rx: 2 }, 'M4 16V5a1 1 0 0 1 1-1h11'],
    grip: [{ cx: 9, cy: 6, r: 1 }, { cx: 15, cy: 6, r: 1 }, { cx: 9, cy: 12, r: 1 }, { cx: 15, cy: 12, r: 1 }, { cx: 9, cy: 18, r: 1 }, { cx: 15, cy: 18, r: 1 }],
    monitor: [{ x: 2, y: 3, w: 20, h: 14, rx: 2 }, 'M8 21h8', 'M12 17v4'],
    phone: [{ x: 6, y: 2, w: 12, h: 20, rx: 2 }, 'M11 18h2'],
    external: ['M15 3h6v6', 'M10 14 21 3', 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'],
    close: ['M18 6 6 18', 'M6 6l12 12'],
    up: ['m18 15-6-6-6 6'],
    down: ['m6 9 6 6 6-6'],
    'align-left': ['M21 6H3', 'M15 12H3', 'M17 18H3'],
    'align-center': ['M21 6H3', 'M17 12H7', 'M19 18H5'],
    'align-right': ['M21 6H3', 'M21 12H9', 'M21 18H7'],
    'align-justify': ['M3 6h18', 'M3 12h18', 'M3 18h18'],
    upload: ['M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4', 'm17 8-5-5-5 5', 'M12 3v12'],
};

const props = defineProps({
    name: { type: String, required: true },
    size: { type: String, default: 'h-[18px] w-[18px]' },
    stroke: { type: [Number, String], default: 1.75 },
});

const shapes = computed(() => ICONS[props.name] || []);
const sizeClass = computed(() => `shrink-0 ${props.size}`);
</script>
