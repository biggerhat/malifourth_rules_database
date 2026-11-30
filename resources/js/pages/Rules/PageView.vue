<script setup lang="ts">
import OldVersionNotice from '@/components/OldVersionNotice.vue';
import type { VersionChange } from '@/types/review';
import type { PropType } from 'vue';
import ContentReferences from '@/components/ContentReferences.vue';
import ParsedContent from '@/components/ParsedContent.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import SeoHead from '@/components/SeoHead.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue } from '@/components/ui/select';

const props = defineProps({
    pages: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    title: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    title_text: {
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
    slug: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    content: {
        type: [Object, Array, String],
        required: false,
        default() {
            return '';
        },
    },
    page_number: {
        type: Number,
        required: false,
        default() {
            return null;
        },
    },
    book_page_numbers: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    published_at: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    published_by: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    previous_page: {
        type: String,
        required: false,
        default() {
            return null;
        },
    },
    next_page: {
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

const pageParam = ref(props.slug);

const previousPageTitle = computed(() => {
    if (!props.previous_page) return null;
    return props.pages.find((p: any) => p.slug === props.previous_page)?.title ?? null;
});

const nextPageTitle = computed(() => {
    if (!props.next_page) return null;
    return props.pages.find((p: any) => p.slug === props.next_page)?.title ?? null;
});

watch(pageParam, (slug) => {
    if (slug && slug !== props.slug) {
        router.visit(route('rules.page.view', slug));
    }
});

const breadcrumbLd = computed(() => ({
    '@context': 'https://schema.org',
    '@type': 'BreadcrumbList',
    itemListElement: [
        { '@type': 'ListItem', position: 1, name: 'Rules', item: route('rules.index') },
        { '@type': 'ListItem', position: 2, name: props.title_text || props.title, item: route('rules.page.view', props.slug) },
    ],
}));
</script>

<template>
    <SeoHead
        :title="props.title_text || props.title"
        :description="props.meta_description"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
        og-type="article"
        :json-ld="props.viewing_old_version ? null : breadcrumbLd"
    />

    <div
        class="text-md px-2 leading-6 text-foreground sm:px-4 lg:px-2"
        :class="props.viewing_old_version ? 'mx-auto max-w-5xl' : 'grid grid-cols-1 lg:grid-cols-8 lg:gap-2 print:grid-cols-1! print:gap-0!'"
    >
        <div v-if="!props.viewing_old_version" class="hidden lg:col-span-2 lg:block print:hidden">
            <div class="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto rounded-md border-t-2 border-primary bg-card shadow-sm">
                <div class="px-4 pt-4 pb-2">
                    <span class="text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Table of Contents</span>
                </div>
                <div class="px-3 pb-3">
                    <Link
                        v-for="page in props.pages"
                        :key="page.slug"
                        :href="route('rules.page.view', page.slug)"
                        class="block rounded-md p-2 text-sm transition-colors"
                        :class="page.slug === props.slug ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'hover:bg-muted'"
                        ><span v-html="page.title"></span
                    ></Link>
                </div>
            </div>
        </div>
        <div :class="props.viewing_old_version ? '' : 'lg:col-span-6 print:col-span-full!'">
            <OldVersionNotice
                v-if="props.viewing_old_version"
                :current-version-url="props.current_version_url"
                :changes="props.changes"
                class="mb-4"
            />
            <div v-if="!props.viewing_old_version" class="mx-2 mb-4 block lg:hidden print:hidden">
                <Select v-model="pageParam">
                    <SelectTrigger class="w-full">
                        <SelectValue placeholder="Select a Section" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectLabel>Sections</SelectLabel>
                            <SelectItem v-for="page in props.pages" :key="page.slug" :value="page.slug">
                                <span v-html="page.title"></span>
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <div class="mx-auto w-full max-w-2xl py-4 text-center">
                <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
                <h1 class="my-1 font-[family-name:var(--font-display)] text-2xl font-medium text-balance sm:text-3xl" v-html="props.title"></h1>
                <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
                <div v-if="props.book_page_numbers" class="mt-2 text-[0.65rem] font-medium tracking-[0.18em] text-muted-foreground uppercase">
                    {{ props.book_page_numbers }}
                </div>
            </div>
            <div class="py-2">
                <ParsedContent :content="props.content" />
            </div>
            <div
                v-if="!props.viewing_old_version"
                class="mt-8 mb-4 flex flex-col items-stretch divide-y rounded-lg border sm:flex-row sm:divide-x sm:divide-y-0 print:hidden"
            >
                <component
                    :is="previous_page ? Link : 'div'"
                    :href="previous_page ? route('rules.page.view', previous_page) : undefined"
                    rel="prev"
                    :aria-disabled="!previous_page"
                    class="flex flex-1 items-center gap-2 p-3 text-left transition hover:bg-muted/50 sm:p-4"
                    :class="{ 'pointer-events-none opacity-40': !previous_page }"
                >
                    <ChevronLeft class="size-5 shrink-0" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Previous</div>
                        <div class="truncate text-sm font-medium" v-html="previousPageTitle"></div>
                    </div>
                </component>
                <component
                    :is="next_page ? Link : 'div'"
                    :href="next_page ? route('rules.page.view', next_page) : undefined"
                    rel="next"
                    :aria-disabled="!next_page"
                    class="flex flex-1 items-center gap-2 p-3 transition hover:bg-muted/50 sm:justify-end sm:p-4 sm:text-right"
                    :class="{ 'pointer-events-none opacity-40': !next_page }"
                >
                    <ChevronRight class="size-5 shrink-0 sm:hidden" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Next</div>
                        <div class="truncate text-sm font-medium" v-html="nextPageTitle"></div>
                    </div>
                    <ChevronRight class="hidden size-5 shrink-0 sm:block" />
                </component>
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
