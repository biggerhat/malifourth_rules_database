<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    title: string;
    description?: string | null;
    /** Absolute URL of the canonical/live version of this content. Defaults to the current URL (without query string). */
    canonical?: string | null;
    /** Set true on superseded/history/utility views so they don't compete with the live page for ranking. */
    noindex?: boolean;
    /** Absolute URL of a social preview image. Defaults to the site icon. */
    ogImage?: string | null;
    /** og:type — "website" by default, "article" for rule content. */
    ogType?: string;
    /** Optional schema.org structured data, serialised to a JSON-LD script tag. */
    jsonLd?: Record<string, unknown> | Record<string, unknown>[] | null;
}>();

const page = usePage();

const currentUrl = computed(() => {
    const location = (page.props.ziggy as { location?: string } | undefined)?.location;
    return location ? location.split('?')[0] : null;
});

const origin = computed(() => {
    try {
        return currentUrl.value ? new URL(currentUrl.value).origin : '';
    } catch {
        return '';
    }
});

const canonicalUrl = computed(() => (props.noindex && !props.canonical ? null : (props.canonical ?? currentUrl.value)));
const image = computed(() => props.ogImage ?? (origin.value ? `${origin.value}/android-chrome-512x512.png` : null));
// Never ship a page without a description: fall back to a generic one built from the title.
const metaDescription = computed(() => props.description || `${props.title} — Malifaux 4th Edition Rules Compendium.`);
const jsonLdString = computed(() => (props.jsonLd ? JSON.stringify(props.jsonLd).replace(/</g, '\\u003c') : null));
</script>

<template>
    <Head :title="props.title">
        <meta head-key="description" name="description" :content="metaDescription" />
        <link v-if="canonicalUrl" head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta v-if="props.noindex" head-key="robots" name="robots" content="noindex, follow" />
        <meta head-key="og:title" property="og:title" :content="props.title" />
        <meta head-key="og:description" property="og:description" :content="metaDescription" />
        <meta head-key="og:type" property="og:type" :content="props.ogType ?? 'website'" />
        <meta v-if="canonicalUrl" head-key="og:url" property="og:url" :content="canonicalUrl" />
        <meta v-if="image" head-key="og:image" property="og:image" :content="image" />
        <meta head-key="twitter:card" name="twitter:card" :content="props.ogImage ? 'summary_large_image' : 'summary'" />
        <meta v-if="image" head-key="twitter:image" name="twitter:image" :content="image" />
        <component :is="'script'" v-if="jsonLdString" head-key="json-ld" type="application/ld+json">{{ jsonLdString }}</component>
    </Head>
</template>
