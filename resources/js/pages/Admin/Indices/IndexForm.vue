<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useUnsavedChangesWarning } from '@/composables/useUnsavedChangesWarning';
import ReviewBanner from '@/components/ReviewBanner.vue';
import { useDraftAutosave } from '@/composables/useDraftAutosave';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { CircleX } from 'lucide-vue-next';
import { Textarea } from '@/components/ui/textarea';
import { hasPermission } from '@/composables/hasPermission';
import { RichContentEditor } from '@/components/editor';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';

const props = defineProps({
    index: {
        type: [Object, Array],
        required: false,
        default() {
            return null;
        },
    },
    index_types: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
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
    type: null,
    image: null,
    content: '',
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

const submitSummary = computed(() => {
    if (form.approve_directly && form.publish_directly) return 'Saved, approved and published immediately.';
    if (form.approve_directly) return 'Saved and approved. It will be ready to publish.';
    if (form.publish_directly) return 'Saved and published immediately.';
    return 'Saved as a draft and sent for review. Reviewers will be notified.';
});

const { markSubmitting } = useUnsavedChangesWarning(form);

const submitIndex = () => {
    markSubmitting();
    if (props.index) {
        form.post(route('admin.indices.update', { index: props.index.slug }), { onSuccess: () => autosave.clear() });
    } else {
        form.post(route('admin.indices.store'), { onSuccess: () => autosave.clear() });
    }
};
</script>

<template>
    <Head title="Index Information" />

    <Card>
        <CardHeader>
            <CardTitle>Index Form</CardTitle>
            <CardDescription>
                Create and Edit Index Information
                <span class="text-destructive" v-if="!props.index"
                    ><br />Make sure you want an entirely NEW Index. <br />
                    If you just want to update or change an existing Index, you need to edit it.</span
                >
            </CardDescription>
        </CardHeader>
        <CardContent>
            <ReviewBanner :approval="(props.index as Record<string, any> | null)?.approval" />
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
                        <div class="grid w-full items-center gap-4 pt-4">
                            <div
                                class="flex flex-col space-y-1.5"
                                v-if="(props.index && props.index?.published_at) || props.index?.approval?.change_notes"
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
                <Drawer>
                    <DrawerTrigger>
                        <Button>{{ props.index ? 'Update' : 'Create' }} Index</Button>
                    </DrawerTrigger>
                    <DrawerContent class="mx-auto max-w-lg">
                        <DrawerHeader>
                            <DrawerTitle>{{ props.index ? 'Update' : 'Create' }} Index</DrawerTitle>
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
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('approve_index')">
                                        <Switch id="approve-directly" v-model="form.approve_directly" />
                                        <Label for="approve-directly">Approve Directly</Label>
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('publish_index')">
                                        <Switch id="publish-directly" v-model="form.publish_directly" />
                                        <Label for="publish-directly">Publish Directly</Label>
                                    </div>
                                    <p class="text-sm text-muted-foreground" aria-live="polite">{{ submitSummary }}</p>
                                </div>
                            </DrawerDescription>
                        </DrawerHeader>
                        <DrawerFooter class="container grid grid-cols-2">
                            <Button @click="submitIndex">Submit</Button>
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
