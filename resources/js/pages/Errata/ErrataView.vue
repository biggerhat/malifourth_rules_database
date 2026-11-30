<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import ContentReferences from '@/components/ContentReferences.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { ChevronLeft } from 'lucide-vue-next';

const props = defineProps({
    title: {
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
    meta_description: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    content: {
        type: [Object, Array, String],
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
</script>

<template>
    <SeoHead
        :title="props.title"
        :description="props.meta_description"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div class="text-md mx-auto max-w-4xl px-2 leading-6 text-foreground sm:px-4">
        <OldVersionNotice v-if="props.viewing_old_version" :current-version-url="props.current_version_url" :changes="props.changes" class="mb-4" />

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
            <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">{{ props.title }}</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
        </div>

        <!-- Content -->
        <div v-if="props.content && props.content.length > 0" class="mb-8 rounded-md border-t-2 border-primary bg-card shadow-sm">
            <div class="p-6">
                <ParsedContent :content="props.content" />
            </div>
            <div
                v-if="!props.viewing_old_version && props.published_at"
                class="border-t border-border px-6 py-3 text-right text-xs text-muted-foreground"
            >
                Last updated {{ props.published_at }} by {{ props.published_by }}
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
