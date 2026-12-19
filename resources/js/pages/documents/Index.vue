<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { timeAgo } from '@/lib/time';
import type { BreadcrumbItem } from '@/types';
import type { OwnedDocumentSummary, SharedDocumentSummary } from '@/types/documents';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { EllipsisVertical, FileText, LoaderCircle, Pencil, Plus, Trash2, Upload, Users } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    owned: OwnedDocumentSummary[];
    shared: SharedDocumentSummary[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Documents', href: route('dashboard') }];

// --- Create -----------------------------------------------------------------
const creating = ref(false);

function createDocument(): void {
    router.post(route('documents.store'), {}, { onStart: () => (creating.value = true), onFinish: () => (creating.value = false) });
}

// --- Import -----------------------------------------------------------------
const fileInput = ref<HTMLInputElement | null>(null);
const importForm = useForm<{ file: File | null }>({ file: null });
const MAX_IMPORT_BYTES = 1024 * 1024;

function importFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = ''; // allow choosing the same file again
    if (!file) return;

    importForm.clearErrors();
    // Fail fast in the browser; the server validates the same rules again.
    if (!/\.(txt|md|markdown)$/i.test(file.name)) {
        importForm.setError('file', 'Only .txt and .md files can be imported.');
        return;
    }
    if (file.size > MAX_IMPORT_BYTES) {
        importForm.setError('file', 'The file is too large (limit: 1 MB).');
        return;
    }

    importForm.file = file;
    importForm.post(route('documents.import'), { forceFormData: true, onFinish: () => importForm.reset() });
}

// --- Rename -----------------------------------------------------------------
const renaming = ref<OwnedDocumentSummary | null>(null);
const renameForm = useForm({ title: '' });

function startRename(document: OwnedDocumentSummary): void {
    renaming.value = document;
    renameForm.clearErrors();
    renameForm.title = document.title;
}

function rename(): void {
    if (!renaming.value) return;
    renameForm.patch(route('documents.update', { document: renaming.value.id }), {
        preserveScroll: true,
        onSuccess: () => (renaming.value = null),
    });
}

// --- Delete -----------------------------------------------------------------
const deleting = ref<OwnedDocumentSummary | null>(null);
const deleteInProgress = ref(false);

function destroy(): void {
    if (!deleting.value) return;
    router.delete(route('documents.destroy', { document: deleting.value.id }), {
        preserveScroll: true,
        onStart: () => (deleteInProgress.value = true),
        onFinish: () => {
            deleteInProgress.value = false;
            deleting.value = null;
        },
    });
}

const cardClass =
    'group relative flex flex-col gap-3 rounded-lg border bg-card p-4 shadow-sm transition-shadow focus-within:ring-2 focus-within:ring-ring hover:shadow-md';
</script>

