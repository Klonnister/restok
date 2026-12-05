<template>
    <div class="min-h-screen flex">
        <div class="w-full flex">
            <div
                class="hidden lg:block w-1/2 bg-cover bg-center relative dark:brightness-80"
                style="background-image: url('/images/decoration/login.jpg')"
            >
                <div class="absolute top-5 left-5">
                    <img src="/images/logos/logo-color.png" alt="Logo" class="h-8" />
                </div>
            </div>

            <div class="w-full lg:w-1/2 rk-bg-surface flex items-center justify-center px-12 py-10 min-h-screen">
                <div class="w-full max-w-xs">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
