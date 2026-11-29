<script setup lang="ts">
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    factions: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
});

const factionLogos: Record<string, string> = {
    arcanists: '/Images/Logos/M4E-Logo_Arcanists-B.webp',
    bayou: '/Images/Logos/M4E-Logo_Bayou-B.webp',
    guild: '/Images/Logos/M4E-Logo_Guild-B.webp',
    explorers_society: '/Images/Logos/M4E-Logo_Explorers-B.webp',
    neverborn: '/Images/Logos/M4E-Logo_Neverborn-B.webp',
    outcasts: '/Images/Logos/M4E-Logo_Outcasts-B.webp',
    resurrectionists: '/Images/Logos/M4E-Logo_Resurrectionists-B.webp',
    ten_thunders: '/Images/Logos/M4E-Logo_Ten-Thunders-B.webp',
};
</script>

<template>
    <SeoHead title="Card Errata" description="Browse Malifaux 4th Edition card errata by faction." />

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

        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">Card Errata</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <div v-for="faction in props.factions" :key="faction.value" class="mb-8">
            <h2 class="mb-4 flex items-center gap-2 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">
                <img v-if="factionLogos[faction.value]" :src="factionLogos[faction.value]" alt="" class="h-4 w-auto" />
                {{ faction.label }}
            </h2>
            <div class="space-y-3">
                <div v-for="card in faction.cards" :key="card.slug" class="rounded-lg border border-border bg-card px-4 py-3 sm:px-5 sm:py-4">
                    <Link
                        :href="route('errata.cards.view', card.slug)"
                        class="flex items-center justify-between transition-colors hover:text-primary"
                    >
                        <div class="text-sm font-medium sm:text-base">{{ card.card_name }}</div>
                        <ChevronRight class="ml-3 size-4 shrink-0 text-muted-foreground" />
                    </Link>
                    <ul v-if="card.entry_summaries?.length" class="mt-2 space-y-1 border-l border-border pl-4">
                        <li v-for="(summary, index) in card.entry_summaries" :key="index" class="text-xs text-muted-foreground">
                            {{ summary }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div v-if="!props.factions.length" class="rounded-lg border border-dashed py-10 text-center">
            <p class="text-sm text-muted-foreground">No card errata have been published yet.</p>
        </div>

        <ScrollToTop />
    </div>
</template>
