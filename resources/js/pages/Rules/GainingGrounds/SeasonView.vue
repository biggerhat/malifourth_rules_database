<script setup lang="ts">
import ContentReferences from "@/components/ContentReferences.vue";
import ParsedContent from "@/components/ParsedContent.vue";
import ScrollToTop from "@/components/ScrollToTop.vue";
import SeoHead from "@/components/SeoHead.vue";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { ChevronRight } from "lucide-vue-next";
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { ref, watch } from "vue";

const props = defineProps({
    seasons: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        }
    },
    season: {
        type: Object,
        required: true,
    },
    strategies: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        }
    },
    schemes: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        }
    },
    seasonPages: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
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

const seasonParam = ref(props.season.slug);

watch(seasonParam, (newSlug) => {
    if (newSlug && newSlug !== props.season.slug) {
        window.location.href = route('rules.gaining-grounds.season', newSlug);
    }
});

const mobilePageSlug = ref('');
watch(mobilePageSlug, (newSlug) => {
    if (newSlug) {
        window.location.href = route('rules.gaining-grounds.season-page', [props.season.slug, newSlug]);
    }
});

const suitAccent = (suit: string) => {
    switch (suit) {
        case 'rams': return 'border-l-rose-800/60 dark:border-l-rose-400/50';
        case 'crows': return 'border-l-emerald-800/60 dark:border-l-emerald-400/50';
        case 'masks': return 'border-l-violet-800/60 dark:border-l-violet-400/50';
        case 'tomes': return 'border-l-sky-800/60 dark:border-l-sky-400/50';
        case 'red_joker': return 'border-l-red-700/60 dark:border-l-red-400/50';
        case 'black_joker': return 'border-l-zinc-800/60 dark:border-l-zinc-300/50';
        default: return '';
    }
};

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

const suitSymbol = (suit: string) => {
    switch (suit) {
        case 'rams': return 'r';
        case 'crows': return 'c';
        case 'masks': return 'm';
        case 'tomes': return 't';
        default: return '';
    }
};
</script>

