<script setup>
import SellerLayout from '@/Layouts/SellerLayout.vue';
import BrandForm from '@/Components/Seller/BrandForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ districts: Array, options: Object });

const heroStyle = {
    backgroundImage: "url('/images/market/hero.jpg'), url('/images/categories/cinnamon-sticks.jpg')",
    backgroundSize: 'cover',
    backgroundPosition: 'center',
};

const benefits = [
    ['1', 'Reach buyers worldwide', 'Foreign buyers browse and order directly from your brand.'],
    ['2', 'Show your quality facts', 'Grade, ingredients, quantity, dates and batch code on every product.'],
    ['3', 'Build your rating', 'Verified buyers rate you after their order is delivered.'],
];
</script>

<template>
    <Head title="Open your brand" />

    <SellerLayout minimal>
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:py-12 lg:grid-cols-5">
            <aside class="relative overflow-hidden rounded-3xl text-white shadow-xl lg:col-span-2" :style="heroStyle">
                <div class="absolute inset-0 bg-gradient-to-b from-[#0B3B2C]/85 via-[#0B3B2C]/80 to-[#0B3B2C]/95"></div>
                <div class="relative flex h-full flex-col p-7 sm:p-9 lg:sticky lg:top-6">
                    <p class="text-sm font-semibold uppercase tracking-wider text-[#E3B04B]">Sell on Cinnamon Trust</p>
                    <h1 class="mt-3 text-3xl font-extrabold leading-tight sm:text-4xl">Open your brand and sell your cinnamon to the world</h1>
                    <p class="mt-3 text-white/80">Open to Sri Lankan Ceylon cinnamon brands. Six short steps, then add your products.</p>

                    <ul class="mt-8 space-y-5">
                        <li v-for="[n, title, text] in benefits" :key="n" class="flex gap-4">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#E3B04B] font-bold text-[#14241B]">{{ n }}</span>
                            <div>
                                <p class="font-bold">{{ title }}</p>
                                <p class="text-sm text-white/75">{{ text }}</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </aside>

            <div class="lg:col-span-3">
                <BrandForm mode="create" :options="options" />
            </div>
        </div>
    </SellerLayout>
</template>