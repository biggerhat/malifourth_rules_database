<script setup lang="ts">
import type { LinkableEntity } from '@/types/content';
import ContentFormShell from '@/components/admin/ContentFormShell.vue';
import NotesFields from '@/components/admin/NotesFields.vue';
import { computed, onMounted, ref, PropType } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { Eye } from 'lucide-vue-next';
import { hasPermission } from '@/composables/hasPermission';
import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerTrigger } from '@/components/ui/drawer';
import axios from 'axios';
import sectionView from '@/pages/Rules/SectionView.vue';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    section: {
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
    left_column: '',
    right_column: '',
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.section?.title ?? null;
    form.left_column = replaceBrWithNewline(props.section?.left_column ?? '');
    form.right_column = replaceBrWithNewline(props.section?.right_column ?? '');
    form.internal_notes = props.section?.internal_notes ?? '';
    form.change_notes = props.section?.published_at ? '' : (props.section?.approval?.change_notes ?? '');
    form.batch_id = props.section?.published_at ? null : (props.section?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`section:${(props.section as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'left_column',
    'right_column',
    'internal_notes',
    'change_notes',
]);

const viewData = ref<Record<string, any> | null>(null);

const fetchViewData = () => {
    axios
        .post(route('admin.sections.preview'), {
            title: form.title,
            left_column: form.left_column,
            right_column: form.right_column,
            change_notes: form.change_notes,
        })
        .then((response) => {
            viewData.value = response.data;
            viewData.value = JSON.parse(JSON.stringify(response.data));
        });
};

const replaceBrWithNewline = (text: string) => {
    return text.replace(/<br\s*\/?>/gi, '\n');
};

const submitUrl = computed(() =>
    props.section ? route('admin.sections.update', { section: (props.section as { slug: string }).slug }) : route('admin.sections.store'),
);
</script>

<template>
    <Head title="Section Information" />

    <ContentFormShell
        label="Section"
        model="section"
        :existing="props.section"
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
                        <Label for="title">Section</Label>
                        <Input
                            id="title"
                            type="text"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="title"
                            v-model="form.title"
                            placeholder="Section Title"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <div class="grid grid-cols-1 gap-1 lg:grid-cols-2">
                            <div>
                                <div class="flex flex-col space-y-1.5">
                                    <RichContentEditor
                                        v-model="form.left_column"
                                        label="Left Column"
                                        :indices="props.indices"
                                        :sections="props.sections"
                                        :pages="props.pages"
                                    />
                                    <InputError :message="form.errors.left_column" />
                                </div>
                            </div>
                            <div>
                                <div class="flex flex-col space-y-1.5">
                                    <RichContentEditor
                                        v-model="form.right_column"
                                        label="Right Column"
                                        :indices="props.indices"
                                        :sections="props.sections"
                                        :pages="props.pages"
                                    />
                                    <InputError :message="form.errors.right_column" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.section" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>

        <template #footer-actions>
            <Drawer v-if="hasPermission('view_section')">
                <DrawerTrigger as-child>
                    <Button variant="outline" class="mx-2" @click="fetchViewData()"> <Eye class="h-4 w-4" /> Preview </Button>
                </DrawerTrigger>
                <DrawerContent>
                    <div class="container mx-auto mt-2 w-full overflow-y-auto">
                        <DrawerDescription>
                            <component v-if="viewData" :is="sectionView" v-bind="viewData" />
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
