<script setup lang="ts">
import EditorToolbar from '@/components/documents/EditorToolbar.vue';
import ShareDialog from '@/components/documents/ShareDialog.vue';
import { Button } from '@/components/ui/button';
import { useAutosave } from '@/composables/useAutosave';
import AppLayout from '@/layouts/AppLayout.vue';
import { consumeHistoryNavigation } from '@/lib/historyNavigation';
import type { BreadcrumbItem } from '@/types';
import type { DocumentAccess, DocumentDetail, DocumentShare, Person } from '@/types/documents';
import { Head, router } from '@inertiajs/vue3';
import Placeholder from '@tiptap/extension-placeholder';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import axios from 'axios';
import { Check, CircleAlert, Download, Eye, LoaderCircle, Users } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    document: DocumentDetail;
    owner: Person;
    access: DocumentAccess;
    can: { update: boolean; share: boolean; delete: boolean };
    shares: DocumentShare[];
}>();

const title = ref(props.document.title);
const savedTitle = ref(props.document.title);
const shareOpen = ref(false);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Documents', href: route('dashboard') },
    { title: savedTitle.value, href: route('documents.show', { document: props.document.id }) },
]);

const editor = useEditor({
    content: props.document.content,
    editable: props.can.update,
    extensions: [
        StarterKit.configure({
            heading: { levels: [1, 2, 3] },
            // Same link rules as the server (TiptapContent), so the editor never
            // shows a link that would be removed on save.
            link: { openOnClick: !props.can.update, autolink: true, isAllowedUri: (url) => /^(https?:\/\/|mailto:)/i.test(url) },
            // Off: it edits the document on focus, which would save (and bump
            // "edited" time) without the user typing anything.
            trailingNode: false,
        }),
        Placeholder.configure({ placeholder: 'Start writing…' }),
    ],
    editorProps: {
        attributes: {
            class: 'document-body focus:outline-none',
            'aria-label': 'Document content',
        },
    },
    onUpdate: () => {
        if (props.can.update) {
            autosave.queue();
        }
    },
});

// Reopened with Back/Forward: the props are from the first visit and may be
// older than what was saved since. Fetch the current document before editing.
const refreshing = ref(false);

onMounted(() => {
    if (!consumeHistoryNavigation()) {
        return;
    }

    refreshing.value = true;
    editor.value?.setEditable(false);
    router.reload({
        only: ['document', 'shares', 'can', 'access'],
        onSuccess: () => {
            title.value = savedTitle.value = props.document.title;
            editor.value?.commands.setContent(props.document.content, { emitUpdate: false });
        },
        onFinish: () => {
            refreshing.value = false;
            editor.value?.setEditable(props.can.update);
        },
    });
});

function describeFailure(error: unknown): string {
    if (axios.isAxiosError(error)) {
        const status = error.response?.status;
        if (status === 403) return 'You no longer have edit access to this document.';
        if (status === 401 || status === 419) return 'Your session expired. Reload the page and sign in again.';
        if (status === 422) {
            const errors = Object.values(error.response?.data?.errors ?? {}) as string[][];
            return errors[0]?.[0] ?? 'The document could not be saved.';
        }
        if (!error.response) return 'You appear to be offline.';
    }
    return 'The document could not be saved.';
}

// The payload is read at send time, so a save always carries the latest state.
const autosave = useAutosave<void>(async () => {
    const payload: Record<string, unknown> = { content: editor.value?.getJSON() };
    const nextTitle = title.value.trim();
    if (nextTitle !== '') {
        payload.title = nextTitle;
    }

    try {
        const { data } = await axios.patch(route('documents.update', { document: props.document.id }), payload);
        savedTitle.value = data.title;
    } catch (error) {
        throw new Error(describeFailure(error));
    }
});

// Typing in the title counts as an unsaved change straight away (so Ctrl+S and
// the "leave page?" prompt cover it); leaving the field saves immediately.
watch(title, (value) => {
    if (!refreshing.value && value.trim() !== '' && value.trim() !== savedTitle.value) {
        autosave.queue();
    }
});

function commitTitle(): void {
    if (title.value.trim() === '') {
        title.value = savedTitle.value;
        return;
    }
    void autosave.flush();
}

