<script setup lang="ts">
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { Link } from '@inertiajs/vue3';
import { Rss } from 'lucide-vue-next';

interface ChangelogEntry {
    type: string;
    type_label: string;
    title: string;
    excerpt: string | null;
    url: string;
    published_at: string;
}

interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    entries: ChangelogEntry[];
    pagination: Pagination;
}>();

const typeStyles: Record<string, string> = {
    errata: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
    faq: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
    card_errata: 'bg-violet-500/10 text-violet-700 dark:text-violet-400',
};
</script>

<template>
    <SeoHead title="Changelog" description="Recent errata, FAQ, and card errata updates to the Malifaux 4th Edition rules." />

    <div class="text-md mx-auto max-w-3xl px-2 leading-6 text-foreground sm:px-4">
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">Changelog</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <div class="mb-4 flex justify-end print:hidden">
            <a
                :href="route('changelog.feed')"
                class="inline-flex items-center gap-1.5 text-xs text-muted-foreground transition-colors hover:text-foreground"
            >
                <Rss class="size-3.5" />
                RSS feed
            </a>
        </div>

        <div v-if="props.entries.length" class="space-y-2">
            <Link
                v-for="entry in props.entries"
                :key="entry.type + entry.url"
                :href="entry.url"
                class="block rounded-lg border bg-card px-4 py-3 transition-colors hover:bg-muted/50 sm:px-5 sm:py-4"
            >
                <div class="mb-1 flex items-center gap-2">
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
                <div class="text-sm font-medium sm:text-base">{{ entry.title }}</div>
                <p v-if="entry.excerpt" class="mt-1 line-clamp-2 text-xs text-muted-foreground sm:text-sm">{{ entry.excerpt }}</p>
            </Link>
        </div>

        <div v-else class="rounded-lg border border-dashed py-10 text-center">
            <p class="text-sm text-muted-foreground">No updates have been published yet.</p>
        </div>

        <div v-if="props.pagination.last_page > 1" class="mt-6 flex items-center justify-center gap-2 print:hidden">
            <Link
                v-if="props.pagination.current_page > 1"
                :href="route('changelog.index', { page: props.pagination.current_page - 1 })"
                class="rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted/50"
            >
                Newer
            </Link>
            <span class="text-xs text-muted-foreground">Page {{ props.pagination.current_page }} of {{ props.pagination.last_page }}</span>
            <Link
                v-if="props.pagination.current_page < props.pagination.last_page"
                :href="route('changelog.index', { page: props.pagination.current_page + 1 })"
                class="rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted/50"
            >
                Older
            </Link>
        </div>

        <ScrollToTop />
    </div>
</template>
