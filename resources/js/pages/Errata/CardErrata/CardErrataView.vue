<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import CardFlip from '@/components/CardFlip.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft, Printer } from 'lucide-vue-next';

const printPage = () => window.print();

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

const props = defineProps({
    faction: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    faction_label: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    card_name: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    slug: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    front_image: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    back_image: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    entries: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
    published_at: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    published_by: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    viewing_old_version: {
        type: Boolean,
        required: false,
        default() {
            return false;
        },
    },
    current_version_url: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    changes: {
        type: Array as PropType<VersionChange[]>,
        required: false,
        default() {
            return [];
        },
    },
});
</script>

<template>
    <SeoHead
        :title="`${props.card_name} Errata`"
        :description="`Card errata for ${props.card_name} (${props.faction_label})`"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div class="text-md mx-auto max-w-4xl px-2 leading-6 text-foreground sm:px-4">
        <OldVersionNotice v-if="props.viewing_old_version" :current-version-url="props.current_version_url" :changes="props.changes" class="mb-4" />

        <!-- Back link -->
        <div class="mb-2 flex items-center justify-between pt-4 print:hidden">
            <Link
                :href="route('errata.cards.index')"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-primary"
            >
                <ChevronLeft class="size-4" />
                Card Errata
            </Link>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1.5 text-sm font-medium transition-colors hover:bg-muted/50"
                @click="printPage"
            >
                <Printer class="size-4" />
                Print
            </button>
        </div>

        <!-- Banner -->
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">{{ props.card_name }}</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>
        <p class="-mt-2 mb-4 flex items-center justify-center gap-2 text-center text-[0.65rem] font-medium tracking-[0.18em] text-primary uppercase">
            <img v-if="factionLogos[props.faction]" :src="factionLogos[props.faction]" alt="" width="40" height="16" class="h-4 w-auto" />
            {{ props.faction_label }}
        </p>

        <div class="mb-8 rounded-md border-t-2 border-primary bg-card shadow-sm">
            <div class="grid grid-cols-1 items-start gap-6 p-6 md:grid-cols-2">
                <div class="space-y-6">
                    <div v-for="(entry, index) in props.entries" :key="entry.id ?? index" :class="index > 0 ? 'border-t border-border pt-6' : ''">
                        <h3 class="mb-2 font-medium">Errata {{ index + 1 }}</h3>
                        <div v-if="entry.what_changed?.length" class="mb-3">
                            <div class="mb-1 text-xs font-semibold text-muted-foreground uppercase">What Changed</div>
                            <ParsedContent :content="entry.what_changed" />
                        </div>
                        <div v-if="entry.what_it_was?.length" class="mb-3">
                            <div class="mb-1 text-xs font-semibold text-muted-foreground uppercase">What It Was</div>
                            <ParsedContent :content="entry.what_it_was" />
                        </div>
                        <div v-if="entry.what_it_is_now?.length" class="mb-3">
                            <div class="mb-1 text-xs font-semibold text-muted-foreground uppercase">What It Is Now</div>
                            <ParsedContent :content="entry.what_it_is_now" />
                        </div>
                    </div>
                    <div v-if="!props.entries?.length" class="text-sm text-muted-foreground">No errata entries recorded for this card.</div>
                </div>
                <div class="md:sticky md:top-4 print:hidden">
                    <CardFlip :front-image="props.front_image" :back-image="props.back_image" :alt="props.card_name" />
                </div>
                <div class="hidden print:grid print:grid-cols-2 print:gap-2">
                    <img v-if="props.front_image" :src="props.front_image" :alt="`${props.card_name} Front`" class="w-full rounded-md border" />
                    <img v-if="props.back_image" :src="props.back_image" :alt="`${props.card_name} Back`" class="w-full rounded-md border" />
                </div>
            </div>
        </div>

        <div v-if="!props.viewing_old_version && props.published_at" class="mb-8 text-right text-xs text-muted-foreground">
            Last updated {{ props.published_at }} by {{ props.published_by }}
        </div>

        <ScrollToTop />
    </div>
</template>

<style scoped>
:deep(.font-\[symbolFont\]) {
    font-size: 1.25rem;
}
</style>
