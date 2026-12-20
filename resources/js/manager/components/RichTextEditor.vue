<template>
    <div class="overflow-hidden rounded-xl border border-gray-200">
        <div v-if="editor" class="flex flex-wrap gap-1 border-b border-gray-200 bg-gray-50 px-2 py-2">
            <button
                v-for="action in actions"
                :key="action.label"
                type="button"
                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-white"
                :class="{ 'bg-white text-brand-700 shadow-sm': action.isActive?.() }"
                :title="action.title"
                @click="action.run"
            >
                {{ action.label }}
            </button>
        </div>
        <div class="bss-rich-editor-shell">
            <EditorContent :editor="editor" class="bss-rich-editor" />
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

const editorSurfaceStyle = [
    'box-sizing: border-box',
    'height: 24rem',
    'min-height: 24rem',
    'max-height: 24rem',
    'overflow-y: auto',
    'padding: 0.75rem 0.875rem',
    'font-size: 0.875rem',
    'line-height: 1.5rem',
    'color: #1f2937',
    'outline: none',
].join('; ');

const editor = useEditor({
    content: props.modelValue || '',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3] },
        }),
    ],
    editorProps: {
        attributes: {
            class: 'bss-rich-editor__content',
            style: editorSurfaceStyle,
        },
    },
    onUpdate: ({ editor: current }) => {
        emit('update:modelValue', current.getHTML());
    },
});

watch(
    () => props.modelValue,
    (value) => {
        if (!editor.value) {
            return;
        }

        const current = editor.value.getHTML();
        const next = value || '';

        if (current !== next) {
            editor.value.commands.setContent(next, false);
        }
    },
);

const actions = computed(() => {
    if (!editor.value) {
        return [];
    }

    const e = editor.value;

    return [
        {
            label: 'B',
            title: 'Жирный',
            isActive: () => e.isActive('bold'),
            run: () => e.chain().focus().toggleBold().run(),
        },
        {
            label: 'I',
            title: 'Курсив',
            isActive: () => e.isActive('italic'),
            run: () => e.chain().focus().toggleItalic().run(),
        },
        {
            label: 'H2',
            title: 'Заголовок',
            isActive: () => e.isActive('heading', { level: 2 }),
            run: () => e.chain().focus().toggleHeading({ level: 2 }).run(),
        },
        {
            label: '•',
            title: 'Список',
            isActive: () => e.isActive('bulletList'),
            run: () => e.chain().focus().toggleBulletList().run(),
        },
        {
            label: '1.',
            title: 'Нумерованный список',
            isActive: () => e.isActive('orderedList'),
            run: () => e.chain().focus().toggleOrderedList().run(),
        },
        {
            label: '“',
            title: 'Цитата',
            isActive: () => e.isActive('blockquote'),
            run: () => e.chain().focus().toggleBlockquote().run(),
        },
        {
            label: '↩',
            title: 'Отменить',
            run: () => e.chain().focus().undo().run(),
        },
        {
            label: '↪',
            title: 'Повторить',
            run: () => e.chain().focus().redo().run(),
        },
    ];
});

onBeforeUnmount(() => {
    editor.value?.destroy();
});
</script>

<style>
.bss-rich-editor-shell {
    height: 24rem;
}

.bss-rich-editor .ProseMirror,
.bss-rich-editor__content {
    box-sizing: border-box;
    height: 24rem;
    min-height: 24rem;
    max-height: 24rem;
    overflow-y: auto;
    padding: 0.75rem 0.875rem;
    font-size: 0.875rem;
    line-height: 1.5rem;
    color: #1f2937;
    outline: none;
}

.bss-rich-editor .ProseMirror:focus,
.bss-rich-editor__content:focus {
    outline: none;
}

.bss-rich-editor .ProseMirror p {
    margin: 0 0 0.75em;
}

.bss-rich-editor .ProseMirror h2 {
    margin: 0 0 0.6em;
    font-size: 1.15rem;
    font-weight: 600;
    color: #2f2a3a;
}

.bss-rich-editor .ProseMirror ul,
.bss-rich-editor .ProseMirror ol {
    margin: 0 0 0.75em;
    padding-left: 1.25rem;
}

.bss-rich-editor .ProseMirror blockquote {
    margin: 0 0 0.75em;
    border-left: 3px solid #d7cde1;
    padding-left: 0.85rem;
    color: #6f6780;
}
</style>
