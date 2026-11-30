<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import ContentFormShell from '@/components/admin/ContentFormShell.vue';
import NotesFields from '@/components/admin/NotesFields.vue';
import { computed, onMounted, PropType } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { RichContentEditor } from '@/components/editor';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    page: {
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
    book_page_numbers: null,
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.page?.title ?? null;
    form.content = props.page?.content ?? '';
    form.book_page_numbers = props.page?.book_page_numbers ?? null;
    form.internal_notes = props.page?.internal_notes ?? '';
    form.change_notes = props.page?.published_at ? '' : (props.page?.approval?.change_notes ?? '');
    form.batch_id = props.page?.published_at ? null : (props.page?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`page:${(props.page as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'content',
    'book_page_numbers',
    'internal_notes',
    'change_notes',
]);

const submitUrl = computed(() =>
    props.page ? route('admin.pages.update', { page: (props.page as { slug: string }).slug }) : route('admin.pages.store'),
);
</script>

<template>
    <Head title="Page Information" />

    <ContentFormShell
        label="Page"
        model="page"
        :existing="props.page"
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
                        <Label for="title">Page</Label>
                        <Input
                            id="title"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="title"
                            v-model="form.title"
                            placeholder="Page Title"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.content"
                            label="Page Content"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.page" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
