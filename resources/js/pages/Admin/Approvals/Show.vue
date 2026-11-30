<script setup lang="ts">
import ContentDiff from '@/components/ContentDiff.vue';
import InputError from '@/components/InputError.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { timeAgo } from '@/lib/time';
import type { ReviewField, ReviewRow } from '@/types/review';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, MessageSquareWarning, Pencil, Rocket } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    approval: ReviewRow & { change_notes: unknown[]; is_published: boolean; is_new: boolean };
    fields: ReviewField[];
}>();

const changed = computed(() => props.fields.filter((f) => f.changed));
const unchanged = computed(() => props.fields.filter((f) => !f.changed));

const actionable = computed(() => props.approval.can_approve && !props.approval.is_published && props.approval.status !== 'approved');
const selfSubmitted = computed(() => props.approval.is_mine);

const approveForm = useForm({ approved: true, internal_notes: props.approval.internal_notes ?? '' });
const rejectForm = useForm({ approved: false, reason: '' });
const rejectOpen = ref(false);

const approve = () => approveForm.post(route('admin.approvals.update', props.approval.id));
const requestChanges = () =>
    rejectForm.post(route('admin.approvals.update', props.approval.id), {
        onSuccess: () => (rejectOpen.value = false),
    });
const publish = () => router.post(route('admin.approvals.publish'), { ids: [props.approval.id] });
</script>

<template>
    <Head :title="`Review: ${approval.title} - Admin`" />

    <div class="container mx-auto mt-6 max-w-4xl space-y-4 px-2">
        <Link :href="route('admin.approvals.index')" class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
            <ArrowLeft class="h-4 w-4" /> Review queue
        </Link>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <CardTitle class="text-xl">{{ approval.title }}</CardTitle>
                        <CardDescription>
                            {{ approval.type }} · {{ approval.is_new ? 'new' : 'edit' }} · submitted by {{ approval.submitted_by ?? 'unknown' }}
                            {{ timeAgo(approval.submitted_at) }}
                        </CardDescription>
                    </div>
                    <StatusBadge :status="approval.is_published ? 'published' : approval.status" />
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <Alert v-if="approval.status === 'rejected'" variant="destructive">
                    <MessageSquareWarning class="h-4 w-4" />
                    <AlertDescription>
                        <p class="font-medium">Changes requested by {{ approval.reviewed_by ?? 'a reviewer' }} {{ timeAgo(approval.reviewed_at) }}</p>
                        <p class="mt-1 whitespace-pre-line">{{ approval.rejection_reason }}</p>
                    </AlertDescription>
                </Alert>

                <Alert v-if="selfSubmitted && actionable">
                    <AlertDescription>You submitted this change yourself. Approving it will be recorded as a self-approval.</AlertDescription>
                </Alert>
                <p v-if="approval.status === 'approved'" class="text-sm text-muted-foreground">
                    Approved by {{ approval.reviewed_by ?? 'unknown' }} {{ timeAgo(approval.reviewed_at) }}
                    <span v-if="approval.self_approved" class="ml-1 rounded bg-muted px-1.5 py-0.5 text-xs">self-approved</span>
                </p>

                <section v-if="approval.change_notes.length">
                    <h2 class="mb-1 text-sm font-semibold">Change notes</h2>
                    <div class="rounded border bg-muted/30 p-3"><ParsedContent :content="approval.change_notes" /></div>
                </section>

                <section>
                    <h2 class="mb-2 text-sm font-semibold">{{ approval.is_new ? 'Content' : `Changes (${changed.length})` }}</h2>
                    <p v-if="!changed.length" class="text-sm text-muted-foreground">No text differences from the published version.</p>
                    <div v-for="field in changed" :key="field.key" class="mb-4">
                        <h3 class="mb-1 text-sm font-medium">{{ field.label }}</h3>
                        <ContentDiff :before="field.before" :after="field.after" />
                    </div>
                    <details v-if="unchanged.length && !approval.is_new" class="text-sm text-muted-foreground">
                        <summary class="cursor-pointer">{{ unchanged.length }} unchanged field{{ unchanged.length === 1 ? '' : 's' }}</summary>
                        <ul class="mt-1 list-disc pl-5">
                            <li v-for="field in unchanged" :key="field.key">{{ field.label }}</li>
                        </ul>
                    </details>
                </section>

                <section v-if="actionable" class="space-y-1.5">
                    <Label for="internal_notes">Internal notes (optional)</Label>
                    <Textarea id="internal_notes" v-model="approveForm.internal_notes" placeholder="Only visible to admins" />
                    <InputError :message="approveForm.errors.internal_notes" />
                </section>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t pt-4">
                    <Button v-if="approval.edit_url && !approval.is_published" as-child variant="outline">
                        <Link :href="approval.edit_url"><Pencil class="mr-1 h-4 w-4" /> Edit</Link>
                    </Button>
                    <template v-if="actionable">
                        <Button variant="outline" @click="rejectOpen = true"><MessageSquareWarning class="mr-1 h-4 w-4" /> Request changes</Button>
                        <Button :disabled="approveForm.processing" @click="approve"><Check class="mr-1 h-4 w-4" /> Approve</Button>
                    </template>
                    <Button v-if="approval.status === 'approved' && approval.can_publish && !approval.is_published" @click="publish">
                        <Rocket class="mr-1 h-4 w-4" /> Publish
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Dialog v-model:open="rejectOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Request changes</DialogTitle>
                    <DialogDescription>Tell the author what needs to change. They'll be notified and the item goes back to them.</DialogDescription>
                </DialogHeader>
                <Label for="reason" class="sr-only">Reason</Label>
                <Textarea id="reason" v-model="rejectForm.reason" class="min-h-32" placeholder="What should be changed?" />
                <InputError :message="rejectForm.errors.reason" />
                <DialogFooter>
                    <Button variant="outline" @click="rejectOpen = false">Cancel</Button>
                    <Button :disabled="!rejectForm.reason.trim() || rejectForm.processing" @click="requestChanges">Send</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
