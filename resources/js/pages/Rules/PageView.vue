<script setup lang="ts">
import ContentReferences from "@/components/ContentReferences.vue";
import ParsedContent from "@/components/ParsedContent.vue";
import ScrollToTop from "@/components/ScrollToTop.vue";
import SeoHead from "@/components/SeoHead.vue";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'

const props = defineProps({
    pages: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        }
    },
    title: {
        type: String,
        required: false,
        default() {
            return '';
        }
    },
    title_text: {
        type: String,
        required: false,
        default() {
            return '';
        }
    },
    meta_description: {
        type: String,
        required: false,
        default() {
            return null;
        }
    },
    slug: {
        type: String,
        required: false,
        default() {
            return '';
        }
    },
    content: {
        type: [Object, Array, String],
        required: false,
        default() {
            return '';
        }
    },
    page_number: {
        type: Number,
        required: false,
        default() {
            return null;
        }
    },
    book_page_numbers: {
        type: String,
        required: false,
        default() {
            return null;
        }
    },
    published_at: {
        type: String,
        required: false,
        default() {
            return '';
        }
    },
    published_by: {
        type: String,
        required: false,
        default() {
            return '';
        }
    },
    previous_page: {
        type: String,
        required: false,
        default() {
            return null;
        }
    },
    next_page: {
        type: String,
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

const pageParam = ref(props.slug);

const previousPageTitle = computed(() => {
    if (!props.previous_page) return null;
    return props.pages.find(p => p.slug === props.previous_page)?.title ?? null;
});

const nextPageTitle = computed(() => {
    if (!props.next_page) return null;
    return props.pages.find(p => p.slug === props.next_page)?.title ?? null;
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

    <div class="px-2 sm:px-4 lg:px-2 text-foreground leading-6 text-md" :class="props.viewing_old_version ? 'max-w-5xl mx-auto' : 'grid grid-cols-1 lg:grid-cols-8 lg:gap-2 print:grid-cols-1! print:gap-0!'">
        <div v-if="!props.viewing_old_version" class="lg:col-span-2 hidden lg:block print:hidden">
            <div class="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto rounded-md border-t-2 border-primary bg-card shadow-sm">
                <div class="px-4 pt-4 pb-2">
                    <span class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary">Table of Contents</span>
                </div>
                <div class="px-3 pb-3">
                    <Link
                        v-for="page in props.pages"
                        :key="page.slug"
                        :href="route('rules.page.view', page.slug)"
                        class="p-2 block text-sm rounded-md transition-colors"
                        :class="page.slug === props.slug ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'hover:bg-muted'"
                    ><span v-html="page.title"></span></Link>
                </div>
            </div>
        </div>
        <div :class="props.viewing_old_version ? '' : 'lg:col-span-6 print:col-span-full!'">
            <Alert v-if="props.viewing_old_version" variant="destructive" class="mb-4 print:hidden">
                <AlertDescription>
                    You are viewing an older version of this content.
                    <Link :href="props.current_version_url" class="underline font-medium ml-1">View the current version &rarr;</Link>
                </AlertDescription>
            </Alert>
            <div v-if="!props.viewing_old_version" class="lg:hidden block mb-4 mx-2 print:hidden">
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
            <div class="w-full max-w-2xl mx-auto text-center py-4">
                <img src='/Images/page_banner_top.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
                <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-medium text-balance my-1" v-html="props.title"></h1>
                <img src='/Images/page_banner_bottom.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
                <div v-if="props.book_page_numbers" class="mt-2 text-[0.65rem] font-medium uppercase tracking-[0.18em] text-muted-foreground">
                    {{ props.book_page_numbers }}
                </div>
            </div>
            <div class="py-2">
                <ParsedContent :content="props.content" />
            </div>
            <div v-if="!props.viewing_old_version" class="flex flex-col sm:flex-row items-stretch border rounded-lg mt-8 mb-4 divide-y sm:divide-y-0 sm:divide-x print:hidden">
                <component
                    :is="previous_page ? Link : 'div'"
                    :href="previous_page ? route('rules.page.view', previous_page) : undefined"
                    rel="prev"
                    :aria-disabled="!previous_page"
                    class="flex-1 flex items-center gap-2 p-3 sm:p-4 hover:bg-muted/50 transition text-left"
                    :class="{ 'opacity-40 pointer-events-none': !previous_page }"
                >
                    <ChevronLeft class="size-5 shrink-0" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Previous</div>
                        <div class="text-sm font-medium truncate" v-html="previousPageTitle"></div>
                    </div>
                </component>
                <component
                    :is="next_page ? Link : 'div'"
                    :href="next_page ? route('rules.page.view', next_page) : undefined"
                    rel="next"
                    :aria-disabled="!next_page"
                    class="flex-1 flex items-center sm:justify-end gap-2 p-3 sm:p-4 hover:bg-muted/50 transition sm:text-right"
                    :class="{ 'opacity-40 pointer-events-none': !next_page }"
                >
                    <ChevronRight class="size-5 shrink-0 sm:hidden" />
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Next</div>
                        <div class="text-sm font-medium truncate" v-html="nextPageTitle"></div>
                    </div>
                    <ChevronRight class="size-5 shrink-0 hidden sm:block" />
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
