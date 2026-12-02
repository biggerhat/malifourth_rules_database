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
    faq: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return null;
        },
    },
    faq_categories: {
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
    category: null,
    sort_order: 0,
    answer: '',
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.faq?.title ?? '';
    form.category = props.faq?.category ?? null;
    form.sort_order = props.faq?.sort_order ?? 0;
    form.answer = props.faq?.answer ?? '';
    form.internal_notes = props.faq?.internal_notes ?? '';
    form.change_notes = props.faq?.published_at ? '' : (props.faq?.approval?.change_notes ?? '');
    form.batch_id = props.faq?.published_at ? null : (props.faq?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`faq:${(props.faq as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'category',
    'sort_order',
    'answer',
    'internal_notes',
    'change_notes',
]);

const submitUrl = computed(() => (props.faq ? route('admin.faqs.update', { faq: (props.faq as { slug: string }).slug }) : route('admin.faqs.store')));
</script>

<template>
    <Head title="FAQ Information" />

    <ContentFormShell
        label="FAQ"
        model="faq"
        :existing="props.faq"
        :form="form"
        :batches="props.batches"
        :submit-url="submitUrl"
        :autosave="autosave"
    >
        <Tabs default-value="content">
            <TabsList>
                <TabsTrigger value="content">Content</TabsTrigger>
                <TabsTrigger value="notes">Notes</TabsTrigger>
            </TabsList>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.title"
                            label="Question"
                            compact
                            single-line
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="category">Category</Label>
                        <div class="flex">
                            <Select id="category" v-model="form.category">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Select Category" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="cat in props.faq_categories" :value="cat.value" :key="cat.value">
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <CircleX class="my-auto ml-2 text-destructive" v-if="form.category" @click="form.category = null" />
                        </div>
                        <InputError :message="form.errors.category" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="sort_order">Sort Order</Label>
                        <Input id="sort_order" type="number" v-model="form.sort_order" placeholder="0" />
                        <InputError :message="form.errors.sort_order" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.answer"
                            label="Answer"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.answer" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="notes" force-mount class="data-[state=inactive]:hidden">
                <NotesFields :form="form" :existing="props.faq" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
