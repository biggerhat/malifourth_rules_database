<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import ContentReferences from '@/components/ContentReferences.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    scheme: {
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
    next_schemes: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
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

const sections = computed(() => {
    return [
        { key: 'prerequisites', label: 'Prerequisites', content: props.scheme.prerequisites },
        { key: 'reveal', label: 'Reveal', content: props.scheme.reveal },
        { key: 'scoring', label: 'Scoring', content: props.scheme.scoring },
        { key: 'additional', label: 'Additional VP', content: props.scheme.additional },
    ].filter((s) => s.content && s.content.length > 0);
});

const hasImages = computed(() => props.scheme.front_image || props.scheme.back_image || props.scheme.combination_image);
</script>

<template>
    <SeoHead
        :title="`${props.scheme.title} - Gaining Grounds Scheme`"
        :description="`${props.scheme.title} is a Gaining Grounds scheme${props.season?.title ? ` for the ${props.season.title} season` : ''} of Malifaux.`"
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
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">{{ props.scheme.title }}</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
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
                        v-if="props.scheme.front_image"
                        :src="props.scheme.front_image"
                        :alt="props.scheme.title + ' Front'"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                    <img
                        v-if="props.scheme.back_image"
                        :src="props.scheme.back_image"
                        :alt="props.scheme.title + ' Back'"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                    <img
                        v-if="props.scheme.combination_image"
                        :src="props.scheme.combination_image"
                        :alt="props.scheme.title"
                        loading="lazy"
                        class="rounded-lg shadow-sm"
                    />
                </div>
            </div>

            <div class="border-t border-border px-6 py-3 text-right text-xs text-muted-foreground">
                Last updated {{ props.scheme.published_at }} by {{ props.scheme.published_by }}
            </div>
        </div>

        <!-- Next Available Schemes -->
        <div v-if="props.next_schemes.length > 0" class="mt-6">
            <h2 class="mb-3 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Next Available Schemes</h2>
            <div class="space-y-2">
                <Link
                    v-for="next in props.next_schemes"
                    :key="next.id"
                    :href="route('rules.gaining-grounds.scheme', next.slug)"
                    class="flex items-center gap-3 rounded-lg border border-border bg-card px-4 py-3 transition-colors hover:bg-muted/50"
                >
                    <img
                        v-if="next.front_image"
                        :src="next.front_image"
                        :alt="next.title"
                        loading="lazy"
                        class="size-8 shrink-0 rounded object-cover"
                    />
                    <span class="text-sm font-medium">{{ next.title }}</span>
                    <ChevronRight class="ml-auto size-4 shrink-0 text-muted-foreground" />
                </Link>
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
