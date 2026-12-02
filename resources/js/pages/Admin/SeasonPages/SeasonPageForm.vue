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
    seasonPage: {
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
    seasons: {
        type: Object as PropType<any>,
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
    faqs: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return {};
        },
    },
});

const form = useForm({
    title: '',
    season_id: null,
    sort_order: 0,
    content: '',
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.seasonPage?.title ?? '';
    form.season_id = props.seasonPage?.season_id ?? null;
    form.sort_order = props.seasonPage?.sort_order ?? 0;
    form.content = props.seasonPage?.content ?? '';
    form.internal_notes = props.seasonPage?.internal_notes ?? '';
    form.change_notes = props.seasonPage?.published_at ? '' : (props.seasonPage?.approval?.change_notes ?? '');
    form.batch_id = props.seasonPage?.published_at ? null : (props.seasonPage?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`seasonPage:${(props.seasonPage as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'season_id',
    'sort_order',
    'content',
    'internal_notes',
    'change_notes',
]);

const submitUrl = computed(() =>
    props.seasonPage
        ? route('admin.season-pages.update', { seasonPage: (props.seasonPage as { slug: string }).slug })
        : route('admin.season-pages.store'),
);
</script>

<template>
    <Head title="Season Page Information" />

    <ContentFormShell
        label="Season Page"
        model="season_page"
        :existing="props.seasonPage"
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
                        <Label for="title">Title</Label>
                        <Input
                            id="title"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="title"
                            v-model="form.title"
                            placeholder="Season Page Title"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="season_id">Season</Label>
                        <div class="flex">
                            <Select id="season_id" v-model="form.season_id">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Select Season" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="season in props.seasons" :value="season.id" :key="season.id">
                                        {{ season.display_name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <CircleX class="my-auto ml-2 text-destructive" v-if="form.season_id" @click="form.season_id = null" />
                        </div>
                        <InputError :message="form.errors.season_id" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="sort_order">Sort Order</Label>
                        <Input id="sort_order" type="number" min="0" v-model="form.sort_order" placeholder="0" />
                        <InputError :message="form.errors.sort_order" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.content"
                            label="Content"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.seasonPage" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
