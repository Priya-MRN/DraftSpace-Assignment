<script setup lang="ts">
import type { Editor } from '@tiptap/vue-3';
import {
    Bold,
    Heading1,
    Heading2,
    Heading3,
    Italic,
    List,
    ListOrdered,
    Pilcrow,
    Quote,
    Redo2,
    Underline,
    Undo2,
    type LucideIcon,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ editor: Editor }>();

interface Tool {
    label: string;
    shortcut?: string;
    icon: LucideIcon;
    active?: () => boolean;
    disabled?: () => boolean;
    run: () => void;
}

const chain = () => props.editor.chain().focus();

const groups = computed<Tool[][]>(() => [
    [
        { label: 'Undo', shortcut: 'Ctrl+Z', icon: Undo2, disabled: () => !props.editor.can().undo(), run: () => chain().undo().run() },
        { label: 'Redo', shortcut: 'Ctrl+Y', icon: Redo2, disabled: () => !props.editor.can().redo(), run: () => chain().redo().run() },
    ],
    [
        { label: 'Bold', shortcut: 'Ctrl+B', icon: Bold, active: () => props.editor.isActive('bold'), run: () => chain().toggleBold().run() },
        { label: 'Italic', shortcut: 'Ctrl+I', icon: Italic, active: () => props.editor.isActive('italic'), run: () => chain().toggleItalic().run() },
        {
            label: 'Underline',
            shortcut: 'Ctrl+U',
            icon: Underline,
            active: () => props.editor.isActive('underline'),
            run: () => chain().toggleUnderline().run(),
        },
    ],
    [
        { label: 'Normal text', icon: Pilcrow, active: () => props.editor.isActive('paragraph'), run: () => chain().setParagraph().run() },
        ...([1, 2, 3] as const).map((level) => ({
            label: `Heading ${level}`,
            icon: [Heading1, Heading2, Heading3][level - 1],
            active: () => props.editor.isActive('heading', { level }),
            run: () => chain().toggleHeading({ level }).run(),
        })),
    ],
    [
        { label: 'Bulleted list', icon: List, active: () => props.editor.isActive('bulletList'), run: () => chain().toggleBulletList().run() },
        {
            label: 'Numbered list',
            icon: ListOrdered,
            active: () => props.editor.isActive('orderedList'),
            run: () => chain().toggleOrderedList().run(),
        },
        { label: 'Quote', icon: Quote, active: () => props.editor.isActive('blockquote'), run: () => chain().toggleBlockquote().run() },
    ],
]);
</script>

<template>
    <div role="toolbar" aria-label="Formatting" class="flex flex-wrap items-center gap-y-1">
        <template v-for="(group, index) in groups" :key="index">
            <span v-if="index > 0" class="mx-1.5 h-5 w-px bg-border" aria-hidden="true" />
            <button
                v-for="tool in group"
                :key="tool.label"
                type="button"
                class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-40"
                :class="{ '!bg-primary/10 !text-primary': tool.active?.() }"
                :aria-label="tool.label"
                :aria-pressed="tool.active ? tool.active() : undefined"
                :title="tool.shortcut ? `${tool.label} (${tool.shortcut})` : tool.label"
                :disabled="tool.disabled?.()"
                @mousedown.prevent
                @click="tool.run"
            >
                <component :is="tool.icon" class="size-4" />
            </button>
        </template>
    </div>
</template>
