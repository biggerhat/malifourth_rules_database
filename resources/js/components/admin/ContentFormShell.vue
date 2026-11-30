<script setup lang="ts">
import ReviewBanner from '@/components/ReviewBanner.vue';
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
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { hasPermission } from '@/composables/hasPermission';
import type { useDraftAutosave } from '@/composables/useDraftAutosave';
import { useUnsavedChangesWarning } from '@/composables/useUnsavedChangesWarning';
import type { InertiaForm } from '@inertiajs/vue3';
import { CircleX } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Everything around the fields of a versioned content form: heading, change-request banner, draft
 * restore prompt, unsaved-changes guard, and the submit drawer (batch, approve/publish directly,
 * what-will-happen summary). The fields themselves go in the default slot.
 */
const props = withDefaults(
    defineProps<{
        /** Singular display name, e.g. "Season Page". */
        label: string;
        /** Snake-case model name for permissions, e.g. "season_page". */
        model: string;
        /** The item being edited, or null when creating. */
        existing?: Record<string, any> | null;
        form: InertiaForm<any>;
        batches?: { id: number; title: string }[] | Record<string, any>;
        /** Where the form posts: the update URL when editing, the store URL when creating. */
        submitUrl: string;
        autosave?: ReturnType<typeof useDraftAutosave> | null;
        /** Override the "make sure you want a NEW …" warning shown when creating. */
        newWarning?: string;
        editWarning?: string;
    }>(),
    { existing: null, batches: () => [], autosave: null, newWarning: undefined, editWarning: undefined },
);

const { markSubmitting } = useUnsavedChangesWarning(props.form);

const submit = () => {
    markSubmitting();
    props.form.post(props.submitUrl, { onSuccess: () => props.autosave?.clear() });
};

const summary = computed(() => {
    if (props.form.approve_directly && props.form.publish_directly) return 'Saved, approved and published immediately.';
    if (props.form.approve_directly) return 'Saved and approved. It will be ready to publish.';
    if (props.form.publish_directly) return 'Saved and published immediately.';
    return 'Saved as a draft and sent for review. Reviewers will be notified.';
});

const batchList = computed(() => (Array.isArray(props.batches) ? props.batches : Object.values(props.batches)));
const back = () => history.back();
</script>

<template>
    <!-- eslint-disable vue/no-mutating-props -- the Inertia form object is deliberately shared with the page that owns it -->
    <Card>
        <CardHeader>
            <CardTitle>{{ label }} Form</CardTitle>
            <CardDescription>
                Create and Edit {{ label }} Information
                <span class="text-destructive" v-if="!existing">
                    <br />{{ newWarning ?? `Make sure you want an entirely NEW ${label}.` }} <br />
                    {{ editWarning ?? `If you just want to update or change an existing ${label}, you need to edit it.` }}
                </span>
            </CardDescription>
        </CardHeader>
        <CardContent>
            <ReviewBanner :approval="existing?.approval" />
            <div
                v-if="autosave?.available.value"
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
                <slot />
            </form>
        </CardContent>
        <CardFooter>
            <div class="my-auto ml-auto flex">
                <slot name="footer-actions" />
                <Drawer>
                    <DrawerTrigger>
                        <Button>{{ existing ? 'Update' : 'Create' }} {{ label }}</Button>
                    </DrawerTrigger>
                    <DrawerContent class="mx-auto max-w-lg">
                        <DrawerHeader>
                            <DrawerTitle>{{ existing ? 'Update' : 'Create' }} {{ label }}</DrawerTitle>
                            <DrawerDescription>
                                <div class="container mx-auto mt-2 max-w-lg overflow-y-auto">
                                    <div class="mb-4 flex">
                                        <Select id="batch" v-model="form.batch_id">
                                            <SelectTrigger class="w-full">
                                                <SelectValue placeholder="Select Batch" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem v-for="batch in batchList" :value="batch.id" :key="batch.id">{{
                                                    batch.title
                                                }}</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <button
                                            v-if="form.batch_id"
                                            type="button"
                                            class="my-auto ml-2 text-destructive"
                                            aria-label="Clear batch"
                                            @click="form.batch_id = null"
                                        >
                                            <CircleX />
                                        </button>
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission(`approve_${model}`)">
                                        <Switch id="approve-directly" v-model="form.approve_directly" />
                                        <Label for="approve-directly">Approve Directly</Label>
                                    </div>
                                    <div class="mb-4 flex items-center space-x-2" v-if="hasPermission(`publish_${model}`)">
                                        <Switch id="publish-directly" v-model="form.publish_directly" />
                                        <Label for="publish-directly">Publish Directly</Label>
                                    </div>
                                    <p class="text-sm text-muted-foreground" aria-live="polite">{{ summary }}</p>
                                </div>
                            </DrawerDescription>
                        </DrawerHeader>
                        <DrawerFooter class="container grid grid-cols-2">
                            <Button @click="submit">Submit</Button>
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
