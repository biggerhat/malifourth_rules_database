<script setup lang="ts">
import ContentReferences from "@/components/ContentReferences.vue";
import ParsedContent from "@/components/ParsedContent.vue";
import ScrollToTop from "@/components/ScrollToTop.vue";
import SeoHead from "@/components/SeoHead.vue";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { ChevronLeft } from "lucide-vue-next";
import { computed } from "vue";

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
        }
    },
    references: {
        type: Object,
        required: false,
        default() {
            return null;
        }
    },
    viewing_old_version: {
        type: Boolean,
        required: false,
        default() {
            return false;
        }
    },
    current_version_url: {
        type: String,
        required: false,
        default() {
            return null;
        }
    }
});

const suitBadge = (suit: string) => {
    switch (suit) {
        case 'rams': return 'border border-border text-rose-700 dark:text-rose-300';
        case 'crows': return 'border border-border text-emerald-700 dark:text-emerald-300';
        case 'masks': return 'border border-border text-violet-700 dark:text-violet-300';
        case 'tomes': return 'border border-border text-sky-700 dark:text-sky-300';
        case 'red_joker': return 'border border-border text-red-600 dark:text-red-400';
        case 'black_joker': return 'border border-border text-zinc-800 dark:text-zinc-200';
        default: return 'border border-border text-muted-foreground';
    }
};

const sections = computed(() => {
    return [
        { key: 'setup', label: 'Setup', content: props.strategy.setup },
        { key: 'rules', label: 'Rules', content: props.strategy.rules },
        { key: 'scoring', label: 'Scoring', content: props.strategy.scoring },
        { key: 'additional', label: 'Additional VP', content: props.strategy.additional },
    ].filter(s => s.content && s.content.length > 0);
});

const hasImages = computed(() =>
    props.strategy.front_image || props.strategy.back_image || props.strategy.combination_image
);
</script>

<template>
    <SeoHead
        :title="`${props.strategy.title} - Gaining Grounds Strategy`"
        :description="`${props.strategy.title} is a Gaining Grounds strategy${props.strategy.suit_label ? ` (${props.strategy.suit_label} suit)` : ''}${props.season?.title ? ` for the ${props.season.title} season` : ''} of Malifaux.`"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div class="max-w-4xl mx-auto px-2 sm:px-4 text-foreground leading-6 text-md">
        <Alert v-if="props.viewing_old_version" variant="destructive" class="mb-4">
            <AlertDescription>
                You are viewing an older version of this content.
                <Link :href="props.current_version_url" class="underline font-medium ml-1">View the current version &rarr;</Link>
            </AlertDescription>
        </Alert>

        <!-- Back link -->
        <div class="pt-4 mb-2">
            <Link
                v-if="props.season"
                :href="route('rules.gaining-grounds.season', props.season.slug)"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-primary transition-colors"
            >
                <ChevronLeft class="size-4" />
                {{ props.season.title }}
            </Link>
        </div>

        <!-- Banner -->
        <div class="w-full max-w-2xl mx-auto text-center py-4">
            <img src='/Images/page_banner_top.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-medium text-balance my-1">{{ props.strategy.title }}</h1>
            <img src='/Images/page_banner_bottom.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
        </div>

        <!-- Suit badge -->
        <div v-if="props.strategy.suit_label" class="flex justify-center mb-4">
            <span
                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium uppercase tracking-wide"
                :class="suitBadge(props.strategy.suit)"
            >
                {{ props.strategy.suit_label }}
            </span>
        </div>

        <!-- Content -->
        <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
            <div class="p-6">
                <div
                    v-for="(section, idx) in sections"
                    :key="section.key"
                    :class="idx > 0 ? 'border-t border-border pt-4 mt-4' : ''"
                >
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-muted-foreground mb-2">{{ section.label }}</h3>
                    <div class="text-sm leading-relaxed">
                        <ParsedContent :content="section.content" />
                    </div>
                </div>

                <!-- Images -->
                <div
                    v-if="hasImages"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"
                    :class="sections.length > 0 ? 'border-t border-border pt-4 mt-4' : ''"
                >
                    <img v-if="props.strategy.front_image" :src="props.strategy.front_image" :alt="props.strategy.title + ' Front'" loading="lazy" class="rounded-lg shadow-sm" />
                    <img v-if="props.strategy.back_image" :src="props.strategy.back_image" :alt="props.strategy.title + ' Back'" loading="lazy" class="rounded-lg shadow-sm" />
                    <img v-if="props.strategy.combination_image" :src="props.strategy.combination_image" :alt="props.strategy.title" loading="lazy" class="rounded-lg shadow-sm" />
                </div>
            </div>

            <div class="border-t border-border px-6 py-3 text-xs text-muted-foreground text-right">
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
