<template>
    <div>
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="text-sm font-normal text-gray-800">Коллекции</h3>
            <span class="text-xs font-light text-gray-400">{{ items.length }}</span>
        </div>
        <p class="mt-1 text-xs font-light text-gray-500">
            Выбираются в форме товара, в поле «Коллекция». Изменения сохраняются сразу.
        </p>

        <form class="mt-3 flex gap-2" @submit.prevent="add">
            <input
                v-model="newName"
                type="text"
                maxlength="150"
                placeholder="Новая коллекция"
                class="min-w-0 flex-1 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
            >
            <button
                type="submit"
                class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                :disabled="adding || !newName.trim()"
            >
                {{ adding ? 'Добавление…' : 'Добавить' }}
            </button>
        </form>

        <p v-if="error" class="mt-2 text-sm text-red-600">{{ error }}</p>
        <p v-if="loading" class="mt-3 text-sm font-light text-gray-500">Загрузка…</p>
        <p v-else-if="!items.length" class="mt-3 text-sm font-light text-gray-400">Коллекций пока нет.</p>

        <ul v-else class="mt-3 divide-y divide-gray-100 rounded-xl border border-gray-200">
            <li v-for="item in items" :key="item.id" class="flex items-center gap-3 px-3.5 py-2">
                <template v-if="editingId === item.id">
                    <input
                        ref="editInput"
                        v-model="editName"
                        type="text"
                        maxlength="150"
                        class="min-w-0 flex-1 rounded-lg border border-brand-300 px-2.5 py-1 text-sm font-light outline-none focus:ring-2 focus:ring-brand-100"
                        @keydown.enter.prevent="saveEdit(item)"
                        @keydown.esc.prevent="editingId = null"
                    >
                    <button type="button" class="text-xs text-brand-700 hover:underline" :disabled="busyId === item.id" @click="saveEdit(item)">Сохранить</button>
                    <button type="button" class="text-xs text-gray-500 hover:underline" @click="editingId = null">Отмена</button>
                </template>
                <template v-else>
                    <span class="min-w-0 flex-1 truncate text-sm font-light text-gray-800">{{ item.name }}</span>
                    <span class="shrink-0 text-xs font-light text-gray-400" :title="'Товаров в коллекции: ' + item.products_count">
                        {{ item.products_count }} {{ plural(item.products_count) }}
                    </span>
                    <button type="button" class="text-xs text-brand-700 hover:underline" @click="startEdit(item)">Переименовать</button>
                    <button
                        type="button"
                        class="text-gray-400 hover:text-red-600"
                        title="Удалить"
                        :disabled="busyId === item.id"
                        @click="remove(item)"
                    >✕</button>
                </template>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { nextTick, onMounted, ref } from 'vue';
import api from '../api';

const items = ref([]);
const loading = ref(true);
const error = ref('');
const newName = ref('');
const adding = ref(false);
const editingId = ref(null);
const editName = ref('');
const editInput = ref(null);
const busyId = ref(null);

function plural(n) {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return 'товар';
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return 'товара';
    return 'товаров';
}

function messageFrom(e, fallback) {
    const errors = e.response?.data?.errors;
    return (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || fallback;
}

async function load() {
    try {
        const { data } = await api.get('/collections');
        items.value = data.data || [];
    } catch (e) {
        error.value = 'Не удалось загрузить коллекции';
    } finally {
        loading.value = false;
    }
}

async function add() {
    if (!newName.value.trim()) return;
    adding.value = true;
    error.value = '';
    try {
        const { data } = await api.post('/collections', { name: newName.value });
        items.value.push(data.data);
        newName.value = '';
    } catch (e) {
        error.value = messageFrom(e, 'Не удалось добавить коллекцию');
    } finally {
        adding.value = false;
    }
}

async function startEdit(item) {
    editingId.value = item.id;
    editName.value = item.name;
    error.value = '';
    await nextTick();
    const input = Array.isArray(editInput.value) ? editInput.value[0] : editInput.value;
    input?.focus();
}

async function saveEdit(item) {
    if (editName.value.trim() === item.name) {
        editingId.value = null;
        return;
    }
    busyId.value = item.id;
    error.value = '';
    try {
        const { data } = await api.put(`/collections/${item.id}`, { name: editName.value });
        Object.assign(item, data.data);
        editingId.value = null;
    } catch (e) {
        error.value = messageFrom(e, 'Не удалось переименовать коллекцию');
    } finally {
        busyId.value = null;
    }
}

async function remove(item) {
    const note = item.products_count
        ? `\n\nУ ${item.products_count} ${plural(item.products_count)} поле «Коллекция» станет пустым. Сами товары не удаляются.`
        : '';
    if (!window.confirm(`Удалить коллекцию «${item.name}»?${note}`)) return;

    busyId.value = item.id;
    error.value = '';
    try {
        await api.delete(`/collections/${item.id}`);
        items.value = items.value.filter((i) => i.id !== item.id);
    } catch (e) {
        error.value = messageFrom(e, 'Не удалось удалить коллекцию');
    } finally {
        busyId.value = null;
    }
}

onMounted(load);
</script>
