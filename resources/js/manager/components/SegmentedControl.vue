<template>
    <div class="inline-flex flex-wrap rounded-lg border border-gray-200 bg-gray-50 p-0.5">
        <button
            v-for="option in options"
            :key="String(option.value)"
            type="button"
            class="inline-flex min-w-[2rem] items-center justify-center gap-1 rounded-md px-2 py-1 text-xs transition"
            :class="modelValue === option.value ? 'bg-white font-normal text-brand-800 shadow-sm' : 'font-light text-gray-500 hover:text-gray-800'"
            :title="option.title || (option.icon ? option.label : undefined)"
            @click="emit('update:modelValue', option.value)"
        >
            <UiIcon v-if="option.icon" :name="option.icon" size="h-4 w-4" />
            <span v-else>{{ option.label }}</span>
        </button>
    </div>
</template>

<script setup>
import UiIcon from './UiIcon.vue';

defineProps({
    modelValue: { type: [String, Number, Boolean], default: null },
    options: { type: Array, required: true }, // [{ value, label, icon?, title? }]
});
const emit = defineEmits(['update:modelValue']);
</script>
