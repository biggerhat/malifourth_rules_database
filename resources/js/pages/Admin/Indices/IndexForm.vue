<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import ContentFormShell from '@/components/admin/ContentFormShell.vue';
import NotesFields from '@/components/admin/NotesFields.vue';
import { computed, onMounted, PropType } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { CircleX } from 'lucide-vue-next';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    index: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return null;
        },
    },
    index_types: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return {};
        },
    },
    batches: {
        type: Object as PropType<{ id: number; title: string }[] | Record<string, any>>,
        required: false,
        default() {
            return {};
        },
    },
    indices: {
        type: Object as PropType<LinkableEntity[] | Record<string, LinkableEntity>>,
        required: false,
        default() {
            return {};
        },
    },
    pages: {
        type: Object as PropType<LinkableEntity[] | Record<string, LinkableEntity>>,
        required: false,
        default() {
            return {};
        },
    },
    sections: {
        type: Object as PropType<LinkableEntity[] | Record<string, LinkableEntity>>,
        required: false,
        default() {
            return {};
        },
    },
});

const form = useForm({
    title: '',
    type: null,
    image: null,
    content: '',
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.index?.title ?? null;
    form.type = props.index?.type ?? null;
    form.content = props.index?.content ?? '';
    form.internal_notes = props.index?.internal_notes ?? '';
    form.change_notes = props.index?.published_at ? '' : (props.index?.approval?.change_notes ?? '');
    form.batch_id = props.index?.published_at ? null : (props.index?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`index:${(props.index as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'type',
    'content',
    'internal_notes',
    'change_notes',
]);

const submitUrl = computed(() =>
    props.index ? route('admin.indices.update', { index: (props.index as { slug: string }).slug }) : route('admin.indices.store'),
);
</script>

<template>
    <Head title="Index Information" />

    <ContentFormShell
        label="Index"
        model="index"
        :existing="props.index"
        :form="form"
        :batches="props.batches"
        :submit-url="submitUrl"
        :autosave="autosave"
    >
        <Tabs default-value="details">
            <TabsList>
                <TabsTrigger value="details">Details</TabsTrigger>
                <TabsTrigger value="content">Content</TabsTrigger>
                <TabsTrigger value="notes">Notes</TabsTrigger>
            </TabsList>
            <TabsContent value="details" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <Label for="title">Index</Label>
                        <Input
                            id="title"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="title"
                            v-model="form.title"
                            placeholder="Index Title"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="type">Index Type</Label>
                        <div class="flex">
                            <Select id="type" v-model="form.type" :disabled="props.index">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Select Index Type" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="type in props.index_types" :value="type.value" :key="type.value">
                                        {{ type.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <CircleX class="my-auto ml-2 text-destructive" v-if="form.type && !props.index" @click="form.type = null" />
                        </div>
                        <InputError :message="form.errors.type" />
                    </div>
                    <div class="flex flex-col space-y-1.5" v-if="props.index?.image">
                        <Label for="current_image">Current Image</Label>
                        <img id="current_image" :src="props.index?.image" :alt="props.index?.title" class="w-75" />
                    </div>
                    <div class="flex flex-col space-y-1.5" v-if="form.type === 'image'">
                        <Label for="image" v-if="props.index">New Image</Label>
                        <Label for="image" v-else>Image</Label>
                        <Input id="image" type="file" accept=".jpeg, .jpg, .png" @input="form.image = $event.target.files[0]" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5" v-if="form.type === 'text'">
                        <RichContentEditor
                            v-model="form.content"
                            label="Index Content"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.index" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
