<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import ContentFormShell from '@/components/admin/ContentFormShell.vue';
import NotesFields from '@/components/admin/NotesFields.vue';
import { computed, onMounted, PropType } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    season: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return null;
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
    content: '',
    internal_notes: '',
    change_notes: '',
    url: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.season?.title ?? null;
    form.content = props.season?.content ?? '';
    form.url = props.season?.url ?? '';
    form.internal_notes = props.season?.internal_notes ?? '';
    form.change_notes = props.season?.published_at ? '' : (props.season?.approval?.change_notes ?? '');
    form.batch_id = props.season?.published_at ? null : (props.season?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`season:${(props.season as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'content',
    'internal_notes',
    'change_notes',
    'url',
]);

const submitUrl = computed(() =>
    props.season ? route('admin.seasons.update', { season: (props.season as { slug: string }).slug }) : route('admin.seasons.store'),
);
</script>

<template>
    <Head title="Season Information" />

    <ContentFormShell
        label="Season"
        model="season"
        :existing="props.season"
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
                        <Label for="title">Season</Label>
                        <Input
                            id="title"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="title"
                            v-model="form.title"
                            placeholder="Season Title"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="url">Announcement URL</Label>
                        <Input id="url" type="text" autocomplete="announcement_url" v-model="form.url" placeholder="Announcement URL" />
                        <InputError :message="form.errors.url" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.content"
                            label="Season Content"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.season" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
