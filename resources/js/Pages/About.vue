<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MarketLayout from '@/Layouts/MarketLayout.vue';

const buyerSteps = [
    ['Browse', 'Search products from Sri Lankan brands and filter by category, quality, grade and district.'],
    ['Order', 'Check the quality facts, choose a quantity and pay securely at checkout.'],
    ['Rate', 'When your order arrives, mark it received and rate the seller.'],
];

const sellerSteps = [
    ['Register your brand', 'Create an account, add your brand details and your logo.'],
    ['List products', 'Add products with grade, ingredients, quantity and expiry date.'],
    ['Sell and grow', 'Receive orders, mark them shipped and build your rating.'],
];

const values = [
    ['Verified ratings', 'Only buyers whose order was delivered can rate a seller, one rating per order.'],
    ['Quality facts up front', 'Every product shows grade, ingredients, net quantity and expiry so buyers can compare.'],
    ['Made for Sri Lankan brands', 'Small and growing brands get one place to be found by buyers worldwide.'],
];
</script>

<template>
    <Head title="About" />
    <MarketLayout>
        <section class="relative overflow-hidden bg-gradient-to-br from-[#0B3B2C] via-[#14503A] to-[#8A5427] text-white">
            <div class="mx-auto max-w-6xl px-4 py-20 text-center sm:py-28">
                <p class="text-sm font-semibold uppercase tracking-widest text-[#E3B04B]">About Cinnamon Trust</p>
                <h1 class="mt-3 font-extrabold leading-tight" style="font-size: clamp(2rem, 6vw, 3.8rem);">
                    Pure Ceylon cinnamon,<br />straight from Sri Lankan brands
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-lg text-white/85">
                    {{ $page.props.site?.about_intro || 'Cinnamon Trust is an online marketplace where Sri Lankan cinnamon brands list their products and buyers around the world can discover, compare and order them with confidence.' }}
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <Link :href="route('market.index')" class="rounded-full bg-[#E3B04B] px-8 py-3 font-bold text-[#14241B] hover:bg-[#f0c260]">Browse the marketplace</Link>
                    <Link :href="route('seller.create')" class="rounded-full border border-white/60 px-8 py-3 font-semibold hover:bg-white/10">Sell with us</Link>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16">
            <div class="grid items-center gap-10 md:grid-cols-2">
                <div>
                    <h2 class="text-3xl font-extrabold text-[#14503A]">Why Ceylon cinnamon?</h2>
                    <p class="mt-4 leading-relaxed text-[#14241B]/80">
                        Sri Lanka is famous for true cinnamon (Cinnamomum verum), known for its delicate, sweet flavour and thin, layered quills. Buyers often struggle to tell real Ceylon cinnamon from cheaper look-alikes.
                    </p>
                    <p class="mt-3 leading-relaxed text-[#14241B]/80">
                        Cinnamon Trust makes this easier. Each seller shows clear product facts, and every rating comes from a real, delivered order.
                    </p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3 md:grid-cols-1 lg:grid-cols-3">
                    <div v-for="[title, text] in values" :key="title" class="rounded-2xl bg-white p-5 shadow ring-1 ring-[#14503A]/10">
                        <h3 class="font-bold text-[#14503A]">{{ title }}</h3>
                        <p class="mt-2 text-sm text-[#14241B]/70">{{ text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-[#F4EBD3] py-16">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="text-center text-3xl font-extrabold text-[#14503A]">How it works</h2>

                <div class="mt-10 grid gap-8 md:grid-cols-2">
                    <div class="rounded-3xl bg-white p-7 shadow ring-1 ring-[#14503A]/10">
                        <p class="text-sm font-semibold uppercase tracking-wider text-[#B5832F]">For buyers</p>
                        <ol class="mt-5 space-y-5">
                            <li v-for="([title, text], i) in buyerSteps" :key="title" class="flex gap-4">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#14503A] font-bold text-white">{{ i + 1 }}</span>
                                <div>
                                    <h3 class="font-bold">{{ title }}</h3>
                                    <p class="text-sm text-[#14241B]/70">{{ text }}</p>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <div class="rounded-3xl bg-white p-7 shadow ring-1 ring-[#14503A]/10">
                        <p class="text-sm font-semibold uppercase tracking-wider text-[#B5832F]">For sellers</p>
                        <ol class="mt-5 space-y-5">
                            <li v-for="([title, text], i) in sellerSteps" :key="title" class="flex gap-4">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#E3B04B] font-bold text-[#14241B]">{{ i + 1 }}</span>
                                <div>
                                    <h3 class="font-bold">{{ title }}</h3>
                                    <p class="text-sm text-[#14241B]/70">{{ text }}</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-4xl px-4 py-16 text-center">
            <h2 class="text-3xl font-extrabold text-[#14503A]">About this project</h2>
            <p class="mt-4 leading-relaxed text-[#14241B]/80">
                Cinnamon Trust is a final-year BSc (Hons) Software Engineering project at Canterbury Christ Church University (Saegis Campus), built by T.K.N.D. Kavindi under the supervision of Ms. Ashani Gallage.
                It is a working prototype: the products and brands shown are sample data and payments run in test mode, so no real money is handled.
            </p>
            <div class="mt-8">
                <Link :href="route('register')" class="rounded-full bg-[#14503A] px-8 py-3 font-bold text-white hover:bg-[#0B3B2C]">Create an account</Link>
            </div>
        </section>
    </MarketLayout>
</template>