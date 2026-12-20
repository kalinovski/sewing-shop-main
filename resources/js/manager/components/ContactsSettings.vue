<template>
    <div>
        <h2 class="text-sm font-normal text-brand-900">Контакты</h2>
        <p class="mt-1 text-sm font-light text-gray-500">
            Отсюда берут данные блоки страниц «Контакты», «Соцсети», «Карта» и «Контактная форма», а также подвал сайта.
            Пустые поля на сайте не показываются.
        </p>

        <p v-if="loading" class="mt-4 text-sm font-light text-gray-400">Загрузка…</p>
        <form v-else class="mt-5 space-y-5" @submit.prevent="save">
            <div class="grid gap-4 md:grid-cols-2">
                <label class="block">
                    <span :class="labelClass">Email для писем и формы</span>
                    <input v-model="form.email" type="email" :class="inputClass" maxlength="190">
                    <span class="mt-1 block text-[11px] font-light text-gray-400">На него приходят сообщения из контактной формы.</span>
                </label>
                <label class="block">
                    <span :class="labelClass">Телефон</span>
                    <input v-model="form.phone" :class="inputClass" maxlength="60" placeholder="+1 555 123 4567">
                </label>
                <label class="block md:col-span-2">
                    <span :class="labelClass">Адрес (для блока «Контакты» и карты)</span>
                    <input v-model="form.address" :class="inputClass" maxlength="300">
                </label>
                <label class="block md:col-span-2">
                    <span :class="labelClass">Время ответа</span>
                    <input v-model="form.hours" :class="inputClass" maxlength="150" placeholder="Within 1–2 business days">
                </label>
            </div>

            <div>
                <div :class="labelClass">Темы в контактной форме</div>
                <div class="space-y-1.5">
                    <div v-for="(topic, index) in form.topics" :key="index" class="flex items-center gap-2">
                        <input v-model="form.topics[index]" :class="inputClass" maxlength="120">
                        <button type="button" class="rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Убрать тему" @click="form.topics.splice(index, 1)">
                            <UiIcon name="close" size="h-4 w-4" />
                        </button>
                    </div>
                    <button type="button" class="inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline" @click="form.topics.push('')">
                        <UiIcon name="plus" size="h-4 w-4" /> Добавить тему
                    </button>
                </div>
                <p class="mt-1 text-[11px] font-light text-gray-400">Без тем поле «Topic» в форме не показывается. Пишите по-английски — на другие языки темы переводятся.</p>
            </div>

            <div>
                <div :class="labelClass">Соцсети и магазины</div>
                <div class="space-y-2">
                    <div
                        v-for="(link, index) in form.social_links"
                        :key="link.key"
                        class="grid grid-cols-[minmax(0,1fr)_auto] gap-2 rounded-xl border border-gray-200 p-2 2xl:grid-cols-[160px_minmax(0,1.3fr)_minmax(0,1fr)_auto]"
                    >
                        <select v-model="link.network" :class="inputClass">
                            <option v-for="(label, key) in networks" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <input v-model="link.url" type="url" :class="inputClass" class="col-span-2 row-start-2 2xl:col-span-1 2xl:col-start-2 2xl:row-start-1" maxlength="300" placeholder="https://…">
                        <div class="col-start-2 row-start-1 flex items-center justify-end gap-0.5 2xl:col-start-4">
                            <button type="button" class="rounded-lg p-2 text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="index === 0" title="Выше" @click="moveLink(index, -1)"><UiIcon name="up" size="h-4 w-4" /></button>
                            <button type="button" class="rounded-lg p-2 text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="index === form.social_links.length - 1" title="Ниже" @click="moveLink(index, 1)"><UiIcon name="down" size="h-4 w-4" /></button>
                            <button type="button" class="rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Убрать ссылку" @click="form.social_links.splice(index, 1)"><UiIcon name="close" size="h-4 w-4" /></button>
                        </div>
                        <input v-model="link.label" :class="inputClass" class="col-span-2 2xl:col-span-1 2xl:col-start-3 2xl:row-start-1" maxlength="80" :placeholder="`Подпись на сайте, необязательно (по умолчанию «${networks[link.network] || ''}»)`">
                    </div>
                    <button type="button" class="inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline" @click="addLink">
                        <UiIcon name="plus" size="h-4 w-4" /> Добавить ссылку
                    </button>
                </div>
                <p class="mt-1 text-[11px] font-light text-gray-400">
                    Одной сети можно добавить несколько ссылок — например, два магазина Etsy. Подпись отличает их на сайте: «Etsy — DIY and Mint Tea».
                    Порядок здесь — порядок на сайте.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50" :disabled="saving">
                    {{ saving ? 'Сохранение…' : 'Сохранить' }}
                </button>
                <span v-if="message" class="text-sm font-light text-emerald-700">{{ message }}</span>
                <span v-if="error" class="text-sm font-light text-red-600">{{ error }}</span>
            </div>
        </form>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../api';
import UiIcon from './UiIcon.vue';

const inputClass = 'w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100';
const labelClass = 'mb-1.5 block text-xs font-light text-gray-500';

const loading = ref(true);
const saving = ref(false);
const message = ref('');
const error = ref('');
const networks = ref({});
const form = reactive({ email: '', phone: '', address: '', hours: '', topics: [], social_links: [] });
let linkKey = 0;

function fill(data) {
    networks.value = data.social_networks;
    Object.assign(form, {
        ...data.contacts,
        topics: [...data.contacts.topics],
        social_links: data.contacts.social_links.map((link) => ({ ...link, key: ++linkKey })),
    });
}

function addLink() {
    form.social_links.push({ key: ++linkKey, network: Object.keys(networks.value)[0] || 'instagram', url: '', label: '' });
}

function moveLink(index, step) {
    const list = form.social_links;
    [list[index], list[index + step]] = [list[index + step], list[index]];
}

async function save() {
    saving.value = true;
    message.value = '';
    error.value = '';
    try {
        const { data } = await api.put('/settings/contacts', {
            ...form,
            social_links: form.social_links.map(({ network, url, label }) => ({ network, url, label })),
        });
        fill(data);
        message.value = data.message;
    } catch (e) {
        const data = e?.response?.data;
        error.value = (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || 'Не удалось сохранить.';
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    try {
        const { data } = await api.get('/settings/contacts');
        fill(data);
    } catch (e) {
        error.value = e?.response?.data?.message || 'Не удалось загрузить контакты.';
    } finally {
        loading.value = false;
    }
});
</script>
