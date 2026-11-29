<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useUnsavedChangesWarning } from '@/composables/useUnsavedChangesWarning';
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
import axios from 'axios';
import DraggableContent from '@/components/DraggableContent.vue';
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
    fetchViewData();
});

const { markSubmitting } = useUnsavedChangesWarning(form);

const submitIndex = () => {
    markSubmitting();
    if (props.index) {
        form.post(route('admin.indices.update', { index: props.index.slug }));
    } else {
        form.post(route('admin.indices.store'));
    }
};

const viewData = ref(null);

const fetchViewData = () => {
    axios.post(route('admin.indices.preview'), { title: form.title, content: form.content, change_notes: form.change_notes }).then((response) => {
        viewData.value = response.data;
        viewData.value = JSON.parse(JSON.stringify(response.data));
    });
};

const contentUpdate = (newOrder) => {
    form.content = newOrder;
    console.log(form.content);
};

const contentNewContent = (content) => {
    form.content = content;
    fetchViewData();
};

const changeNotesUpdate = (newOrder) => {
    form.change_notes = newOrder;
};

const changeNotesNewContent = (content) => {
    form.change_notes = content;
    fetchViewData();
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
                                <DraggableContent
                                    v-if="viewData"
                                    @update:content-order="contentUpdate"
                                    @update:new-content="contentNewContent"
                                    :content="viewData.content ?? []"
                                    label="Index Content"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                    :key="viewData.content"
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
                                <DraggableContent
                                    v-if="viewData"
                                    @update:content-order="changeNotesUpdate"
                                    @update:new-content="changeNotesNewContent"
                                    :content="viewData.change_notes ?? []"
                                    label="Change Notes"
                                    :indices="props.indices"
                                    :sections="props.sections"
                                    :pages="props.pages"
                                    :key="viewData.change_notes"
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
