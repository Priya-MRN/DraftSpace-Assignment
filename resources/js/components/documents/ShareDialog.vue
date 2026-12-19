<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { DocumentShare, Person, SharePermission } from '@/types/documents';
import { router, useForm } from '@inertiajs/vue3';
import { LoaderCircle, X } from 'lucide-vue-next';

const props = defineProps<{
    documentId: number;
    owner: Person;
    shares: DocumentShare[];
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm<{ email: string; permission: SharePermission }>({
    email: '',
    permission: 'viewer',
});

const selectClass =
    'h-9 rounded-md border border-input bg-background px-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

function share(): void {
    form.post(route('documents.shares.store', { document: props.documentId }), {
        preserveScroll: true,
        preserveState: true,
        only: ['shares'],
        onSuccess: () => form.reset(),
    });
}

function changePermission(share: DocumentShare, permission: string): void {
    router.patch(
        route('documents.shares.update', { document: props.documentId, share: share.id }),
        { permission },
        { preserveScroll: true, preserveState: true, only: ['shares'] },
    );
}

function revoke(share: DocumentShare): void {
    router.delete(route('documents.shares.destroy', { document: props.documentId, share: share.id }), {
        preserveScroll: true,
        preserveState: true,
        only: ['shares'],
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Share document</DialogTitle>
                <DialogDescription>Give another DraftSpace user access. Viewers can read; editors can also change the document.</DialogDescription>
            </DialogHeader>

            <form class="grid gap-2" @submit.prevent="share">
                <Label for="share-email">Email address</Label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <Input
                        id="share-email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="off"
                        placeholder="bob@draftspace.test"
                        class="flex-1"
                        :aria-invalid="!!form.errors.email"
                        aria-describedby="share-email-error"
                    />
                    <div class="flex gap-2">
                        <select v-model="form.permission" aria-label="Permission" :class="selectClass">
                            <option value="viewer">Viewer</option>
                            <option value="editor">Editor</option>
                        </select>
                        <Button type="submit" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="animate-spin" />
                            Share
                        </Button>
                    </div>
                </div>
                <InputError id="share-email-error" :message="form.errors.email || form.errors.permission" />
            </form>

            <div class="mt-2">
                <h3 class="mb-2 text-sm font-medium">People with access</h3>
                <ul class="divide-y rounded-md border">
                    <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ owner.name }} (you)</p>
                            <p class="truncate text-xs text-muted-foreground">{{ owner.email }}</p>
                        </div>
                        <span class="text-sm text-muted-foreground">Owner</span>
                    </li>
                    <li v-for="share in shares" :key="share.id" class="flex items-center justify-between gap-3 px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ share.user.name }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ share.user.email }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <select
                                :value="share.permission"
                                :aria-label="`Permission for ${share.user.name}`"
                                :class="selectClass"
                                @change="changePermission(share, ($event.target as HTMLSelectElement).value)"
                            >
                                <option value="viewer">Viewer</option>
                                <option value="editor">Editor</option>
                            </select>
                            <Button variant="ghost" size="icon" :aria-label="`Remove access for ${share.user.name}`" @click="revoke(share)">
                                <X />
                            </Button>
                        </div>
                    </li>
                </ul>
                <p v-if="shares.length === 0" class="mt-2 text-sm text-muted-foreground">Not shared with anyone yet.</p>
            </div>
        </DialogContent>
    </Dialog>
</template>
