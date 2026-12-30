<script setup lang="ts">
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'

const props = withDefaults(defineProps<{
    title?:       string
    description?: string
    image?:       string | null
}>(), {
    title:       undefined,
    description: undefined,
    image:       undefined,
})

const page        = usePage()
const companyMeta = computed(() => (page.props as any).companyMeta as { name: string; logo: string | null })

const fullTitle = computed(() =>
    props.title ? `${props.title} | ${companyMeta.value.name}` : companyMeta.value.name
)

const ogImage = computed(() => props.image ?? companyMeta.value.logo ?? undefined)

const desc = computed(() => {
    if (!props.description) return ''
    return props.description
        .replace(/<[^>]+>/g, '')
        .replace(/[#*_`>~]/g, '')
        .replace(/\s+/g, ' ')
        .trim()
        .substring(0, 200)
})
</script>

<template>
    <Head>
        <title>{{ fullTitle }}</title>
        <meta name="description" :content="desc" />
        <meta property="og:site_name" :content="companyMeta.name" />
        <meta property="og:title" :content="fullTitle" />
        <meta property="og:description" :content="desc" />
        <meta property="og:type" content="website" />
        <meta v-if="ogImage" property="og:image" :content="ogImage" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="fullTitle" />
        <meta name="twitter:description" :content="desc" />
        <meta v-if="ogImage" name="twitter:image" :content="ogImage" />
    </Head>
</template>
