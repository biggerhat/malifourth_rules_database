<script setup lang="ts">
import SeoHead from '@/components/SeoHead.vue';
import { Printer } from 'lucide-vue-next';

const props = defineProps({
    season: {
        type: Object,
        required: true,
    },
    strategies: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
    schemes: {
        type: [Object, Array],
        required: false,
        default() {
            return [];
        },
    },
});

const printPage = () => window.print();
</script>

<template>
    <SeoHead
        :title="`${props.season.title} Pool — Print`"
        :description="`Printable strategy and scheme pool for the ${props.season.title} season of Malifaux.`"
        :noindex="true"
    />

    <div class="text-md mx-auto max-w-4xl px-4 leading-6 text-foreground">
        <div class="flex items-center justify-between py-4 print:hidden">
            <h1 class="text-xl font-medium">{{ props.season.title }} — Strategy &amp; Scheme Pool</h1>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1.5 text-sm font-medium transition-colors hover:bg-muted/50"
                @click="printPage"
            >
                <Printer class="size-4" />
                Print
            </button>
        </div>
        <h1 class="hidden py-4 text-xl font-medium print:block">{{ props.season.title }} — Strategy &amp; Scheme Pool</h1>

        <div v-if="props.strategies.length > 0" class="mb-6">
            <h2 class="mb-3 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Strategies</h2>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 print:grid-cols-4">
                <div v-for="strategy in props.strategies" :key="strategy.id" class="break-inside-avoid">
                    <img v-if="strategy.front_image" :src="strategy.front_image" :alt="strategy.title" class="w-full rounded border border-border" />
                    <div class="mt-1 text-center text-xs font-medium">{{ strategy.title }}</div>
                    <div v-if="strategy.suit_label" class="text-center text-[10px] text-muted-foreground">{{ strategy.suit_label }}</div>
                </div>
            </div>
        </div>

        <div v-if="props.schemes.length > 0" class="mb-6">
            <h2 class="mb-3 border-b border-border pb-2 text-[0.7rem] font-medium tracking-[0.14em] text-primary uppercase">Schemes</h2>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 print:grid-cols-4">
                <div v-for="scheme in props.schemes" :key="scheme.id" class="break-inside-avoid">
                    <img v-if="scheme.front_image" :src="scheme.front_image" :alt="scheme.title" class="w-full rounded border border-border" />
                    <div class="mt-1 text-center text-xs font-medium">{{ scheme.title }}</div>
                </div>
            </div>
        </div>

        <div v-if="props.strategies.length === 0 && props.schemes.length === 0" class="py-8 text-center text-sm text-muted-foreground">
            No strategies or schemes are published for this season yet.
        </div>
    </div>
</template>
