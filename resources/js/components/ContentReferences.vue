<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { type PropType } from 'vue';

interface ReferenceItem {
    title: string;
    type: string;
    url: string;
}

interface RevisionItem {
    title: string;
    published_at: string | null;
    published_by: string | null;
    change_notes: string | null;
    current: boolean;
    active: boolean;
    url: string;
}

defineProps({
    references: {
        type: Array as PropType<ReferenceItem[]>,
        required: false,
        default() {
            return [];
        },
    },
    referenced_by: {
        type: Array as PropType<ReferenceItem[]>,
        required: false,
        default() {
            return [];
        },
    },
    revision_history: {
        type: Array as PropType<RevisionItem[]>,
        required: false,
        default() {
            return [];
        },
    },
});

const typeBadgeClass = () => 'border border-border text-muted-foreground';
</script>

<template>
    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 print:hidden" v-if="references.length > 0 || referenced_by.length > 0">
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Referenced By</CardTitle>
            </CardHeader>
            <CardContent>
                <ul class="space-y-1" v-if="referenced_by.length > 0">
                    <li v-for="(item, idx) in referenced_by" :key="'by-' + idx">
                        <Link :href="item.url" class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm transition-colors hover:bg-muted">
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-[0.65rem] font-medium tracking-wide uppercase"
                                :class="typeBadgeClass()"
                            >
                                {{ item.type }}
                            </span>
                            <span v-html="item.title" class="truncate"></span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground italic">No items reference this.</p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">References</CardTitle>
            </CardHeader>
            <CardContent>
                <ul class="space-y-1" v-if="references.length > 0">
                    <li v-for="(item, idx) in references" :key="'ref-' + idx">
                        <Link :href="item.url" class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm transition-colors hover:bg-muted">
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-[0.65rem] font-medium tracking-wide uppercase"
                                :class="typeBadgeClass()"
                            >
                                {{ item.type }}
                            </span>
                            <span v-html="item.title" class="truncate"></span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground italic">No references found.</p>
            </CardContent>
        </Card>
    </div>

    <Card class="mt-4 print:hidden" v-if="revision_history.length > 1">
        <CardHeader class="pb-3">
            <CardTitle class="text-base">Revision History</CardTitle>
        </CardHeader>
        <CardContent>
            <ul class="space-y-1">
                <li v-for="(rev, idx) in revision_history" :key="'rev-' + idx">
                    <Link
                        v-if="!rev.active"
                        :href="rev.url"
                        class="flex items-center justify-between rounded-md px-2 py-1.5 text-sm transition-colors hover:bg-muted"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="shrink-0 text-xs text-muted-foreground tabular-nums">v{{ revision_history.length - idx }}</span>
                            <span v-html="rev.title" class="truncate"></span>
                            <span v-if="rev.current" class="shrink-0 rounded bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary"
                                >Current</span
                            >
                        </div>
                        <div class="ml-4 shrink-0 text-xs text-muted-foreground">
                            <span v-if="rev.published_at">{{ rev.published_at }}</span>
                            <span v-if="rev.published_by"> by {{ rev.published_by }}</span>
                            <span v-if="rev.change_notes" class="ml-2 italic">&mdash; {{ rev.change_notes }}</span>
                        </div>
                    </Link>
                    <div v-else class="flex items-center justify-between rounded-md bg-muted px-2 py-1.5 text-sm font-medium">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="shrink-0 text-xs text-muted-foreground tabular-nums">v{{ revision_history.length - idx }}</span>
                            <span v-html="rev.title" class="truncate"></span>
                            <span v-if="rev.current" class="shrink-0 rounded bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary"
                                >Current</span
                            >
                        </div>
                        <div class="ml-4 shrink-0 text-xs text-muted-foreground">
                            <span v-if="rev.published_at">{{ rev.published_at }}</span>
                            <span v-if="rev.published_by"> by {{ rev.published_by }}</span>
                            <span v-if="rev.change_notes" class="ml-2 italic">&mdash; {{ rev.change_notes }}</span>
                        </div>
                    </div>
                </li>
            </ul>
        </CardContent>
    </Card>
</template>
