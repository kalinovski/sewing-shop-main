<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-normal text-gray-700">Название</label>
            <input v-model="model.name" type="text" maxlength="120" :class="input">
            <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-normal text-gray-700">Адрес</label>
            <div class="flex items-center rounded-xl border border-gray-200 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-100">
                <span class="pl-3.5 text-sm font-light text-gray-400">/collections/</span>
                <input v-model="model.code" type="text" maxlength="100" placeholder="из названия" class="min-w-0 flex-1 rounded-xl bg-transparent px-1 py-2 text-sm font-light outline-none">
            </div>
            <p v-if="errors.code" class="mt-1 text-xs text-red-600">{{ errors.code[0] }}</p>
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-sm font-normal text-gray-700">Описание <span class="font-light text-gray-400">— под заголовком раздела на сайте</span></label>
            <textarea v-model="model.description" rows="2" maxlength="1000" :class="input"></textarea>
        </div>
        <div>
            <label class="mb-1 block text-sm font-normal text-gray-700">Meta title</label>
            <input v-model="model.meta_title" type="text" maxlength="255" :class="input">
        </div>
        <div>
            <label class="mb-1 block text-sm font-normal text-gray-700">Meta description</label>
            <input v-model="model.meta_description" type="text" maxlength="1000" :class="input">
        </div>
        <label class="inline-flex items-center gap-2 text-sm font-light text-gray-700 sm:col-span-2">
            <input v-model="model.is_active" type="checkbox" class="rounded border-gray-300">
            Показывать на сайте
        </label>
    </div>
</template>

<script setup>
const model = defineModel({ type: Object, required: true });
defineProps({ errors: { type: Object, default: () => ({}) } });

const input = 'w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100';
</script>
