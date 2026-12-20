<template>
    <!-- Our own viewer (pdf.js), dressed like the browser's: only pages and zoom, no sideways scroll at 100%.
         The browser's viewer cannot be trimmed to a few controls, and in a narrow frame it scrolls sideways. -->
    <div class="overflow-hidden rounded-xl bg-[#525659]">
        <div class="flex items-center gap-1 bg-[#323639] px-3 py-1.5 text-sm text-gray-100">
            <button type="button" class="pdf-btn" title="Предыдущая страница" :disabled="!ready || current <= 1" @click="goTo(current - 1)">‹</button>
            <input
                v-model="pageInput"
                type="text"
                inputmode="numeric"
                class="w-8 rounded bg-[#191b1c] px-1 py-0.5 text-center text-sm text-white outline-none focus:ring-1 focus:ring-white/40"
                :disabled="!ready"
                aria-label="Номер страницы"
                @keydown.enter.prevent="goTo(pageInput)"
                @blur="pageInput = String(current)"
            >
            <span class="px-1 text-gray-300">/ {{ pages.length || '–' }}</span>
            <button type="button" class="pdf-btn" title="Следующая страница" :disabled="!ready || current >= pages.length" @click="goTo(current + 1)">›</button>

            <span class="mx-2 h-5 w-px bg-white/20"></span>

            <button type="button" class="pdf-btn" title="Уменьшить" :disabled="!ready || zoom <= ZOOMS[0]" @click="step(-1)">−</button>
            <button
                type="button"
                class="min-w-[3.25rem] rounded bg-[#191b1c] px-1.5 py-0.5 text-center text-sm text-white"
                title="Вписать страницу целиком"
                :disabled="!ready"
                @click="setZoom(1)"
            >{{ Math.round(zoom * 100) }}%</button>
            <button type="button" class="pdf-btn" title="Увеличить" :disabled="!ready || zoom >= ZOOMS[ZOOMS.length - 1]" @click="step(1)">+</button>

            <span v-if="title" class="ml-3 min-w-0 truncate text-xs text-gray-400" :title="title">{{ title }}</span>
            <button v-if="closable" type="button" class="pdf-btn ml-auto" title="Закрыть (Esc)" @click="emit('close')">✕</button>
        </div>

        <div ref="scroller" class="pdf-scroll relative overflow-auto" :style="{ height }" @scroll.passive="onScroll">
            <div class="w-max min-w-full space-y-3 p-3">
                <div
                    v-for="page in pages"
                    :key="page.number"
                    :ref="(el) => (page.el = el)"
                    class="relative mx-auto bg-white shadow"
                    :style="{
                        width: `${page.cssWidth}px`,
                        height: `${page.cssHeight}px`,
                        '--total-scale-factor': page.cssWidth / page.baseWidth,
                        '--scale-round-x': '1px',
                        '--scale-round-y': '1px',
                    }"
                >
                    <canvas
                        :ref="(el) => (page.canvas = el)"
                        :width="page.width"
                        :height="page.height"
                        class="block h-full w-full"
                    ></canvas>
                    <!-- Invisible text over the picture: select and copy as in the browser's own viewer. -->
                    <div :ref="(el) => (page.textEl = el)" class="textLayer"></div>
                </div>
            </div>

            <div v-if="state !== 'ready'" class="absolute inset-0 flex items-center justify-center text-sm font-light" :class="state === 'error' ? 'text-red-300' : 'text-gray-300'">
                {{ state === 'error' ? message : 'Загрузка PDF…' }}
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import * as pdfjs from 'pdfjs-dist';
// The worker's URL, built by Vite as a .js file (some servers send .mjs with a type browsers refuse).
// Given as a URL, not a ready Worker: in dev the script comes from the Vite port, another origin,
// and pdf.js wraps such a URL itself where `new Worker()` would throw.
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?worker&url';
import api from '../api';
import './pdf-text-layer.css';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

/** Zoom is relative to "whole page fits": 1 = 100%. */
const ZOOMS = [0.5, 0.75, 1, 1.25, 1.5, 2, 3, 4];
const PAD = 12;

