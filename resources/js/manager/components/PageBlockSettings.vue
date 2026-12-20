<template>
    <div class="space-y-4">
        <!-- Container: columns and what sits in each cell -->
        <template v-if="block.type === 'container'">
            <Field label="Ячеек в ряд">
                <SegmentedControl :model-value="s.columns" :options="[1, 2, 3, 4].map((n) => ({ value: n, label: String(n) }))" @update:model-value="setColumns" />
                <p class="mt-1 text-[11px] font-light text-gray-400">На телефоне ячейки встают друг под другом, на планшете — по две.</p>
            </Field>
            <div class="space-y-1.5">
                <div class="text-xs font-light text-gray-500">Ячейки</div>
                <div v-for="(cell, index) in block.cells" :key="index" class="flex items-center gap-2 rounded-lg border border-gray-200 px-2.5 py-2">
                    <span class="w-4 shrink-0 text-center text-xs font-light text-gray-400">{{ index + 1 }}</span>
                    <template v-if="cell">
                        <UiIcon :name="BLOCK_TYPES[cell.type].icon" size="h-4 w-4 text-brand-700" />
                        <button type="button" class="min-w-0 flex-1 truncate text-left text-sm font-light text-gray-800 hover:text-brand-700" @click="emit('select-cell', index)">
                            {{ BLOCK_TYPES[cell.type].label }}
                        </button>
                        <button type="button" class="rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Очистить ячейку" @click="emit('remove-cell', index)">
                            <UiIcon name="close" size="h-3.5 w-3.5" />
                        </button>
                    </template>
                    <select
                        v-else
                        class="min-w-0 flex-1 rounded-md border border-dashed border-gray-300 bg-white px-2 py-1 text-sm font-light text-gray-500"
                        :value="''"
                        @change="emit('add-cell', index, $event.target.value); $event.target.value = ''"
                    >
                        <option value="" disabled>+ добавить блок</option>
                        <option v-for="type in CELL_TYPES" :key="type" :value="type">{{ BLOCK_TYPES[type].label }}</option>
                    </select>
                </div>
            </div>
            <Field label="Расстояние между ячейками">
                <SegmentedControl v-model="s.gap" :options="[{ value: 'none', label: 'Нет' }, { value: 'sm', label: 'S' }, { value: 'md', label: 'M' }, { value: 'lg', label: 'L' }]" />
            </Field>
            <Field label="Выравнивание ячеек по высоте">
                <SegmentedControl v-model="s.valign" :options="[{ value: 'start', label: 'Верх' }, { value: 'center', label: 'Центр' }, { value: 'end', label: 'Низ' }, { value: 'stretch', label: 'Растянуть' }]" />
            </Field>
            <Field label="Фон">
                <SegmentedControl v-model="s.background" :options="[{ value: 'none', label: 'Нет' }, { value: 'soft', label: 'Светлый' }, { value: 'brand', label: 'Лавандовый' }, { value: 'dark', label: 'Тёмный' }]" />
            </Field>
        </template>

        <!-- Text -->
        <template v-else-if="block.type === 'text'">
            <Field label="Надзаголовок (маленькая надпись над заголовком)">
                <input v-model="s.eyebrow" :class="inputClass" maxlength="80" placeholder="Например: Contact">
            </Field>
            <Field label="Заголовок">
                <input v-model="s.heading" :class="inputClass" maxlength="300" placeholder="Можно оставить пустым">
            </Field>
            <div class="flex flex-wrap gap-4">
                <Field label="Уровень">
                    <SegmentedControl v-model="s.level" :options="[{ value: 'h1', label: 'H1' }, { value: 'h2', label: 'H2' }, { value: 'h3', label: 'H3' }]" />
                </Field>
                <Field label="Выравнивание заголовка">
                    <SegmentedControl v-model="s.heading_align" :options="aligns" />
                </Field>
            </div>
            <p v-if="s.level === 'h1'" class="-mt-2 text-[11px] font-light text-gray-400">H1 — главный заголовок страницы, на странице он должен быть один.</p>
            <Field label="Текст">
                <textarea v-model="s.text" :class="[inputClass, 'min-h-[160px]']" rows="7" maxlength="10000" placeholder="Пустая строка — новый абзац"></textarea>
            </Field>
            <Field label="Выравнивание текста">
                <SegmentedControl v-model="s.text_align" :options="[...aligns, { value: 'justify', label: 'По ширине', icon: 'align-justify' }]" />
            </Field>
            <Field label="Кнопки под текстом">
                <div class="space-y-2">
                    <div v-for="(button, index) in (s.buttons || [])" :key="index" class="space-y-1.5 rounded-xl border border-gray-200 p-2">
                        <div class="flex items-center gap-1.5">
                            <input v-model="button.label" :class="inputClass" class="!py-2" maxlength="60" placeholder="Надпись, например Shop patterns">
                            <button type="button" class="rounded p-1.5 text-gray-400 hover:text-red-600" title="Убрать кнопку" @click="s.buttons.splice(index, 1)">
                                <UiIcon name="close" size="h-4 w-4" />
                            </button>
                        </div>
                        <input v-model="button.url" :class="inputClass" class="!py-2" maxlength="500" placeholder="/shop или https://…">
                        <SegmentedControl v-model="button.style" :options="[{ value: 'primary', label: 'Заливка' }, { value: 'secondary', label: 'Контур' }]" />
                    </div>
                    <button
                        v-if="(s.buttons || []).length < 3"
                        type="button"
                        class="inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline"
                        @click="(s.buttons ||= []).push({ label: '', url: '', style: s.buttons.length ? 'secondary' : 'primary' })"
                    >
                        <UiIcon name="plus" size="h-4 w-4" /> Добавить кнопку
                    </button>
                    <p class="text-[11px] font-light text-gray-400">Кнопка без надписи или адреса не сохраняется. Выравнивание — как у текста.</p>
                </div>
            </Field>
        </template>

        <!-- Image -->
        <template v-else-if="block.type === 'image'">
            <Field label="Изображение">
                <div class="grid grid-cols-4 gap-1.5">
                    <button
                        v-for="item in images"
                        :key="item.id"
                        type="button"
                        class="relative aspect-square overflow-hidden rounded-lg border-2 bg-gray-100"
                        :class="s.media_id === item.id ? 'border-brand-600' : 'border-transparent hover:border-gray-300'"
                        :title="item.alt || ''"
                        @click="s.media_id = item.id"
                    >
                        <img :src="item.thumb_url || item.url" alt="" class="h-full w-full object-cover">
                    </button>
                    <label
                        class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-gray-300 text-[11px] font-light text-gray-500 hover:border-brand-400 hover:text-brand-700"
                        :class="{ 'pointer-events-none opacity-60': uploading }"
                        @dragover.prevent
                        @drop.prevent="upload($event.dataTransfer.files)"
                    >
                        <UiIcon name="upload" size="h-4 w-4" />
                        {{ uploading ? 'Загрузка…' : 'Загрузить' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" multiple @change="upload($event.target.files); $event.target.value = ''">
                    </label>
                </div>
                <p v-if="uploadError" class="mt-1 text-xs text-red-600">{{ uploadError }}</p>
                <p class="mt-1 text-[11px] font-light text-gray-400">Фото этой страницы. Можно перетащить файл на «Загрузить».</p>
            </Field>
            <Field label="Подгонка">
                <SegmentedControl v-model="s.fit" :options="[{ value: 'cover', label: 'Заполнить (cover)' }, { value: 'contain', label: 'Вписать (contain)' }]" />
            </Field>
            <div class="flex flex-wrap gap-4">
                <Field label="Высота">
                    <SegmentedControl v-model="s.height" :options="[{ value: 'auto', label: 'Авто' }, { value: 'sm', label: 'S' }, { value: 'md', label: 'M' }, { value: 'lg', label: 'L' }, { value: 'xl', label: 'XL' }]" />
                </Field>
                <Field label="Ширина">
                    <SegmentedControl v-model="s.width" :options="[{ value: 'sm', label: '⅓' }, { value: 'md', label: '½' }, { value: 'lg', label: '¾' }, { value: 'full', label: 'Вся' }]" />
                </Field>
            </div>
            <Field label="Выравнивание">
                <SegmentedControl v-model="s.align" :options="aligns" />
            </Field>
            <Field label="Ссылка (необязательно)">
                <input v-model="s.link" :class="inputClass" maxlength="500" placeholder="https://… или /shop">
            </Field>
            <Field label="Описание для поисковиков и незрячих (alt)">
                <input v-model="s.alt" :class="inputClass" maxlength="255">
            </Field>
            <label class="flex items-center gap-2 text-sm font-light text-gray-700">
                <input v-model="s.rounded" type="checkbox" class="rounded border-gray-300"> Скруглённые углы
            </label>
        </template>

        <!-- Contact form -->
        <template v-else-if="block.type === 'contact_form'">
            <Field label="Заголовок">
                <input v-model="s.heading" :class="inputClass" maxlength="300" placeholder="Например: Write to us">
            </Field>
            <Field label="Текст над формой">
                <textarea v-model="s.text" :class="inputClass" rows="3" maxlength="2000"></textarea>
            </Field>
            <SettingsNote>
                Поля одинаковые везде: имя, email, тема, сообщение. Темы и email, на который приходят сообщения, — в
                <RouterLink to="/settings/contacts" class="text-brand-700 underline">Настройки → Контакты</RouterLink>.
            </SettingsNote>
        </template>

        <!-- Map -->
        <template v-else-if="block.type === 'map'">
            <Field label="Адрес">
                <input v-model="s.address" :class="inputClass" maxlength="300" :placeholder="contacts?.address ? `Из настроек: ${contacts.address}` : 'Город, улица, дом'">
                <p class="mt-1 text-[11px] font-light text-gray-400">Пусто — берётся адрес из Настройки → Контакты.</p>
            </Field>
            <Field :label="`Масштаб: ${s.zoom}`">
                <input v-model.number="s.zoom" type="range" min="3" max="19" class="w-full accent-brand-700">
            </Field>
            <Field label="Высота">
                <SegmentedControl v-model="s.height" :options="[{ value: 'sm', label: 'S' }, { value: 'md', label: 'M' }, { value: 'lg', label: 'L' }]" />
            </Field>
            <SettingsNote>Карта Google загружается, когда посетитель нажмёт «Show map», — так страница быстрее и без сторонних cookie до клика.</SettingsNote>
        </template>

        <!-- YouTube -->
        <template v-else-if="block.type === 'video'">
            <Field label="Заголовок">
                <input v-model="s.heading" :class="inputClass" maxlength="300" placeholder="Можно оставить пустым">
            </Field>
            <Field label="Видео">
                <div class="space-y-1.5">
                    <div v-for="(url, index) in s.urls" :key="url + index" class="flex items-center gap-2 rounded-lg border border-gray-200 p-1.5">
                        <img :src="`https://i.ytimg.com/vi/${youtubeId(url)}/default.jpg`" alt="" class="h-9 w-12 shrink-0 rounded object-cover">
                        <span class="min-w-0 flex-1 truncate text-xs font-light text-gray-600" :title="url">{{ url }}</span>
                        <button type="button" class="rounded p-1 text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="index === 0" title="Выше" @click="moveVideo(index, -1)"><UiIcon name="up" size="h-3.5 w-3.5" /></button>
                        <button type="button" class="rounded p-1 text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="index === s.urls.length - 1" title="Ниже" @click="moveVideo(index, 1)"><UiIcon name="down" size="h-3.5 w-3.5" /></button>
                        <button type="button" class="rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Убрать" @click="s.urls.splice(index, 1)"><UiIcon name="close" size="h-3.5 w-3.5" /></button>
                    </div>
                </div>
                <textarea
                    v-model="videoInput"
                    :class="[inputClass, 'mt-1.5']"
                    rows="2"
                    placeholder="Вставьте ссылку YouTube (или несколько, каждую с новой строки)"
                    @input="addVideos"
                    @keydown.enter.prevent="addVideos"
                ></textarea>
                <p v-if="videoError" class="mt-1 text-xs text-red-600">{{ videoError }}</p>
            </Field>
            <Field label="Видео в ряд">
                <SegmentedControl v-model="s.per_row" :options="[1, 2, 3, 4].map((n) => ({ value: n, label: String(n) }))" />
                <p class="mt-1 text-[11px] font-light text-gray-400">На телефоне — по одному, на планшете — до двух.</p>
            </Field>
        </template>

        <!-- Social -->
        <template v-else-if="block.type === 'social'">
            <Field label="Подпись">
                <input v-model="s.heading" :class="inputClass" maxlength="300">
            </Field>
            <SettingsNote>
                Ссылки берутся из <RouterLink to="/settings/contacts" class="text-brand-700 underline">Настройки → Контакты</RouterLink>:
                {{ socialList || 'пока ни одной не задано' }}.
            </SettingsNote>
        </template>

        <!-- Contact info -->
        <template v-else-if="block.type === 'contact_info'">
            <Field label="Заголовок">
                <input v-model="s.heading" :class="inputClass" maxlength="300" placeholder="Можно оставить пустым">
            </Field>
            <div class="space-y-1.5">
                <label v-for="row in infoRows" :key="row.key" class="flex items-center gap-2 text-sm font-light text-gray-700">
                    <input v-model="s[row.key]" type="checkbox" class="rounded border-gray-300">
                    {{ row.label }}
                    <span class="truncate text-xs text-gray-400">{{ row.value || 'не задано' }}</span>
                </label>
                <label class="flex items-center gap-2 border-t border-gray-100 pt-2 text-sm font-light text-gray-700">
                    <input v-model="s.show_social" type="checkbox" class="rounded border-gray-300">
                    Соцсети под контактами
                    <span class="truncate text-xs text-gray-400">{{ socialList || 'не заданы' }}</span>
                </label>
            </div>
            <SettingsNote>
                Данные — из <RouterLink to="/settings/contacts" class="text-brand-700 underline">Настройки → Контакты</RouterLink>; незаполненные строки на сайте не показываются.
            </SettingsNote>
        </template>

        <Field label="Отступ сверху и снизу">
            <SegmentedControl v-model="s.padding" :options="PADDINGS" />
        </Field>
    </div>
</template>

<script setup>
import { computed, defineComponent, h, ref } from 'vue';
import api from '../api';
import { BLOCK_TYPES, CELL_TYPES, PADDINGS, youtubeId } from '../pageBlocks';
import SegmentedControl from './SegmentedControl.vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    block: { type: Object, required: true },
    pageId: { type: [Number, String], required: true },
    contacts: { type: Object, default: null },
    networks: { type: Object, default: () => ({}) },
    images: { type: Array, default: () => [] },
});
const emit = defineEmits(['select-cell', 'add-cell', 'remove-cell', 'columns', 'uploaded']);

