<script setup lang="ts">
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { Link } from '@inertiajs/vue3';

interface TransparencyEntry {
    type: string;
    type_label: string;
    title: string;
    url: string;
    published_at: string;
    published_by: string | null;
    approved_by: string | null;
    change_notes: string | null;
}

interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    entries: TransparencyEntry[];
    pagination: Pagination;
}>();

const typeStyles: Record<string, string> = {
    page: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    section: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    index: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    errata: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
    card_errata: 'bg-violet-500/10 text-violet-700 dark:text-violet-400',
    faq: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
    season: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
    season_page: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
    strategy: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
    scheme: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
};
</script>

<template>
    <SeoHead
        title="Transparency Log"
        description="A public record of who approved and published every currently-live rules page, errata, and FAQ on this site."
    />

    <div class="text-md mx-auto max-w-3xl px-2 leading-6 text-foreground sm:px-4">
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">Transparency Log</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <p class="mx-auto mb-6 max-w-xl text-center text-sm text-muted-foreground">
            Every piece of content on this site goes through review before it goes live. This is the public record of who approved and published each
            currently-live version, and when.
        </p>

        <div v-if="props.entries.length" class="space-y-2">
            <div v-for="entry in props.entries" :key="entry.type + entry.url" class="block rounded-lg border bg-card px-4 py-3 sm:px-5 sm:py-4">
                <div class="mb-1 flex flex-wrap items-center gap-2">
                    <span
                        :class="[
                            'rounded px-1.5 py-0.5 text-[0.65rem] font-medium tracking-wide uppercase',
                            typeStyles[entry.type] ?? 'bg-muted text-muted-foreground',
                        ]"
                    >
                        {{ entry.type_label }}
                    </span>
                    <span class="text-xs text-muted-foreground">Published {{ entry.published_at }}</span>
                </div>
                <Link :href="entry.url" class="text-sm font-medium hover:underline sm:text-base">{{ entry.title }}</Link>
                <p v-if="entry.change_notes" class="mt-1 line-clamp-2 text-xs text-muted-foreground sm:text-sm">{{ entry.change_notes }}</p>
                <div class="mt-2 flex items-center gap-3 text-xs text-muted-foreground">
                    <span v-if="entry.approved_by">Approved by {{ entry.approved_by }}</span>
                    <span v-if="entry.published_by">Published by {{ entry.published_by }}</span>
                </div>
            </div>
        </div>

        <div v-else class="rounded-lg border border-dashed py-10 text-center">
            <p class="text-sm text-muted-foreground">No published content yet.</p>
        </div>

        <div v-if="props.pagination.last_page > 1" class="mt-6 flex items-center justify-center gap-2 print:hidden">
            <Link
                v-if="props.pagination.current_page > 1"
                :href="route('transparency.index', { page: props.pagination.current_page - 1 })"
                class="rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted/50"
            >
                Newer
            </Link>
            <span class="text-xs text-muted-foreground">Page {{ props.pagination.current_page }} of {{ props.pagination.last_page }}</span>
            <Link
                v-if="props.pagination.current_page < props.pagination.last_page"
                :href="route('transparency.index', { page: props.pagination.current_page + 1 })"
                class="rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted/50"
            >
                Older
            </Link>
        </div>

        <ScrollToTop />
    </div>
</template>
