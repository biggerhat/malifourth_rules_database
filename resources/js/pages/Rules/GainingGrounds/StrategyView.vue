<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import ContentReferences from '@/components/ContentReferences.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    strategy: {
        type: Object,
        required: true,
    },
    season: {
        type: Object,
        required: false,
        default() {
            return null;
        },
    },
    references: {
        type: Object,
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

const suitBadge = (suit: string) => {
    switch (suit) {
        case 'rams':
            return 'border border-border text-rose-700 dark:text-rose-300';
        case 'crows':
            return 'border border-border text-emerald-700 dark:text-emerald-300';
        case 'masks':
            return 'border border-border text-violet-700 dark:text-violet-300';
        case 'tomes':
            return 'border border-border text-sky-700 dark:text-sky-300';
        case 'red_joker':
            return 'border border-border text-red-600 dark:text-red-400';
        case 'black_joker':
            return 'border border-border text-zinc-800 dark:text-zinc-200';
        default:
            return 'border border-border text-muted-foreground';
    }
};

const sections = computed(() => {
    return [
        { key: 'setup', label: 'Setup', content: props.strategy.setup },
        { key: 'rules', label: 'Rules', content: props.strategy.rules },
        { key: 'scoring', label: 'Scoring', content: props.strategy.scoring },
        { key: 'additional', label: 'Additional VP', content: props.strategy.additional },
    ].filter((s) => s.content && s.content.length > 0);
});

const hasImages = computed(() => props.strategy.front_image || props.strategy.back_image || props.strategy.combination_image);
</script>

<template>
    <SeoHead
        :title="`${props.strategy.title} - Gaining Grounds Strategy`"
        :description="`${props.strategy.title} is a Gaining Grounds strategy${props.strategy.suit_label ? ` (${props.strategy.suit_label} suit)` : ''}${props.season?.title ? ` for the ${props.season.title} season` : ''} of Malifaux.`"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div class="text-md mx-auto max-w-4xl px-2 leading-6 text-foreground sm:px-4">
        <OldVersionNotice v-if="props.viewing_old_version" :current-version-url="props.current_version_url" :changes="props.changes" class="mb-4" />

        <!-- Back link -->
        <div class="mb-2 pt-4">
            <Link
                v-if="props.season"
                :href="route('rules.gaining-grounds.season', props.season.slug)"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-primary"
            >
                <ChevronLeft class="size-4" />
                {{ props.season.title }}
            </Link>
        </div>

        <!-- Banner -->
        <div class="mx-auto w-full max-w-2xl py-4 text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">{{ props.strategy.title }}</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <!-- Suit badge -->
        <div v-if="props.strategy.suit_label" class="mb-4 flex justify-center">
            <span
                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium tracking-wide uppercase"
                :class="suitBadge(props.strategy.suit)"
            >
                {{ props.strategy.suit_label }}
            </span>
        </div>

        <!-- Content -->
        <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
            <div class="p-6">
                <div v-for="(section, idx) in sections" :key="section.key" :class="idx > 0 ? 'mt-4 border-t border-border pt-4' : ''">
                    <h3 class="mb-2 text-sm font-semibold tracking-wide text-muted-foreground uppercase">{{ section.label }}</h3>
                    <div class="text-sm leading-relaxed">
                        <ParsedContent :content="section.content" />
                    </div>
                </div>

                <!-- Images -->
                <div
                    v-if="hasImages"
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    :class="sections.length > 0 ? 'mt-4 border-t border-border pt-4' : ''"
                >
                    <img
                        v-if="props.strategy.front_image"
                        :src="props.strategy.front_image"
                        :alt="props.strategy.title + ' Front'"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                    <img
                        v-if="props.strategy.back_image"
                        :src="props.strategy.back_image"
                        :alt="props.strategy.title + ' Back'"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                    <img
                        v-if="props.strategy.combination_image"
                        :src="props.strategy.combination_image"
                        :alt="props.strategy.title"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                </div>
            </div>

            <div class="border-t border-border px-6 py-3 text-right text-xs text-muted-foreground">
                Last updated {{ props.strategy.published_at }} by {{ props.strategy.published_by }}
            </div>
        </div>

        <ContentReferences
            v-if="props.references"
            :references="props.references.references"
            :referenced_by="props.references.referenced_by"
            :revision_history="props.references.revision_history"
        />

        <ScrollToTop />
    </div>
</template>

<style scoped>
:deep(.font-\[symbolFont\]) {
    font-size: 1.25rem;
}
</style>
