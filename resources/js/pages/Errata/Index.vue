<script setup lang="ts">
import ScrollToTop from "@/components/ScrollToTop.vue";
import SeoHead from "@/components/SeoHead.vue";
import { ChevronRight } from "lucide-vue-next";

const props = defineProps({
    rulesErrata: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        }
    },
    generalErrata: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        }
    },
});
</script>

<template>
    <SeoHead
        title="Errata"
        description="Official card errata and rules errata for Malifaux 4th Edition, organized by faction and release."
    />

    <div class="max-w-4xl mx-auto px-2 sm:px-4 text-foreground leading-6 text-md">
        <div class="w-full max-w-2xl mx-auto text-center py-4">
            <img src='/Images/page_banner_top.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-medium text-balance my-1">Errata</h1>
            <img src='/Images/page_banner_bottom.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
        </div>

        <!-- Card Errata Section -->
        <div class="mb-8">
            <h2 class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary mb-4 pb-2 border-b border-border">Card Errata</h2>
            <Link
                :href="route('errata.cards.index')"
                class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 sm:px-5 sm:py-4 hover:bg-muted/50 transition-colors"
            >
                <div class="min-w-0">
                    <div class="text-sm sm:text-base font-medium">Browse Card Errata</div>
                    <div class="text-xs text-muted-foreground mt-0.5">Errata organized by faction and card</div>
                </div>
                <ChevronRight class="size-4 shrink-0 text-muted-foreground ml-3" />
            </Link>
        </div>

        <!-- Rules Errata Section -->
        <div v-if="props.rulesErrata.length" class="mb-8">
            <h2 class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary mb-4 pb-2 border-b border-border">Rules Errata</h2>
            <div class="space-y-2">
                <Link
                    v-for="batch in props.rulesErrata"
                    :key="batch.id"
                    :href="route('errata.batch', batch.slug)"
                    class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 sm:px-5 sm:py-4 hover:bg-muted/50 transition-colors"
                >
                    <div class="min-w-0">
                        <div class="text-sm sm:text-base font-medium">{{ batch.title }}</div>
                        <div class="text-xs text-muted-foreground mt-0.5">Published {{ batch.published_at }}</div>
                    </div>
                    <ChevronRight class="size-4 shrink-0 text-muted-foreground ml-3" />
                </Link>
            </div>
        </div>

        <!-- General Errata Section -->
        <div v-if="props.generalErrata.length" class="mb-8">
            <h2 class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary mb-4 pb-2 border-b border-border">General Errata</h2>
            <div class="space-y-2">
                <Link
                    v-for="errata in props.generalErrata"
                    :key="errata.id"
                    :href="route('errata.view', errata.slug)"
                    class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 sm:px-5 sm:py-4 hover:bg-muted/50 transition-colors"
                >
                    <div class="min-w-0">
                        <div class="text-sm sm:text-base font-medium">{{ errata.title }}</div>
                        <div class="text-xs text-muted-foreground mt-0.5">Published {{ errata.published_at }}</div>
                    </div>
                    <ChevronRight class="size-4 shrink-0 text-muted-foreground ml-3" />
                </Link>
            </div>
        </div>

        <div v-if="!props.rulesErrata.length && !props.generalErrata.length" class="rounded-lg border border-dashed py-10 text-center">
            <p class="text-sm text-muted-foreground">No errata have been published yet.</p>
        </div>

        <ScrollToTop />
    </div>
</template>
