<template>
    <Teleport to="body">
        <div v-if="productId" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="close">
            <div class="w-full max-w-4xl rounded-2xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div class="min-w-0">
                        <h2 class="text-base font-normal text-brand-900">Продажи</h2>
                        <p class="mt-0.5 truncate text-xs font-light text-gray-500" :title="loadedName || name">{{ loadedName || name }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="close">
                        <UiIcon name="close" size="h-4 w-4" />
                    </button>
                </div>

                <div class="px-5 py-4">
                    <ProductSalesView :product-id="productId" max-height="max-h-[55vh] overflow-y-auto" @loaded="loadedName = $event.name" />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import ProductSalesView from './ProductSalesView.vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    productId: { type: [Number, String], default: null },
    name: { type: String, default: '' },
});
const emit = defineEmits(['update:productId']);

const loadedName = ref('');
watch(() => props.productId, () => {
    loadedName.value = '';
});

function close() {
    emit('update:productId', null);
}

function onKey(event) {
    if (event.key === 'Escape' && props.productId) close();
}
window.addEventListener('keydown', onKey);
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
