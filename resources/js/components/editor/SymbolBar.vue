<script setup lang="ts">
import {
    Crow,
    EndOfActivation,
    EndOfTurn,
    Fortitude,
    Magic,
    Mask,
    Melee,
    Missile,
    Negative,
    Positive,
    Pulse,
    Ram,
    SignatureAction,
    SpecificTime,
    Soulstone,
    Tome,
    UnusualDefense,
    Warding,
} from '@/components/symbols';
import { SYMBOL_TAGS } from '@/lib/content-tags';
import type { Component } from 'vue';

const symbolComponents: Record<string, Component> = {
    crow: Crow,
    magic: Magic,
    warding: Warding,
    mask: Mask,
    melee: Melee,
    missile: Missile,
    negative: Negative,
    fortitude: Fortitude,
    positive: Positive,
    pulse: Pulse,
    ram: Ram,
    signatureaction: SignatureAction,
    soulstone: Soulstone,
    tome: Tome,
    unusualdefense: UnusualDefense,
    endofactivation: EndOfActivation,
    endofturn: EndOfTurn,
    specifictime: SpecificTime,
};

const emit = defineEmits<{
    'insert-tag': [tag: string];
}>();
</script>

<template>
    <div class="mb-2 flex gap-1">
        <div
            v-for="tag in SYMBOL_TAGS"
            :key="tag"
            class="min-w-6 rounded border border-primary bg-primary text-center text-secondary"
            @click="emit('insert-tag', tag)"
        >
            <component :is="symbolComponents[tag]" />
        </div>
    </div>
</template>