<template>
    <Head title="Documents" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8 p-4 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Documents</h1>
                    <p class="text-sm text-muted-foreground">Write, import and share documents.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".txt,.md,.markdown,text/plain,text/markdown"
                        class="sr-only"
                        tabindex="-1"
                        aria-hidden="true"
                        @change="importFile"
                    />
                    <Button variant="outline" :disabled="importForm.processing" @click="fileInput?.click()">
                        <LoaderCircle v-if="importForm.processing" class="animate-spin" />
                        <Upload v-else />
                        Import file
                    </Button>
                    <Button :disabled="creating" @click="createDocument">
                        <LoaderCircle v-if="creating" class="animate-spin" />
                        <Plus v-else />
                        New document
                    </Button>
                </div>
            </div>

            <div class="-mt-4 text-right text-xs text-muted-foreground">
                Import supports .txt and .md files up to 1 MB. Each file becomes a new document.
                <p v-if="importForm.errors.file" class="mt-1 text-sm font-medium text-destructive" role="alert">{{ importForm.errors.file }}</p>
            </div>

            <section aria-labelledby="owned-heading">
                <h2 id="owned-heading" class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-muted-foreground">
                    My documents <span class="rounded-full bg-muted px-2 py-0.5 text-xs">{{ owned.length }}</span>
                </h2>

                <div v-if="owned.length === 0" class="rounded-lg border border-dashed p-10 text-center">
                    <FileText class="mx-auto mb-3 size-8 text-muted-foreground" />
                    <p class="font-medium">No documents yet</p>
                    <p class="mb-4 text-sm text-muted-foreground">Start a blank document or import a .txt or .md file.</p>
                    <Button :disabled="creating" @click="createDocument"><Plus /> New document</Button>
                </div>

                <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="document in owned" :key="document.id" :class="cardClass">
                        <div class="flex items-start gap-3">
                            <FileText class="mt-0.5 size-5 shrink-0 text-primary" />
                            <Link
                                :href="route('documents.show', { document: document.id })"
                                class="min-w-0 flex-1 break-words font-medium leading-snug after:absolute after:inset-0 focus:outline-none"
                            >
                                {{ document.title }}
                            </Link>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="relative z-10 -mr-2 -mt-1.5 size-8"
                                        :aria-label="`Actions for ${document.title}`"
                                    >
                                        <EllipsisVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem @select="startRename(document)"><Pencil class="mr-2 size-4" /> Rename</DropdownMenuItem>
                                    <DropdownMenuItem class="text-destructive focus:text-destructive" @select="deleting = document">
                                        <Trash2 class="mr-2 size-4" /> Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span>Edited {{ timeAgo(document.updated_at) }}</span>
                            <span
                                v-if="document.shares_count > 0"
                                class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 font-medium text-primary"
                            >
                                <Users class="size-3" /> Shared with {{ document.shares_count }}
                            </span>
                            <span v-else class="rounded-full bg-muted px-2 py-0.5">Private</span>
                        </div>
                    </li>
                </ul>
            </section>

            <section aria-labelledby="shared-heading">
                <h2 id="shared-heading" class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-muted-foreground">
                    Shared with me <span class="rounded-full bg-muted px-2 py-0.5 text-xs">{{ shared.length }}</span>
                </h2>

                <p v-if="shared.length === 0" class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Documents other people share with you will appear here.
                </p>

                <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="document in shared" :key="document.id" :class="[cardClass, 'border-l-4 border-l-amber-400']">
                        <div class="flex items-start gap-3">
                            <Users class="mt-0.5 size-5 shrink-0 text-amber-600" />
                            <Link
                                :href="route('documents.show', { document: document.id })"
                                class="min-w-0 flex-1 break-words font-medium leading-snug after:absolute after:inset-0 focus:outline-none"
                            >
                                {{ document.title }}
                            </Link>
                        </div>
                        <p class="truncate text-xs text-muted-foreground">Owner: {{ document.owner.name }} · {{ document.owner.email }}</p>
                        <div class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span>Edited {{ timeAgo(document.updated_at) }}</span>
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-900 dark:bg-amber-900/40 dark:text-amber-200">
                                {{ document.permission === 'editor' ? 'Can edit' : 'View only' }}
                            </span>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <Dialog :open="renaming !== null" @update:open="(value) => !value && (renaming = null)">
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="rename">
                    <DialogHeader>
                        <DialogTitle>Rename document</DialogTitle>
                        <DialogDescription>Choose a new title for this document.</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="rename-title">Title</Label>
                        <Input id="rename-title" v-model="renameForm.title" required maxlength="255" autofocus />
                        <InputError :message="renameForm.errors.title" />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button type="button" variant="outline" @click="renaming = null">Cancel</Button>
                        <Button type="submit" :disabled="renameForm.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog :open="deleting !== null" @update:open="(value) => !value && (deleting = null)">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete this document?</DialogTitle>
                    <DialogDescription>
                        "{{ deleting?.title }}" will be deleted for you and everyone it is shared with. This cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button variant="outline" @click="deleting = null">Cancel</Button>
                    <Button variant="destructive" :disabled="deleteInProgress" @click="destroy">Delete</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
