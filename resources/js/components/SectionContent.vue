<script setup lang="ts">
import ParsedContent from '@/components/ParsedContent.vue';
import { Clipboard } from 'lucide-vue-next';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

const props = defineProps({
    title: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    slug: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    left_column: {
        type: [Object, Array, String],
        required: false,
        default() {
            return '';
        },
    },
    right_column: {
        type: [Object, Array, String],
        required: false,
        default() {
            return '';
        },
    },
    published_at: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
    published_by: {
        type: String,
        required: false,
        default() {
            return '';
        },
    },
});

const copyLink = () => {
    navigator.clipboard.writeText(route('rules.section.view', props.slug));

    toast('Link Copied');

    shareOpen.value = false;
};

const shareOpen = ref(false);
</script>

<template>
    <div class="mt-4">
        <div class="flex justify-between">
            <div class="mb-2 border-b text-xl"><span v-if="props.title" v-html="props.title"></span></div>
            <div @click="copyLink">
                <Clipboard class="w-4" />
                <!--                <DropdownMenu v-model:open="shareOpen">-->
                <!--                    <DropdownMenuTrigger :as-child="true">-->
                <!--                        <Share2 class="w-4" />-->
                <!--                    </DropdownMenuTrigger>-->
                <!--                    <DropdownMenuContent align="end" class="w-56">-->
                <!--                        <DropdownMenuLabel class="p-0 font-normal">-->
                <!--                            <div-->
                <!--                                @click="copyLink"-->
                <!--                                class="flex items-center my-auto gap-2 px-1 py-1.5 text-left text-sm"-->
                <!--                            >-->
                <!--                                <Clipboard /> Copy Link-->
                <!--                            </div>-->
                <!--                        </DropdownMenuLabel>-->
                <!--                    </DropdownMenuContent>-->
                <!--                </DropdownMenu>-->
            </div>
        </div>
        <div class="grid" :class="props.right_column && props.right_column.length > 0 ? 'lg:grid-cols-2' : 'grid-cols-1'">
            <div class="px-2">
                <ParsedContent :content="props.left_column" />
            </div>
            <div v-if="props.right_column && props.right_column.length > 0" class="px-2 lg:border-l lg:border-secondary">
                <ParsedContent :content="props.right_column" />
            </div>
        </div>
    </div>
</template>
