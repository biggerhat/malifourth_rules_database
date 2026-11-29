<script setup lang="ts">
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    rulesErrata: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
    generalErrata: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
});
</script>

<template>
    <SeoHead title="Errata" description="Official card errata and rules errata for Malifaux 4th Edition, organized by faction and release." />

    <div class="text-md mx-auto max-w-4xl px-2 leading-6 text-foreground sm:px-4">
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">Errata</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <!-- Card Errata Section -->
        <div class="mb-8">
            <h2 class="mb-4 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Card Errata</h2>
            <Link
                :href="route('errata.cards.index')"
                class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 transition-colors hover:bg-muted/50 sm:px-5 sm:py-4"
            >
                <div class="min-w-0">
                    <div class="text-sm font-medium sm:text-base">Browse Card Errata</div>
                    <div class="mt-0.5 text-xs text-muted-foreground">Errata organized by faction and card</div>
                </div>
                <ChevronRight class="ml-3 size-4 shrink-0 text-muted-foreground" />
            </Link>
        </div>

        <!-- Rules Errata Section -->
        <div v-if="props.rulesErrata.length" class="mb-8">
            <h2 class="mb-4 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Rules Errata</h2>
            <div class="space-y-2">
                <Link
                    v-for="batch in props.rulesErrata"
                    :key="batch.id"
                    :href="route('errata.batch', batch.slug)"
                    class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 transition-colors hover:bg-muted/50 sm:px-5 sm:py-4"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-medium sm:text-base">{{ batch.title }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">Published {{ batch.published_at }}</div>
                    </div>
                    <ChevronRight class="ml-3 size-4 shrink-0 text-muted-foreground" />
                </Link>
            </div>
        </div>

        <!-- General Errata Section -->
        <div v-if="props.generalErrata.length" class="mb-8">
            <h2 class="mb-4 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">General Errata</h2>
            <div class="space-y-2">
                <Link
                    v-for="errata in props.generalErrata"
                    :key="errata.id"
                    :href="route('errata.view', errata.slug)"
                    class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 transition-colors hover:bg-muted/50 sm:px-5 sm:py-4"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-medium sm:text-base">{{ errata.title }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">Published {{ errata.published_at }}</div>
                    </div>
                    <ChevronRight class="ml-3 size-4 shrink-0 text-muted-foreground" />
                </Link>
            </div>
        </div>

        <div v-if="!props.rulesErrata.length && !props.generalErrata.length" class="rounded-lg border border-dashed py-10 text-center">
            <p class="text-sm text-muted-foreground">No errata have been published yet.</p>
        </div>

        <ScrollToTop />
    </div>
</template>