// The export is rendered from the saved document, so save pending edits first.
async function exportMarkdown(event: MouseEvent): Promise<void> {
    if (autosave.state.value === 'saved') {
        return; // let the link download normally
    }

    event.preventDefault();
    const url = (event.currentTarget as HTMLAnchorElement).href;
    await autosave.flush();
    if (autosave.state.value === 'saved') {
        window.location.assign(url);
    }
}

function onKeydown(event: KeyboardEvent): void {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        if (props.can.update) {
            void autosave.flush();
        }
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

const accessLabel = computed(() => ({ owner: 'Owner', editor: 'Editor', viewer: 'View only' })[props.access]);
</script>

<template>
    <Head :title="savedTitle" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 border-b bg-background/95 px-4 py-3 backdrop-blur">
                <div class="mx-auto flex w-full max-w-4xl flex-col gap-3">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <input
                            v-if="can.update"
                            v-model="title"
                            type="text"
                            maxlength="255"
                            aria-label="Document title"
                            class="min-w-0 flex-1 basis-full rounded-md border border-transparent bg-transparent px-2 py-1 text-xl font-semibold hover:border-input focus:border-input focus:outline-none focus:ring-2 focus:ring-ring sm:basis-0"
                            @blur="commitTitle"
                            @keydown.enter.prevent="($event.target as HTMLInputElement).blur()"
                        />
                        <h1 v-else class="min-w-0 flex-1 basis-full truncate px-2 py-1 text-xl font-semibold sm:basis-0">{{ title }}</h1>

                        <div v-if="can.update" class="flex items-center gap-1.5 text-sm text-muted-foreground" role="status" aria-live="polite">
                            <template v-if="autosave.state.value === 'saving'"><LoaderCircle class="size-4 animate-spin" /> Saving…</template>
                            <template v-else-if="autosave.state.value === 'saved'"><Check class="size-4" /> Saved</template>
                            <template v-else-if="autosave.state.value === 'unsaved'">Unsaved changes</template>
                            <template v-else>
                                <CircleAlert class="size-4 text-destructive" />
                                <span class="text-destructive">Not saved</span>
                                <Button variant="outline" size="sm" @click="autosave.flush()">Retry</Button>
                            </template>
                        </div>

                        <span
                            class="rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="access === 'owner' ? 'border-primary/30 bg-primary/10 text-primary' : 'bg-muted text-muted-foreground'"
                        >
                            {{ accessLabel }}
                        </span>

                        <Button as-child variant="outline" size="sm">
                            <a :href="route('documents.export', { document: document.id })" download @click="exportMarkdown">
                                <Download />
                                <span class="sr-only sm:not-sr-only">Export .md</span>
                            </a>
                        </Button>

                        <Button v-if="can.share" size="sm" @click="shareOpen = true">
                            <Users />
                            Share<template v-if="shares.length"> · {{ shares.length }}</template>
                        </Button>
                    </div>

                    <p v-if="can.update && autosave.state.value === 'error'" class="px-2 text-sm text-destructive" role="alert">
                        {{ autosave.error.value }}
                    </p>

                    <EditorToolbar v-if="editor && can.update" :editor="editor" />

                    <p v-if="access !== 'owner'" class="flex items-center gap-2 px-2 text-sm text-muted-foreground">
                        <Eye v-if="!can.update" class="size-4" />
                        <span>
                            Shared by {{ owner.name }} ({{ owner.email }}).
                            <template v-if="!can.update">You can read this document but not change it.</template>
                        </span>
                    </p>
                </div>
            </header>

            <div class="flex-1 bg-muted/40 px-4 py-6 sm:py-10">
                <div
                    class="mx-auto min-h-[60vh] w-full max-w-4xl cursor-text rounded-lg border bg-background px-6 py-8 shadow-sm sm:px-14 sm:py-12"
                    @click.self="editor?.commands.focus('end')"
                >
                    <EditorContent :editor="editor" />
                </div>
            </div>
        </div>

        <ShareDialog v-if="can.share" v-model:open="shareOpen" :document-id="document.id" :owner="owner" :shares="shares" />
    </AppLayout>
</template>
