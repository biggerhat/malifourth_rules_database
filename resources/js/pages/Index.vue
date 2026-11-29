<script setup lang="ts">
import { Search } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';
import SeoHead from '@/components/SeoHead.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    wyrd_news: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    latest_updates: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
});

const queryString = ref('');
const generalSearch = () => {
    if (queryString.value.trim().length === 0) {
        return;
    }

    router.get(route('search'), { q: queryString.value.trim() });
};
</script>

<template>
    <SeoHead
        title="Rules Compendium"
        description="A free, searchable Malifaux 4th Edition rules compendium with FAQs, errata, a glossary and Gaining Grounds seasons, strategies and schemes."
        :json-ld="{
            '@context': 'https://schema.org',
            '@type': 'WebSite',
            name: 'Malifaux 4th Edition Rules Compendium',
            url: $page.props.ziggy.location,
            potentialAction: {
                '@type': 'SearchAction',
                target: route('search') + '?q={search_term_string}',
                'query-input': 'required name=search_term_string',
            },
        }"
    />
    <div class="min-h-[calc(100vh-4rem)] px-4 pt-10">
        <div class="mx-auto w-full max-w-2xl text-center">
            <img src="/Images/page_banner_top.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <h1 class="my-2 font-[family-name:var(--font-display)] text-3xl font-medium text-balance sm:text-4xl">Malifaux Rules Compendium</h1>
            <img src="/Images/page_banner_bottom.webp" alt="" width="576" height="50" class="mx-auto w-40 opacity-90 sm:w-48" />
            <p class="mt-2 text-[0.7rem] font-medium tracking-[0.18em] text-primary uppercase">Comprehensive Rules Database</p>
        </div>
        <div class="mt-8">
            <div class="relative mx-auto w-full max-w-xl">
                <Input
                    id="search"
                    type="search"
                    aria-label="Search the rules"
                    placeholder="Search..."
                    class="pl-10"
                    @keydown.enter="generalSearch"
                    v-model="queryString"
                />
                <span class="absolute inset-y-0 start-0 flex items-center justify-center px-2">
                    <Search class="size-6 text-muted-foreground" />
                </span>
            </div>
        </div>
        <div class="mx-auto mt-8 grid max-w-4xl gap-4 pb-10 sm:grid-cols-2">
            <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                <div class="px-4 pt-4 pb-2">
                    <span class="text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Latest Updates</span>
                </div>
                <div class="px-2 pb-3">
                    <Link
                        v-for="(update, idx) in props.latest_updates"
                        :key="idx"
                        :href="update.href"
                        class="block rounded-md px-2 py-2 text-sm transition-colors hover:bg-muted"
                    >
                        <div class="font-medium">{{ update.title }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">{{ update.type }} &middot; {{ update.published_at }}</div>
                    </Link>
                    <div v-if="!props.latest_updates.length" class="px-2 py-2 text-sm text-muted-foreground">No updates yet.</div>
                </div>
            </div>
            <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                <div class="flex items-center gap-2 px-4 pt-4 pb-2">
                    <img src="/Images/wyrd-logo.webp" alt="" width="183" height="105" loading="lazy" class="h-5 w-auto" />
                    <span class="text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Latest Wyrd News</span>
                </div>
                <div class="px-2 pb-3">
                    <a
                        v-for="news in props.wyrd_news"
                        :href="news.url"
                        :key="news.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block rounded-md px-2 py-2 text-sm transition-colors hover:bg-muted"
                    >
                        {{ news.title }}
                    </a>
                    <div v-if="!props.wyrd_news.length" class="px-2 py-2 text-sm text-muted-foreground">News is unavailable right now.</div>
                </div>
            </div>
        </div>
    </div>
</template>
