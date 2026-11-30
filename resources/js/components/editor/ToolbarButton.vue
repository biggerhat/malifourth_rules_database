<script setup lang="ts">
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';

defineProps<{ label: string; shortcut?: string; active?: boolean; disabled?: boolean }>();
defineEmits<{ click: [] }>();
</script>

<template>
    <TooltipProvider :delay-duration="300">
        <Tooltip>
            <TooltipTrigger as-child>
                <button
                    type="button"
                    :aria-label="label"
                    :aria-pressed="active ? 'true' : 'false'"
                    :disabled="disabled"
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded border border-transparent px-1.5 text-sm transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
                    :class="active ? 'border-primary bg-primary text-primary-foreground hover:bg-primary/90' : 'text-foreground'"
                    @mousedown.prevent
                    @click="$emit('click')"
                >
                    <slot />
                </button>
            </TooltipTrigger>
            <TooltipContent
                >{{ label }}<span v-if="shortcut" class="ml-2 opacity-70">{{ shortcut }}</span></TooltipContent
            >
        </Tooltip>
    </TooltipProvider>
</template>