const props = defineProps({
    url: { type: String, required: true },
    /** Height of the page area, any CSS length. */
    height: { type: String, default: '480px' },
    title: { type: String, default: '' },
    /** Show ✕ (in the popup). */
    closable: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const scroller = ref(null);
const pages = ref([]);
const state = ref('loading');
const message = ref('');
const current = ref(1);
const pageInput = ref('1');
const zoom = ref(1);
const box = ref({ width: 0, height: 0 });
const doc = shallowRef(null);
const ready = computed(() => state.value === 'ready');
let token = 0;
let resizeObserver = null;
let frame = 0;
// Render jobs by page number, kept outside Vue: a reactive copy would not compare equal to the job itself.
const tasks = new Map();

watch(current, (value) => (pageInput.value = String(value)));

async function open(url) {
    const mine = ++token;
    close();
    state.value = 'loading';
    try {
        const { data } = await api.get(url, { responseType: 'arraybuffer' });
        const pdf = await pdfjs.getDocument({ data }).promise;
        if (mine !== token) {
            pdf.destroy();

            return;
        }
        doc.value = pdf;
        // Real page shapes first, so the scroll height is right before anything is drawn.
        const list = [];
        for (let number = 1; number <= pdf.numPages; number++) {
            const viewport = (await pdf.getPage(number)).getViewport({ scale: 1 });
            list.push({
                number,
                baseWidth: viewport.width,
                baseHeight: viewport.height,
                cssWidth: 0,
                cssHeight: 0,
                width: 1,
                height: 1,
                drawnAt: 0,
                hasText: false,
                textEl: null,
                el: null,
                canvas: null,
            });
        }
        if (mine !== token) return;
        pages.value = list;
        zoom.value = 1;
        current.value = 1;
        state.value = 'ready';
        await layout();
    } catch (error) {
        if (mine !== token) return;
        console.error('PDF preview', error);
        state.value = 'error';
        message.value = 'Не удалось открыть PDF.';
    }
}

/** Fit scale of a page: the whole page inside the area. */
function fitOf(page) {
    return Math.min((box.value.width - PAD * 2) / page.baseWidth, (box.value.height - PAD * 2) / page.baseHeight);
}

/** Page sizes on screen for the current zoom; then draw what is in view. */
async function layout() {
    if (box.value.width <= PAD * 2 || box.value.height <= PAD * 2) return;
    for (const page of pages.value) {
        const scale = fitOf(page) * zoom.value;
        page.cssWidth = Math.floor(page.baseWidth * scale);
        page.cssHeight = Math.floor(page.baseHeight * scale);
    }
    await nextTick();
    drawVisible();
}

// Pages are drawn only near the view: sewing patterns run to dozens of pages.
function drawVisible() {
    const el = scroller.value;
    if (!el) return;
    const top = el.scrollTop - 600;
    const bottom = el.scrollTop + el.clientHeight + 600;
    for (const page of pages.value) {
        if (page.el && page.el.offsetTop + page.el.offsetHeight >= top && page.el.offsetTop <= bottom) {
            draw(page);
        }
    }
}

async function draw(page) {
    const dpr = window.devicePixelRatio || 1;
    const target = Math.round(page.cssWidth * dpr);
    if (!doc.value || !page.canvas || !target || page.drawnAt === target) return;
    page.drawnAt = target;
    // One render per page at a time; otherwise after quick zoom clicks the page stays
    // stretched from the old size (blurry).
    const running = tasks.get(page.number);
    if (running) {
        running.cancel();
        await running.promise.catch(() => {});
    }
    const pdfPage = await doc.value.getPage(page.number);
    if (page.drawnAt !== target || tasks.has(page.number)) return;
    const viewport = pdfPage.getViewport({ scale: target / page.baseWidth });
    // Draw off-screen, then swap in: no blank flash, and the visible canvas never holds a half-drawn page.
    const canvas = document.createElement('canvas');
    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);
    const task = pdfPage.render({ canvas, canvasContext: canvas.getContext('2d'), viewport });
    tasks.set(page.number, task);
    try {
        await task.promise;
    } catch {
        return;
    } finally {
        if (tasks.get(page.number) === task) tasks.delete(page.number);
    }
    if (page.drawnAt !== target || !page.canvas) return;
    drawText(page, pdfPage);
    page.width = canvas.width;
    page.height = canvas.height;
    await nextTick();
    page.canvas.getContext('2d').drawImage(canvas, 0, 0);
}

/** Text layer once per page: its sizes follow --total-scale-factor, so zoom needs no redraw. */
async function drawText(page, pdfPage) {
    if (page.hasText || !page.textEl) return;
    page.hasText = true;
    try {
        const layer = new pdfjs.TextLayer({
            textContentSource: pdfPage.streamTextContent(),
            container: page.textEl,
            viewport: pdfPage.getViewport({ scale: 1 }),
        });
        await layer.render();
    } catch (error) {
        page.hasText = false;
        console.error('PDF text layer', error);
    }
}

function onScroll() {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
        const el = scroller.value;
        if (!el) return;
        const middle = el.scrollTop + el.clientHeight / 2;
        const page = pages.value.find((item) => item.el && item.el.offsetTop + item.el.offsetHeight + 6 >= middle);
        current.value = page ? page.number : pages.value.length;
        drawVisible();
    });
}

function goTo(number) {
    if (!pages.value.length) return;
    const target = Math.min(Math.max(1, Math.round(Number(number)) || 1), pages.value.length);
    const page = pages.value[target - 1];
    current.value = target;
    pageInput.value = String(target);
    if (page?.el && scroller.value) {
        scroller.value.scrollTop = page.el.offsetTop - PAD;
    }
}

/** Zoom keeping the current page in view. */
async function setZoom(value) {
    const keep = current.value;
    zoom.value = value;
    await layout();
    goTo(keep);
}

function step(direction) {
    const next = direction > 0
        ? ZOOMS.find((value) => value > zoom.value + 0.001)
        : [...ZOOMS].reverse().find((value) => value < zoom.value - 0.001);
    if (next) setZoom(next);
}

function close() {
    tasks.forEach((task) => task.cancel());
    tasks.clear();
    doc.value?.destroy();
    doc.value = null;
    pages.value = [];
    if (scroller.value) scroller.value.scrollTop = 0;
}

onMounted(() => {
    resizeObserver = new ResizeObserver(([entry]) => {
        box.value = { width: entry.contentRect.width, height: entry.contentRect.height };
        if (ready.value) layout();
    });
    resizeObserver.observe(scroller.value);
});

watch(() => props.url, (url) => url && open(url), { immediate: true });

onBeforeUnmount(() => {
    token++;
    resizeObserver?.disconnect();
    cancelAnimationFrame(frame);
    close();
});
</script>

<style scoped>
.pdf-btn {
    display: inline-flex;
    height: 1.75rem;
    min-width: 1.75rem;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    font-size: 1.1rem;
    line-height: 1;
}
.pdf-btn:hover:not(:disabled) {
    background: rgb(255 255 255 / 0.12);
}
.pdf-btn:disabled {
    opacity: 0.35;
}
.pdf-scroll {
    scrollbar-color: rgb(255 255 255 / 0.35) transparent;
}
</style>
