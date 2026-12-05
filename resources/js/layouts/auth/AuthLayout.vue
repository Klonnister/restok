<template>
    <div class="min-h-screen flex">
        <div class="w-full flex">
            <div
                class="hidden md:block w-1/2 bg-cover bg-center relative dark:brightness-80"
                style="background-image: url('/images/decoration/login.jpg')"
            >
                <div class="absolute top-5 left-5">
                    <div class="border border-white/70 text-white text-xs font-bold px-3 py-1 tracking-widest uppercase">
                        LOGO
                    </div>
                </div>
            </div>

            <div class="w-full md:w-1/2 bg-surface flex items-center justify-center px-12 py-10 min-h-screen">
                <div class="w-full max-w-xs">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
