<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { timeAgo } from '@/lib/time';
import type { ReviewRow, WorkflowNotification } from '@/types/review';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    queue: { review: ReviewRow[]; changes: ReviewRow[]; ready: ReviewRow[]; mine: ReviewRow[] };
    notifications: WorkflowNotification[];
}>();

const tabs = [
    { key: 'review', label: 'Needs review', empty: 'Nothing is waiting for your review.' },
    { key: 'changes', label: 'Changes requested', empty: 'No change requests.' },
    { key: 'ready', label: 'Ready to publish', empty: 'Nothing approved and waiting to be published.' },
    { key: 'mine', label: 'My submissions', empty: "You haven't submitted anything that's still open." },
] as const;

type TabKey = (typeof tabs)[number]['key'];

const active = ref<TabKey>(tabs.find((t) => props.queue[t.key].length)?.key ?? 'review');
const search = ref('');
const selected = ref<number[]>([]);

const rows = (key: TabKey) => {
    const q = search.value.trim().toLowerCase();
    return props.queue[key].filter((r) => !q || [r.title, r.type, r.submitted_by, r.change_notes_text].some((v) => v?.toLowerCase().includes(q)));
};

const unread = computed(() => props.notifications.filter((n) => !n.read_at).length);

const allSelected = computed(() => rows('ready').length > 0 && rows('ready').every((r) => selected.value.includes(r.id)));
const toggleAll = () => (selected.value = allSelected.value ? [] : rows('ready').map((r) => r.id));

const publishSelected = () => {
    if (!selected.value.length) return;
    router.post(route('admin.approvals.publish'), { ids: selected.value }, { onSuccess: () => (selected.value = []) });
};

const markRead = () => router.post(route('admin.approvals.notifications.read'), {}, { preserveScroll: true });

const describe = (n: WorkflowNotification) => {
    const { kind, by, title } = n.data;
    if (kind === 'review_requested') return `${by ?? 'Someone'} submitted “${title}” for review`;
    if (kind === 'approved') return `${by ?? 'A reviewer'} approved “${title}”`;
    return `${by ?? 'A reviewer'} requested changes on “${title}”`;
};
</script>

<template>
    <Head title="Review queue - Admin" />

    <div class="container mx-auto mt-6 grid gap-6 px-2 lg:grid-cols-[1fr_20rem]">
        <div>
            <div class="flex items-center justify-between gap-2 pb-4">
                <h1 class="text-xl font-semibold">Review queue</h1>
                <Input v-model="search" class="max-w-xs" placeholder="Search title, type, author…" aria-label="Search the queue" />
            </div>

            <Tabs v-model="active">
                <TabsList class="flex h-auto flex-wrap">
                    <TabsTrigger v-for="tab in tabs" :key="tab.key" :value="tab.key">
                        {{ tab.label }}
                        <span class="ml-1.5 rounded-full bg-muted px-1.5 text-xs text-muted-foreground">{{ queue[tab.key].length }}</span>
                    </TabsTrigger>
                </TabsList>

                <TabsContent v-for="tab in tabs" :key="tab.key" :value="tab.key">
                    <div v-if="tab.key === 'ready' && queue.ready.length" class="mb-2 flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm"
                            ><input type="checkbox" :checked="allSelected" @change="toggleAll" /> Select all</label
                        >
                        <Button size="sm" :disabled="!selected.length" @click="publishSelected">Publish {{ selected.length || '' }} selected</Button>
                    </div>

                    <div class="rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead v-if="tab.key === 'ready'" class="w-8"><span class="sr-only">Select</span></TableHead>
                                    <TableHead>Item</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Submitted</TableHead>
                                    <TableHead>Notes</TableHead>
                                    <TableHead class="text-right">Open</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="row in rows(tab.key)" :key="row.id">
                                    <TableCell v-if="tab.key === 'ready'">
                                        <input v-model="selected" type="checkbox" :value="row.id" :aria-label="`Select ${row.title}`" />
                                    </TableCell>
                                    <TableCell>
                                        <Link :href="route('admin.approvals.show', row.id)" class="font-medium hover:underline">{{ row.title }}</Link>
                                        <div class="text-xs text-muted-foreground">{{ row.type }}</div>
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge :status="row.status" />
                                        <div v-if="row.self_approved" class="mt-0.5 text-xs text-muted-foreground">self-approved</div>
                                    </TableCell>
                                    <TableCell class="text-sm">
                                        {{ row.submitted_by ?? 'unknown' }}
                                        <div class="text-xs text-muted-foreground">{{ timeAgo(row.submitted_at) }}</div>
                                    </TableCell>
                                    <TableCell class="max-w-xs text-sm">
                                        <p v-if="row.status === 'rejected'" class="line-clamp-2 text-destructive">{{ row.rejection_reason }}</p>
                                        <p v-else class="line-clamp-2 text-muted-foreground">{{ row.change_notes_text || '—' }}</p>
                                    </TableCell>
                                    <TableCell class="text-right whitespace-nowrap">
                                        <Button as-child size="sm" variant="outline">
                                            <Link :href="route('admin.approvals.show', row.id)">{{
                                                row.can_approve && row.status !== 'approved' ? 'Review' : 'View'
                                            }}</Link>
                                        </Button>
                                        <Button v-if="row.edit_url && row.status !== 'approved'" as-child size="sm" variant="ghost">
                                            <Link :href="row.edit_url">Edit</Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="!rows(tab.key).length">
                                    <TableCell :colspan="tab.key === 'ready' ? 6 : 5" class="h-24 text-center text-muted-foreground">
                                        {{ search ? 'No matches.' : tab.empty }}
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </TabsContent>
            </Tabs>
        </div>

        <aside aria-label="Notifications">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="flex items-center gap-1.5 text-sm font-semibold">
                    <Bell class="h-4 w-4" /> Activity
                    <span v-if="unread" class="rounded-full bg-primary px-1.5 text-xs text-primary-foreground">{{ unread }}</span>
                </h2>
                <Button v-if="unread" variant="ghost" size="sm" @click="markRead">Mark all read</Button>
            </div>
            <ul class="divide-y rounded-md border text-sm">
                <li v-for="n in notifications" :key="n.id" :class="n.read_at ? '' : 'bg-primary/5'">
                    <Link :href="n.data.url" class="block p-2.5 hover:bg-accent">
                        <span>{{ describe(n) }}</span>
                        <span v-if="n.data.reason" class="mt-0.5 line-clamp-2 block text-xs text-muted-foreground">“{{ n.data.reason }}”</span>
                        <span class="mt-0.5 block text-xs text-muted-foreground">{{ timeAgo(n.created_at) }}</span>
                    </Link>
                </li>
                <li v-if="!notifications.length" class="p-3 text-muted-foreground">No activity yet.</li>
            </ul>
        </aside>
    </div>
</template>
