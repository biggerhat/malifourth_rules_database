<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useUnsavedChangesWarning } from '@/composables/useUnsavedChangesWarning';
import ReviewBanner from '@/components/ReviewBanner.vue';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { CircleX, Eye } from 'lucide-vue-next';
import { Textarea } from '@/components/ui/textarea';
import { hasPermission } from '@/composables/hasPermission';
import {
    Drawer,
    DrawerClose,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
    DrawerTrigger,
} from '@/components/ui/drawer';
import { Switch } from '@/components/ui/switch';
import axios from 'axios';
import sectionView from '@/pages/Rules/SectionView.vue';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    section: {
        type: [Object, Array],
        required: false,
        default() {
            return null;
        },
    },
    batches: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    indices: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    pages: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    sections: {
        type: [Object, Array],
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

const back = () => {
    history.back();
};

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

const submitSummary = computed(() => {
    if (form.approve_directly && form.publish_directly) return 'Saved, approved and published immediately.';
    if (form.approve_directly) return 'Saved and approved. It will be ready to publish.';
    if (form.publish_directly) return 'Saved and published immediately.';
    return 'Saved as a draft and sent for review. Reviewers will be notified.';
});

const { markSubmitting } = useUnsavedChangesWarning(form);

const submitSection = () => {
    markSubmitting();
    if (props.section) {
        form.post(route('admin.sections.update', { section: props.section.slug }), { onSuccess: () => autosave.clear() });
    } else {
        form.post(route('admin.sections.store'), { onSuccess: () => autosave.clear() });
    }
};

const viewData = ref(null);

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

const replaceBrWithNewline = (text) => {
    return text.replace(/<br\s*\/?>/gi, '\n');
};
</script>

<template>
    <Head title="Section Information" />

    <Card>
        <CardHeader>
            <CardTitle>Section Form</CardTitle>
            <CardDescription>
                Create and Edit Section Information
                <span class="text-destructive" v-if="!props.section"
                    ><br />Make sure you want an entirely NEW Section. <br />
                    If you just want to update or change an existing Section, you need to edit it.</span
                >
            </CardDescription>
        </CardHeader>
        <CardContent>
            <ReviewBanner :approval="(props.section as Record<string, any> | null)?.approval" />
            <div
                v-if="autosave.available.value"
                class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100"
                role="status"
            >
                <span>Unsaved changes from {{ new Date(autosave.available.value.savedAt).toLocaleString() }} were found on this device.</span>
                <span class="flex gap-2">
                    <Button type="button" size="sm" @click="autosave.restore()">Restore</Button>
                    <Button type="button" size="sm" variant="outline" @click="autosave.discard()">Discard</Button>
                </span>
            </div>
            <form @submit.prevent>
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
                        <div class="grid w-full items-center gap-4 pt-4">
                            <div
                                class="flex flex-col space-y-1.5"
                                v-if="(props.section && props.section?.published_at) || props.section?.approval?.change_notes"
                            >
                                <RichContentEditor
                                    v-model="form.change_notes"
                                    label="Change Notes"
                                    compact
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                />
                                <InputError :message="form.errors.change_notes" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="internal_notes">Internal Notes</Label>
                                <Textarea class="min-h-48" id="internal_notes" v-model="form.internal_notes" placeholder="Add Internal Notes" />
                                <InputError :message="form.errors.internal_notes" />
                            </div>
                        </div>
                    </TabsContent>
                </Tabs>
            </form>
        </CardContent>
        <CardFooter>
            <div class="my-auto ml-auto flex">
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
                <Drawer>
                    <DrawerTrigger>
                        <Button>{{ props.section ? 'Update' : 'Create' }} Section</Button>
                    </DrawerTrigger>
                    <DrawerContent class="mx-auto max-w-lg">
                        <DrawerHeader>
                            <DrawerTitle>{{ props.section ? 'Update' : 'Create' }} Section</DrawerTitle>
                            <DrawerDescription>
                                <div class="container mx-auto mt-2 max-w-lg overflow-y-auto">
                                    <div class="mb-4 flex">
                                        <Select id="type" v-model="form.batch_id">
                                            <SelectTrigger class="w-full">
                                                <SelectValue placeholder="Select Batch" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="batch in props.batches" :value="batch.id" :key="batch.id">
                                                    {{ batch.title }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <CircleX class="my-auto ml-2 text-destructive" v-if="form.batch_id" @click="form.batch_id = null" />
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('approve_section')">
                                        <Switch id="approve-directly" v-model="form.approve_directly" />
                                        <Label for="approve-directly">Approve Directly</Label>
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('publish_section')">
                                        <Switch id="publish-directly" v-model="form.publish_directly" />
                                        <Label for="publish-directly">Publish Directly</Label>
                                    </div>
                                    <p class="text-sm text-muted-foreground" aria-live="polite">{{ submitSummary }}</p>
                                </div>
                            </DrawerDescription>
                        </DrawerHeader>
                        <DrawerFooter class="container grid grid-cols-2">
                            <Button @click="submitSection">Submit</Button>
                            <DrawerClose>
                                <Button variant="destructive" class="w-full"> Cancel </Button>
                            </DrawerClose>
                        </DrawerFooter>
                    </DrawerContent>
                </Drawer>
                <div class="ml-2">
                    <Button @click="back()" class="my-auto bg-destructive"> Cancel </Button>
                </div>
            </div>
        </CardFooter>
    </Card>
</template>
