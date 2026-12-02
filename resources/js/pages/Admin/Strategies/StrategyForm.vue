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
    strategy: {
        type: Object as PropType<any>,
        required: false,
        default() {
            return null;
        },
    },
    suit_options: {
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
    suit: null,
    setup: '',
    rules: '',
    scoring: '',
    additional: '',
    front_image: null,
    back_image: null,
    combination_image: null,
    internal_notes: '',
    change_notes: '',
    batch_id: null,
    publish_directly: false,
    approve_directly: false,
});

onMounted(() => {
    form.title = props.strategy?.title ?? '';
    form.season_id = props.strategy?.season_id ?? null;
    form.suit = props.strategy?.suit ?? null;
    form.setup = props.strategy?.setup ?? '';
    form.rules = props.strategy?.rules ?? '';
    form.scoring = props.strategy?.scoring ?? '';
    form.additional = props.strategy?.additional ?? '';
    form.internal_notes = props.strategy?.internal_notes ?? '';
    form.change_notes = props.strategy?.published_at ? '' : (props.strategy?.approval?.change_notes ?? '');
    form.batch_id = props.strategy?.published_at ? null : (props.strategy?.batch_id ?? null);
    autosave.start();
});

// Local safety net for long edits: offered back if the tab closes before saving.
const autosave = useDraftAutosave(`strategy:${(props.strategy as { slug?: string } | null)?.slug ?? 'new'}`, form, [
    'title',
    'season_id',
    'suit',
    'setup',
    'rules',
    'scoring',
    'additional',
    'internal_notes',
    'change_notes',
]);

const submitUrl = computed(() =>
    props.strategy ? route('admin.strategies.update', { strategy: (props.strategy as { slug: string }).slug }) : route('admin.strategies.store'),
);
</script>

<template>
    <Head title="Strategy Information" />

    <ContentFormShell
        label="Strategy"
        model="strategy"
        :existing="props.strategy"
        :form="form"
        :batches="props.batches"
        :submit-url="submitUrl"
        :autosave="autosave"
    >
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
                            placeholder="Strategy Title"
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
                        <Label for="suit">Suit</Label>
                        <div class="flex">
                            <Select id="suit" v-model="form.suit">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Select Suit" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="suit in props.suit_options" :value="suit.value" :key="suit.value">
                                        {{ suit.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <CircleX class="my-auto ml-2 text-destructive" v-if="form.suit" @click="form.suit = null" />
                        </div>
                        <InputError :message="form.errors.suit" />
                    </div>
                </div>
            </TabsContent>
            <TabsContent value="content" force-mount class="data-[state=inactive]:hidden">
                <div class="grid w-full items-center gap-4 pt-4">
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.setup"
                            label="Setup"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.setup" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <RichContentEditor
                            v-model="form.rules"
                            label="Rules"
                            :indices="props.indices"
                            :sections="props.sections"
                            :pages="props.pages"
                        />
                        <InputError :message="form.errors.rules" />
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
                    <div class="flex flex-col space-y-1.5" v-if="props.strategy?.front_image">
                        <Label>Current Front Image</Label>
                        <img :src="props.strategy.front_image" :alt="props.strategy.title" class="w-75" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="front_image">{{ props.strategy?.front_image ? 'New ' : '' }}Front Image</Label>
                        <Input id="front_image" type="file" accept=".jpeg,.jpg,.png,.webp" @input="form.front_image = $event.target.files[0]" />
                        <InputError :message="form.errors.front_image" />
                    </div>
                    <div class="flex flex-col space-y-1.5" v-if="props.strategy?.back_image">
                        <Label>Current Back Image</Label>
                        <img :src="props.strategy.back_image" :alt="props.strategy.title" class="w-75" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="back_image">{{ props.strategy?.back_image ? 'New ' : '' }}Back Image</Label>
                        <Input id="back_image" type="file" accept=".jpeg,.jpg,.png,.webp" @input="form.back_image = $event.target.files[0]" />
                        <InputError :message="form.errors.back_image" />
                    </div>
                    <div class="flex flex-col space-y-1.5" v-if="props.strategy?.combination_image">
                        <Label>Current Combination Image</Label>
                        <img :src="props.strategy.combination_image" :alt="props.strategy.title" class="w-75" />
                    </div>
                    <div class="flex flex-col space-y-1.5">
                        <Label for="combination_image">{{ props.strategy?.combination_image ? 'New ' : '' }}Combination Image</Label>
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
                <NotesFields :form="form" :existing="props.strategy" :indices="props.indices" :sections="props.sections" :pages="props.pages" />
            </TabsContent>
        </Tabs>
    </ContentFormShell>
</template>