const Field = defineComponent({
    props: { label: String },
    setup(p, { slots }) {
        return () => h('div', [h('div', { class: 'mb-1 text-xs font-light text-gray-500' }, p.label), slots.default?.()]);
    },
});
const SettingsNote = defineComponent({
    setup(_, { slots }) {
        return () => h('p', { class: 'rounded-lg bg-gray-50 px-3 py-2 text-xs font-light leading-relaxed text-gray-500' }, slots.default?.());
    },
});

const inputClass = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100';
const aligns = [
    { value: 'left', label: 'Слева', icon: 'align-left' },
    { value: 'center', label: 'По центру', icon: 'align-center' },
    { value: 'right', label: 'Справа', icon: 'align-right' },
];

const s = computed(() => props.block.settings);

function setColumns(value) {
    emit('columns', value);
}

// Image upload into the page's media
const uploading = ref(false);
const uploadError = ref('');
async function upload(files) {
    const list = [...(files || [])].filter((file) => file.type.startsWith('image/'));
    if (!list.length) return;
    uploading.value = true;
    uploadError.value = '';
    try {
        for (const file of list) {
            const body = new FormData();
            body.append('file', file);
            const { data } = await api.post(`/pages/${props.pageId}/media`, body);
            const item = data.data || data;
            emit('uploaded', item);
            s.value.media_id = item.id;
        }
    } catch (e) {
        const data = e?.response?.data;
        uploadError.value = (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || 'Не удалось загрузить файл.';
    } finally {
        uploading.value = false;
    }
}

// Videos: paste links, they are added right away
const videoInput = ref('');
const videoError = ref('');
function addVideos() {
    const parts = videoInput.value.split(/[\s,]+/).map((part) => part.trim()).filter(Boolean);
    if (!parts.length) {
        videoError.value = '';

        return;
    }
    const good = parts.filter((part) => youtubeId(part));
    const bad = parts.filter((part) => !youtubeId(part));
    for (const url of good) {
        if (!s.value.urls.some((existing) => youtubeId(existing) === youtubeId(url))) s.value.urls.push(url);
    }
    // Keep only what is not a link yet (maybe still being typed).
    videoInput.value = bad.join('\n');
    videoError.value = bad.length && good.length ? 'Это не похоже на ссылку YouTube: ' + bad.join(', ') : '';
}
function moveVideo(index, step) {
    const urls = s.value.urls;
    [urls[index], urls[index + step]] = [urls[index + step], urls[index]];
}

const socialList = computed(() => (props.contacts?.social_links || [])
    .map((link) => link.label || props.networks[link.network] || link.network)
    .join(', '));

const infoRows = computed(() => [
    { key: 'show_email', label: 'Email', value: props.contacts?.email },
    { key: 'show_phone', label: 'Телефон', value: props.contacts?.phone },
    { key: 'show_address', label: 'Адрес', value: props.contacts?.address },
    { key: 'show_hours', label: 'Время ответа', value: props.contacts?.hours },
]);
</script>
