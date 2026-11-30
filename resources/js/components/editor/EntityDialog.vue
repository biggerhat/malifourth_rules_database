<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import type { LinkableEntity } from '@/types/content';
import { computed, ref, watch } from 'vue';

export type EntityKind = 'section' | 'page' | 'index' | 'url';
export type EntityMode = 'link' | 'tooltip' | 'embed';

const props = defineProps<{
    open: boolean;
    mode: EntityMode;
    sections: LinkableEntity[];
    pages: LinkableEntity[];
    indices: LinkableEntity[];
    /** Existing link target when editing a link under the cursor. */
    initialUrl?: string;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    select: [payload: { kind: EntityKind; value: string }];
    remove: [];
}>();

const config = computed(() => {
    switch (props.mode) {
        case 'tooltip':
            return { title: 'Tooltip', description: 'Show an index entry when readers hover this text.', kinds: ['index'] as EntityKind[] };
        case 'embed':
            return { title: 'Embed', description: 'Insert a section or index as a block.', kinds: ['section', 'index'] as EntityKind[] };
        default:
            return { title: 'Link', description: 'Link the selected text.', kinds: ['section', 'page', 'url'] as EntityKind[] };
    }
});

const labels: Record<EntityKind, string> = { section: 'Section', page: 'Page', index: 'Index', url: 'Web address' };

const tab = ref<EntityKind>('section');
const filter = ref('');
const url = ref('');

watch(
    () => props.open,
    (open) => {
        if (!open) return;
        filter.value = '';
        url.value = props.initialUrl ?? '';
        tab.value = props.initialUrl ? 'url' : config.value.kinds[0];
    },
);

const items = (kind: EntityKind): LinkableEntity[] => {
    const list = kind === 'section' ? props.sections : kind === 'page' ? props.pages : kind === 'index' ? props.indices : [];
    const q = filter.value.trim().toLowerCase();
    return (list ?? []).filter((e) => !q || e.title.toLowerCase().includes(q)).slice(0, 200);
};

const pick = (kind: EntityKind, value: string) => {
    emit('select', { kind, value });
    emit('update:open', false);
};

const submitUrl = () => {
    const value = url.value.trim();
    if (value) pick('url', /^[a-z][a-z0-9+.-]*:|^\//i.test(value) ? value : `https://${value}`);
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ config.title }}</DialogTitle>
                <DialogDescription>{{ config.description }}</DialogDescription>
            </DialogHeader>

            <Tabs v-model="tab" class="w-full">
                <TabsList v-if="config.kinds.length > 1" class="grid w-full" :style="{ gridTemplateColumns: `repeat(${config.kinds.length}, 1fr)` }">
                    <TabsTrigger v-for="kind in config.kinds" :key="kind" :value="kind">{{ labels[kind] }}</TabsTrigger>
                </TabsList>

                <template v-for="kind in config.kinds" :key="kind">
                    <TabsContent v-if="kind !== 'url'" :value="kind" class="space-y-2">
                        <Input v-model="filter" :placeholder="`Search ${labels[kind].toLowerCase()}s...`" autofocus />
                        <ul class="max-h-72 divide-y overflow-y-auto rounded border">
                            <li v-for="entity in items(kind)" :key="entity.id">
                                <button
                                    type="button"
                                    class="w-full px-3 py-2 text-left text-sm hover:bg-accent focus-visible:bg-accent focus-visible:outline-none"
                                    @click="pick(kind, entity.slug)"
                                >
                                    {{ entity.title }}
                                </button>
                            </li>
                            <li v-if="!items(kind).length" class="px-3 py-2 text-sm text-muted-foreground">No matches</li>
                        </ul>
                    </TabsContent>
                    <TabsContent v-else value="url" class="space-y-2">
                        <Label for="editor-url">Web address</Label>
                        <Input id="editor-url" v-model="url" placeholder="https://example.com" @keydown.enter.prevent="submitUrl" />
                        <div class="flex justify-between gap-2">
                            <Button
                                v-if="initialUrl"
                                type="button"
                                variant="outline"
                                @click="
                                    emit('remove');
                                    emit('update:open', false);
                                "
                                >Remove link</Button
                            >
                            <Button type="button" class="ml-auto" :disabled="!url.trim()" @click="submitUrl">Apply</Button>
                        </div>
                    </TabsContent>
                </template>
            </Tabs>
        </DialogContent>
    </Dialog>
</template>
