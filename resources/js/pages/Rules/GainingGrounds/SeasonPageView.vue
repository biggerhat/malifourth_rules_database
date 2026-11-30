<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import ContentReferences from '@/components/ContentReferences.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    seasonPage: {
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
    seasons: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
    seasonPages: {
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

const currentIndex = computed(() => props.seasonPages.findIndex((p: any) => p.slug === props.seasonPage.slug));

const prevPage = computed(() => (currentIndex.value > 0 ? (props.seasonPages as any[])[currentIndex.value - 1] : null));

const nextPage = computed(() =>
    currentIndex.value >= 0 && currentIndex.value < props.seasonPages.length - 1 ? (props.seasonPages as any[])[currentIndex.value + 1] : null,
);

const mobilePageSlug = ref(props.seasonPage.slug);
watch(mobilePageSlug, (newSlug) => {
    if (newSlug && newSlug !== props.seasonPage.slug) {
        window.location.href = route('rules.gaining-grounds.season-page', [props.season.slug, newSlug]);
    }
});
</script>

<template>
    <SeoHead
        :title="`${props.season?.title} - ${props.seasonPage.title}`"
        :description="`${props.seasonPage.title}, part of the ${props.season?.title} season of Malifaux Gaining Grounds tournament rules.`"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div
        class="text-md px-2 leading-6 text-foreground sm:px-4 lg:px-2"
        :class="props.viewing_old_version ? 'mx-auto max-w-5xl' : 'grid grid-cols-1 lg:grid-cols-8 lg:gap-2'"
    >
        <!-- Sidebar: Season pages (desktop) -->
        <div v-if="!props.viewing_old_version" class="hidden lg:col-span-2 lg:block">
            <div class="sticky top-20 max-h-[calc(100vh-6rem)] space-y-2 overflow-y-auto">
                <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                    <div class="px-4 pt-4 pb-2">
                        <span class="text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Seasons</span>
                    </div>
                    <div class="px-3 pb-3">
                        <Link
                            v-for="s in props.seasons"
                            :key="s.id"
                            :href="route('rules.gaining-grounds.season', s.slug)"
                            class="block rounded-md p-2 text-sm transition-colors"
                            :class="s.slug === props.season.slug ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'hover:bg-muted'"
                            >{{ s.title }}</Link
                        >
                    </div>
                </div>
                <div v-if="props.seasonPages.length > 0" class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                    <div class="px-4 pt-4 pb-2">
                        <span class="text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Pages</span>
                    </div>
                    <div class="px-3 pb-3">
                        <Link
                            :href="route('rules.gaining-grounds.season', props.season.slug)"
                            class="block rounded-md p-2 text-sm transition-colors hover:bg-muted"
                            >Season Overview</Link
                        >
                        <Link
                            v-for="page in props.seasonPages"
                            :key="page.id"
                            :href="route('rules.gaining-grounds.season-page', [props.season.slug, page.slug])"
                            class="block rounded-md p-2 text-sm transition-colors"
                            :class="page.slug === props.seasonPage.slug ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'hover:bg-muted'"
                            >{{ page.title }}</Link
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <div :class="props.viewing_old_version ? '' : 'lg:col-span-6'">
            <OldVersionNotice
                v-if="props.viewing_old_version"
                :current-version-url="props.current_version_url"
                :changes="props.changes"
                class="mb-4"
            />

            <!-- Mobile page selector -->
            <div v-if="!props.viewing_old_version && props.seasonPages.length > 0" class="mx-2 mb-4 block lg:hidden">
                <Select v-model="mobilePageSlug">
                    <SelectTrigger class="w-full">
                        <SelectValue placeholder="Select a page..." />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectLabel>{{ props.season?.title }} Pages</SelectLabel>
                            <SelectItem v-for="page in props.seasonPages" :key="page.id" :value="page.slug">
                                {{ page.title }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>

            <!-- Banner -->
            <div class="mx-auto w-full max-w-2xl py-4 text-center">
                <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
                <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl">
                    {{ props.seasonPage.title }}
                </h1>
                <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            </div>

            <!-- Content -->
            <div
                v-if="props.seasonPage.content && props.seasonPage.content.length > 0"
                class="mb-8 rounded-md border-t-2 border-primary bg-card shadow-sm"
            >
                <div class="p-6">
                    <ParsedContent :content="props.seasonPage.content" />
                </div>
                <div v-if="!props.viewing_old_version" class="border-t border-border px-6 py-3 text-right text-xs text-muted-foreground">
                    Last updated {{ props.seasonPage.published_at }} by {{ props.seasonPage.published_by }}
                </div>
            </div>

            <!-- Previous/Next Navigation -->
            <div
                v-if="!props.viewing_old_version"
                class="mt-8 mb-4 flex flex-col items-stretch divide-y rounded-lg border border-border sm:flex-row sm:divide-x sm:divide-y-0"
            >
                <button
                    @click="router.get(route('rules.gaining-grounds.season-page', [props.season.slug, prevPage.slug]))"
                    :disabled="!prevPage"
                    class="flex flex-1 items-center gap-2 p-3 text-left transition hover:bg-muted/50 disabled:pointer-events-none disabled:opacity-40 sm:p-4"
                >
                    <ChevronLeft class="size-5 shrink-0" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Previous</div>
                        <div class="truncate text-sm font-medium">{{ prevPage?.title }}</div>
                    </div>
                </button>
                <button
                    @click="router.get(route('rules.gaining-grounds.season-page', [props.season.slug, nextPage.slug]))"
                    :disabled="!nextPage"
                    class="flex flex-1 items-center gap-2 p-3 transition hover:bg-muted/50 disabled:pointer-events-none disabled:opacity-40 sm:justify-end sm:p-4 sm:text-right"
                >
                    <ChevronRight class="size-5 shrink-0 sm:hidden" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Next</div>
                        <div class="truncate text-sm font-medium">{{ nextPage?.title }}</div>
                    </div>
                    <ChevronRight class="hidden size-5 shrink-0 sm:block" />
                </button>
            </div>

            <ContentReferences
                v-if="props.references"
                :references="props.references.references"
                :referenced_by="props.references.referenced_by"
                :revision_history="props.references.revision_history"
            />
        </div>

        <ScrollToTop />
    </div>
</template>

<style scoped>
:deep(.font-\[symbolFont\]) {
    font-size: 1.25rem;
}
</style>