<template>
    <SeoHead
        :title="props.season.title"
        :description="`Gaining Grounds tournament rules, strategies, and schemes for the ${props.season.title} season of Malifaux.`"
        :canonical="props.viewing_old_version ? props.current_version_url : null"
        :noindex="props.viewing_old_version"
    />

    <div class="px-2 sm:px-4 lg:px-2 text-foreground leading-6 text-md" :class="props.viewing_old_version ? 'max-w-5xl mx-auto' : 'grid grid-cols-1 lg:grid-cols-8 lg:gap-2'">
        <!-- Sidebar: Season list (desktop) -->
        <div v-if="!props.viewing_old_version" class="lg:col-span-2 hidden lg:block">
            <div class="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto space-y-2">
                <div class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                    <div class="px-4 pt-4 pb-2">
                        <span class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary">Seasons</span>
                    </div>
                    <div class="px-3 pb-3">
                        <Link
                            v-for="s in props.seasons"
                            :key="s.id"
                            :href="route('rules.gaining-grounds.season', s.slug)"
                            class="p-2 block text-sm rounded-md transition-colors"
                            :class="s.slug === props.season.slug ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'hover:bg-muted'"
                        >{{ s.title }}</Link>
                    </div>
                </div>
                <div v-if="props.seasonPages.length > 0" class="rounded-md border-t-2 border-primary bg-card shadow-sm">
                    <div class="px-4 pt-4 pb-2">
                        <span class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary">Pages</span>
                    </div>
                    <div class="px-3 pb-3">
                        <Link
                            :href="route('rules.gaining-grounds.season', props.season.slug)"
                            class="p-2 block text-sm rounded-md transition-colors bg-primary text-primary-foreground hover:bg-primary/90"
                        >Season Overview</Link>
                        <Link
                            v-for="page in props.seasonPages"
                            :key="page.id"
                            :href="route('rules.gaining-grounds.season-page', [props.season.slug, page.slug])"
                            class="p-2 block text-sm rounded-md transition-colors hover:bg-muted"
                        >{{ page.title }}</Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <div :class="props.viewing_old_version ? '' : 'lg:col-span-6'">
            <Alert v-if="props.viewing_old_version" variant="destructive" class="mb-4">
                <AlertDescription>
                    You are viewing an older version of this content.
                    <Link :href="props.current_version_url" class="underline font-medium ml-1">View the current version &rarr;</Link>
                </AlertDescription>
            </Alert>

            <!-- Mobile selectors -->
            <div v-if="!props.viewing_old_version" class="lg:hidden mb-4 mx-2 space-y-2">
                <Select v-model="seasonParam">
                    <SelectTrigger class="w-full">
                        <SelectValue placeholder="Select a Season" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectLabel>Seasons</SelectLabel>
                            <SelectItem v-for="s in props.seasons" :key="s.id" :value="s.slug">
                                {{ s.title }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
                <Select v-if="props.seasonPages.length > 0" v-model="mobilePageSlug">
                    <SelectTrigger class="w-full">
                        <SelectValue placeholder="Select a Page" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectLabel>Pages</SelectLabel>
                            <SelectItem v-for="page in props.seasonPages" :key="page.id" :value="page.slug">
                                {{ page.title }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>

            <!-- Banner -->
            <div class="w-full max-w-2xl mx-auto text-center py-4">
                <img src='/Images/page_banner_top.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
                <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-medium text-balance my-1">{{ props.season.title }}</h1>
                <img src='/Images/page_banner_bottom.webp' alt="" width="576" height="50" class="w-40 sm:w-48 mx-auto opacity-90" />
            </div>

            <!-- Season Content -->
            <div v-if="props.season.content && props.season.content.length > 0" class="mb-8 rounded-md border-t-2 border-primary bg-card shadow-sm">
                <div class="p-6 season-content">
                    <ParsedContent :content="props.season.content" />
                </div>
                <div v-if="!props.viewing_old_version" class="border-t border-border px-6 py-3 text-xs text-muted-foreground text-right">
                    Last updated {{ props.season.published_at }} by {{ props.season.published_by }}
                </div>
            </div>

            <div v-if="!props.viewing_old_version && (props.strategies.length > 0 || props.schemes.length > 0)" class="flex justify-end print:hidden -mb-2">
                <a
                    :href="route('rules.gaining-grounds.season.print', props.season.slug)"
                    class="text-xs font-medium text-primary hover:underline"
                >Print strategy &amp; scheme pool &rarr;</a>
            </div>

            <!-- Strategies -->
            <div v-if="props.strategies.length > 0" class="mb-8">
                <h2 class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary mb-4 pb-2 border-b border-border">Strategies</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <Link
                        v-for="strategy in props.strategies"
                        :key="strategy.id"
                        :href="route('rules.gaining-grounds.strategy', strategy.slug)"
                        class="group block"
                    >
                        <div
                            class="rounded-lg border border-border border-l-4 bg-card p-3 sm:p-4 h-full transition-colors hover:bg-muted/50"
                            :class="suitAccent(strategy.suit)"
                        >
                            <img v-if="strategy.front_image" :src="strategy.front_image" :alt="strategy.title" loading="lazy" class="w-full rounded mb-3" />
                            <div class="text-sm font-medium group-hover:underline">{{ strategy.title }}</div>
                            <span
                                v-if="strategy.suit_label"
                                class="inline-flex items-center gap-1 mt-1.5 text-[11px] px-1.5 py-0.5 rounded-full font-medium"
                                :class="suitBadge(strategy.suit)"
                            >
                                <span class="font-[symbolFont] text-sm">{{ suitSymbol(strategy.suit) }}</span>
                                {{ strategy.suit_label }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- Schemes -->
            <div v-if="props.schemes.length > 0" class="mb-8">
                <h2 class="text-[0.7rem] font-medium uppercase tracking-[0.14em] text-primary mb-4 pb-2 border-b border-border">Schemes</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    <Link
                        v-for="scheme in props.schemes"
                        :key="scheme.id"
                        :href="route('rules.gaining-grounds.scheme', scheme.slug)"
                        class="flex items-center gap-3 rounded-lg border border-border bg-card px-3 py-2.5 hover:bg-muted/50 transition-colors"
                    >
                        <img v-if="scheme.front_image" :src="scheme.front_image" :alt="scheme.title" loading="lazy" class="size-8 rounded object-cover shrink-0" />
                        <span class="text-sm font-medium truncate">{{ scheme.title }}</span>
                        <ChevronRight class="size-3.5 shrink-0 text-muted-foreground ml-auto" />
                    </Link>
                </div>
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
.season-content :deep(.font-\[symbolFont\]) {
    font-size: 1.25rem;
}
</style>
