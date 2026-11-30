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
    scheme: {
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
    seasons: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
    schemes: {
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
    faqs: {
        type: [Object, Array],
        required: false,
        default() {
            return {};
        },
    },
});

const form = useForm({
    title: '',
    season_id: null,
    prerequisites: '',
    reveal: '',
    scoring: '',
    additional: '',
    front_image: null,
    back_image: null,
    combination_image: null,
    next_scheme_1: null,
    next_scheme_2: null,
    next_scheme_3: null,
    next_scheme_4: null,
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
    form.title = props.scheme?.title ?? '';
    form.season_id = props.scheme?.season_id ?? null;
    form.prerequisites = props.scheme?.prerequisites ?? '';
    form.reveal = props.scheme?.reveal ?? '';
    form.scoring = props.scheme?.scoring ?? '';
    form.additional = props.scheme?.additional ?? '';
    form.next_scheme_1 = props.scheme?.next_scheme_1 ?? null;
    form.next_scheme_2 = props.scheme?.next_scheme_2 ?? null;
    form.next_scheme_3 = props.scheme?.next_scheme_3 ?? null;
    form.next_scheme_4 = props.scheme?.next_scheme_4 ?? null;
    form.internal_notes = props.scheme?.internal_notes ?? '';
    form.change_notes = props.scheme?.published_at ? '' : (props.scheme?.approval?.change_notes ?? '');
    form.batch_id = props.scheme?.published_at ? null : (props.scheme?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`scheme:${(props.scheme as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'season_id',
    'prerequisites',
    'reveal',
    'scoring',
    'additional',
    'next_scheme_1',
    'next_scheme_2',
    'next_scheme_3',
    'next_scheme_4',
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

const submitScheme = () => {
    markSubmitting();
    if (props.scheme) {
        form.post(route('admin.schemes.update', { scheme: props.scheme.slug }), { onSuccess: () => autosave.clear() });
    } else {
        form.post(route('admin.schemes.store'), { onSuccess: () => autosave.clear() });
    }
};
</script>

<template>
    <Head title="Scheme Information" />

    <Card>
        <CardHeader>
            <CardTitle>Scheme Form</CardTitle>
            <CardDescription>
                Create and Edit Scheme Information
                <span class="text-destructive" v-if="!props.scheme"
                    ><br />Make sure you want an entirely NEW Scheme. <br />
                    If you just want to update or change an existing Scheme, you need to edit it.</span
                >
            </CardDescription>
        </CardHeader>
        <CardContent>
            <ReviewBanner :approval="(props.scheme as Record<string, any> | null)?.approval" />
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
                        <TabsTrigger value="images">Images</TabsTrigger>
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
                                    placeholder="Scheme Title"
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
                                <Label for="next_scheme_1">Next Available Scheme 1</Label>
                                <div class="flex">
                                    <Select id="next_scheme_1" v-model="form.next_scheme_1">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Next Scheme 1" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="s in props.schemes" :value="s.id" :key="s.id">
                                                {{ s.display_name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <CircleX class="my-auto ml-2 text-destructive" v-if="form.next_scheme_1" @click="form.next_scheme_1 = null" />
                                </div>
                                <InputError :message="form.errors.next_scheme_1" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="next_scheme_2">Next Available Scheme 2</Label>
                                <div class="flex">
                                    <Select id="next_scheme_2" v-model="form.next_scheme_2">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Next Scheme 2" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="s in props.schemes" :value="s.id" :key="s.id">
                                                {{ s.display_name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <CircleX class="my-auto ml-2 text-destructive" v-if="form.next_scheme_2" @click="form.next_scheme_2 = null" />
                                </div>
                                <InputError :message="form.errors.next_scheme_2" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="next_scheme_3">Next Available Scheme 3</Label>
                                <div class="flex">
                                    <Select id="next_scheme_3" v-model="form.next_scheme_3">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Next Scheme 3" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="s in props.schemes" :value="s.id" :key="s.id">
                                                {{ s.display_name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <CircleX class="my-auto ml-2 text-destructive" v-if="form.next_scheme_3" @click="form.next_scheme_3 = null" />
                                </div>
                                <InputError :message="form.errors.next_scheme_3" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="next_scheme_4">Next Available Scheme 4</Label>
                                <div class="flex">
                                    <Select id="next_scheme_4" v-model="form.next_scheme_4">
                                        <SelectTrigger class="w-full">
                                            <SelectValue placeholder="Select Next Scheme 4" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="s in props.schemes" :value="s.id" :key="s.id">
                                                {{ s.display_name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <CircleX class="my-auto ml-2 text-destructive" v-if="form.next_scheme_4" @click="form.next_scheme_4 = null" />
                                </div>
                                <InputError :message="form.errors.next_scheme_4" />
                            </div>
                        </div>
                    </TabsContent>
                    <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                        <div class="grid w-full items-center gap-4 pt-4">
                            <div class="flex flex-col space-y-1.5">
                                <RichContentEditor
                                    v-model="form.prerequisites"
                                    label="Prerequisites"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                />
                                <InputError :message="form.errors.prerequisites" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <RichContentEditor
                                    v-model="form.reveal"
                                    label="Reveal"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                />
                                <InputError :message="form.errors.reveal" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <RichContentEditor
                                    v-model="form.scoring"
                                    label="Scoring"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                />
                                <InputError :message="form.errors.scoring" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <RichContentEditor
                                    v-model="form.additional"
                                    label="Additional"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                />
                                <InputError :message="form.errors.additional" />
                            </div>
                        </div>
                    </TabsContent>
                    <TabsContent value="images" force-mount class="data-[state=inactive]:hidden">
                        <div class="grid w-full items-center gap-4 pt-4">
                            <div class="flex flex-col space-y-1.5" v-if="props.scheme?.front_image">
                                <Label>Current Front Image</Label>
                                <img :src="props.scheme.front_image" :alt="props.scheme.title" class="w-75" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="front_image">{{ props.scheme?.front_image ? 'New ' : '' }}Front Image</Label>
                                <Input
                                    id="front_image"
                                    type="file"
                                    accept=".jpeg,.jpg,.png,.webp"
                                    @input="form.front_image = $event.target.files[0]"
                                />
                                <InputError :message="form.errors.front_image" />
                            </div>
                            <div class="flex flex-col space-y-1.5" v-if="props.scheme?.back_image">
                                <Label>Current Back Image</Label>
                                <img :src="props.scheme.back_image" :alt="props.scheme.title" class="w-75" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="back_image">{{ props.scheme?.back_image ? 'New ' : '' }}Back Image</Label>
                                <Input id="back_image" type="file" accept=".jpeg,.jpg,.png,.webp" @input="form.back_image = $event.target.files[0]" />
                                <InputError :message="form.errors.back_image" />
                            </div>
                            <div class="flex flex-col space-y-1.5" v-if="props.scheme?.combination_image">
                                <Label>Current Combination Image</Label>
                                <img :src="props.scheme.combination_image" :alt="props.scheme.title" class="w-75" />
                            </div>
                            <div class="flex flex-col space-y-1.5">
                                <Label for="combination_image">{{ props.scheme?.combination_image ? 'New ' : '' }}Combination Image</Label>
                                <Input
                                    id="combination_image"
                                    type="file"
                                    accept=".jpeg,.jpg,.png,.webp"
                                    @input="form.combination_image = $event.target.files[0]"
                                />
                                <InputError :message="form.errors.combination_image" />
                            </div>
                        </div>
                    </TabsContent>
                    <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                        <div class="grid w-full items-center gap-4 pt-4">
                            <div
                                class="flex flex-col space-y-1.5"
                                v-if="(props.scheme && props.scheme?.published_at) || props.scheme?.approval?.change_notes"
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
                        <Button>{{ props.scheme ? 'Update' : 'Create' }} Scheme</Button>
                    </DrawerTrigger>
                    <DrawerContent class="mx-auto max-w-lg">
                        <DrawerHeader>
                            <DrawerTitle>{{ props.scheme ? 'Update' : 'Create' }} Scheme</DrawerTitle>
                            <DrawerDescription>
                                <div class="container mx-auto mt-2 max-w-lg overflow-y-auto">
                                    <div class="mb-4 flex">
                                        <Select id="batch" v-model="form.batch_id">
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
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('approve_scheme')">
                                        <Switch id="approve-directly" v-model="form.approve_directly" />
                                        <Label for="approve-directly">Approve Directly</Label>
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission('publish_scheme')">
                                        <Switch id="publish-directly" v-model="form.publish_directly" />
                                        <Label for="publish-directly">Publish Directly</Label>
                                    </div>
                                    <p class="text-sm text-muted-foreground" aria-live="polite">{{ submitSummary }}</p>
                                </div>
                            </DrawerDescription>
                        </DrawerHeader>
                        <DrawerFooter class="container grid grid-cols-2">
                            <Button @click="submitScheme">Submit</Button>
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
