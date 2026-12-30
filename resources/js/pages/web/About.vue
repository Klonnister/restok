<script setup lang="ts">
import WebLayout from '@/layouts/web/WebLayout.vue'
import PageMeta from '@/components/PageMeta.vue'

defineOptions({ layout: WebLayout })
</script>

<template>
    <PageMeta
        title="Nosotros"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
    />

    <!-- Banner image -->
    <div class="relative w-full h-72 sm:h-96 lg:h-120 overflow-hidden bg-zinc-900">
        <img
            src="/images/decoration/banner-2.jpeg"
            alt="Nosotros"
            class="w-full h-full object-cover opacity-100 dark:opacity-50"
        />
    </div>

    <!-- Content -->
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">

        <h1 class="text-4xl font-bold text-zinc-900 dark:text-zinc-50 mb-8">
            Nuestra historia
        </h1>

        <div class="space-y-6 text-zinc-600 dark:text-zinc-300 leading-relaxed text-lg">
            <p>
                Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut
                labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco
                laboris nisi ut aliquip ex ea commodo consequat.
            </p>
            <p>
                Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt
                mollit anim id est laborum. Sed ut perspiciatis unde omnis iste natus error sit voluptatem
                accusantium doloremque laudantium.
            </p>
            <p>
                Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia
                consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam
                est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit.
            </p>
            <p>
                At vero eos et accusamus et iusto odio dignissimos ducimus qui blanditiis praesentium
                voluptatum deleniti atque corrupti quos dolores et quas molestias excepturi sint occaecati
                cupiditate non provident.
            </p>
        </div>

    </div>
</template>
