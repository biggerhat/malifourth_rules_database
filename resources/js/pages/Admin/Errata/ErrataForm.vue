<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import ContentFormShell from '@/components/admin/ContentFormShell.vue';
import NotesFields from '@/components/admin/NotesFields.vue';
import { computed, onMounted, ref, PropType } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Button } from '@/components/ui/button';
import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerTrigger } from '@/components/ui/drawer';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { Eye } from 'lucide-vue-next';
import axios from 'axios';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import ErrataView from '@/pages/Errata/ErrataView.vue';

const props = defineProps({
    errata: {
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
    content: '',
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.errata?.title ?? '';
    form.content = props.errata?.content ?? '';
    form.internal_notes = props.errata?.internal_notes ?? '';
    form.change_notes = props.errata?.published_at ? '' : (props.errata?.approval?.change_notes ?? '');
    form.batch_id = props.errata?.published_at ? null : (props.errata?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`errata:${(props.errata as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'content',
    'internal_notes',
    'change_notes',
]);

const viewData = ref<Record<string, any> | null>(null);

const fetchViewData = () => {
    axios
        .post(route('admin.errata.preview'), {
            title: form.title,
            content: form.content,
            change_notes: form.change_notes,
        })
        .then((response) => {
            viewData.value = JSON.parse(JSON.stringify(response.data));
        });
};

const previewData = computed(() => ({
    title: viewData.value?.title ?? form.title,
    slug: props.errata?.slug ?? '',
    content: viewData.value?.content ?? [],
    published_at: props.errata?.published_at ?? null,
    published_by: props.errata?.published_by ?? null,
    references: null,
}));

const submitUrl = computed(() =>
    props.errata ? route('admin.errata.update', { errata: (props.errata as { slug: string }).slug }) : route('admin.errata.store'),
);
</script>

<template>
    <Head title="Errata Information" />

    <ContentFormShell
        label="Errata"
        model="errata"
        :existing="props.errata"
        :form="form"
        :batches="props.batches"
        :submit-url="submitUrl"
        :autosave="autosave"
        new-warning="Make sure you want an entirely NEW Errata item."
        edit-warning="If you just want to update or change an existing Errata item, you need to edit it."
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
                            placeholder="Errata Title"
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
                <NotesFields :form="form" :existing="props.errata" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>

        <template #footer-actions>
            <Drawer>
                <DrawerTrigger as-child>
                    <Button variant="outline" class="mx-2" @click="fetchViewData()"> <Eye class="h-4 w-4" /> Preview </Button>
                </DrawerTrigger>
                <DrawerContent>
                    <div class="container mx-auto mt-2 w-full overflow-y-auto">
                        <DrawerDescription>
                            <ErrataView v-bind="previewData" />
                        </DrawerDescription>
                        <DrawerFooter>
                            <DrawerClose as-child>
                                <Button type="button" class="mx-auto w-25" variant="destructive"> Close </Button>
                            </DrawerClose>
                        </DrawerFooter>
                    </div>
                </DrawerContent>
            </Drawer>
        </template>
    </ContentFormShell>
</template>
