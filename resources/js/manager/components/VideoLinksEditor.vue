<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-3">
            <label class="text-sm font-medium text-gray-700">{{ label }}</label>
            <button
                type="button"
                class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                @click="addLink"
            >
                Добавить ссылку
            </button>
        </div>

        <p v-if="hint" class="text-xs text-gray-500">{{ hint }}</p>

        <div v-if="!modelValue.length" class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-3 text-sm text-gray-500">
            Ссылок пока нет.
        </div>

        <div v-for="(url, index) in modelValue" :key="index" class="flex gap-2">
            <input
                :value="url"
                type="url"
                :placeholder="placeholder"
                class="min-w-0 flex-1 rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                @input="updateLink(index, $event.target.value)"
            >
            <button
                type="button"
                class="shrink-0 rounded-xl border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"
                @click="removeLink(index)"
            >
                ×
            </button>
        </div>
    </div>
</template>

<script setup>
const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    label: {
        type: String,
        default: 'Ссылки на видео',
    },
    hint: {
        type: String,
        default: 'YouTube или другие внешние видео.',
    },
    placeholder: {
        type: String,
        default: 'https://www.youtube.com/watch?v=...',
    },
});

const emit = defineEmits(['update:modelValue']);

function addLink() {
    emit('update:modelValue', [...props.modelValue, '']);
}

function updateLink(index, value) {
    const next = [...props.modelValue];
    next[index] = value;
    emit('update:modelValue', next);
}

function removeLink(index) {
    emit('update:modelValue', props.modelValue.filter((_, i) => i !== index));
}
</script>
