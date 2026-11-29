<script setup lang="ts">
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft } from 'lucide-vue-next';

const props = defineProps({
    batch: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <SeoHead :title="props.batch.title" :description="`Errata and rule changes published in ${props.batch.title}.`" />

    <div class="text-md mx-auto max-w-4xl px-2 leading-6 text-foreground sm:px-4">
        <!-- Back link -->
        <div class="mb-2 pt-4">
            <Link
                :href="route('errata.index')"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-primary"
            >
                <ChevronLeft class="size-4" />
                Errata
            </Link>
        </div>

        <!-- Banner -->
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">{{ props.batch.title }}</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <!-- Release Notes -->
        <div
            v-if="props.batch.release_notes && props.batch.release_notes.length > 0"
            class="mb-8 rounded-md border-t-2 border-primary bg-card shadow-sm"
        >
            <div class="p-6">
                <ParsedContent :content="props.batch.release_notes" />
            </div>
            <div class="border-t border-border px-6 py-3 text-right text-xs text-muted-foreground">
                Published {{ props.batch.published_at }} by {{ props.batch.published_by }}
            </div>
        </div>

        <!-- Item Change Notes -->
        <div v-if="props.batch.item_change_notes.length" class="mb-8 space-y-4">
            <h2 class="border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Changes</h2>
            <div
                v-for="(item, idx) in props.batch.item_change_notes"
                :key="idx"
                class="space-y-2 rounded-md border-t-2 border-primary bg-card p-6 shadow-sm"
            >
                <h3 class="font-medium" v-html="item.title"></h3>
                <div class="text-sm text-muted-foreground">
                    <ParsedContent :content="item.change_notes" />
                </div>
            </div>
        </div>

        <ScrollToTop />
    </div>
</template>
