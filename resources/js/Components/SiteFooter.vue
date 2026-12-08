<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const year = new Date().getFullYear();

const site = computed(() => ({
    footer_about: 'A marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
    contact_email: 'cinnamontrust.lk@gmail.com',
    phone_1: '077 272 8738',
    phone_2: '070 772 8738',
    address_1: '31/3, Jayasinha Mawatha,',
    address_2: 'Beruwala, Sri Lanka',
    facebook_url: '',
    instagram_url: '',
    ...(page.props.site ?? {}),
}));

const categories = computed(() => {
    const list = page.props.siteCategories;
    return Array.isArray(list) && list.length ? list : ['Cinnamon sticks', 'Cinnamon powder', 'Cinnamon tea', 'Cinnamon oil'];
});

const tel = (p) => 'tel:' + String(p).replace(/[^\d+]/g, '');
</script>

<template>
    <footer class="bg-[#082A20] text-white">
        <div class="mx-auto max-w-6xl px-4 py-12">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-3">
                        <span class="grid h-14 w-14 place-items-center overflow-hidden rounded-full bg-white ring-2 ring-[#E3B04B]/70">
                            <img src="/images/welcome/logo2.png" alt="" class="h-full w-full object-cover mix-blend-multiply" />
                        </span>
                        <span class="text-xl font-extrabold">Cinnamon Trust</span>
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-white/70">{{ site.footer_about }}</p>

                    <div v-if="site.facebook_url || site.instagram_url" class="mt-4 flex gap-4 text-sm font-semibold">
                        <a v-if="site.facebook_url" :href="site.facebook_url" target="_blank" rel="noopener" class="text-[#E3B04B] hover:underline">Facebook</a>
                        <a v-if="site.instagram_url" :href="site.instagram_url" target="_blank" rel="noopener" class="text-[#E3B04B] hover:underline">Instagram</a>
                    </div>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">Explore</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li><Link :href="route('market.index')" class="hover:text-[#E3B04B]">Marketplace</Link></li>
                        <li><Link :href="route('about')" class="hover:text-[#E3B04B]">About us</Link></li>
                        <li><Link :href="route('seller.create')" class="hover:text-[#E3B04B]">Sell on Cinnamon Trust</Link></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">What you can buy</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li v-for="c in categories" :key="c">{{ c }}</li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold uppercase tracking-wider text-[#E3B04B]">Contact</h4>
                    <ul class="mt-4 space-y-2 text-sm text-white/75">
                        <li><a :href="'mailto:' + site.contact_email" class="hover:text-[#E3B04B]">{{ site.contact_email }}</a></li>
                        <li v-if="site.address_1">{{ site.address_1 }}</li>
                        <li v-if="site.address_2">{{ site.address_2 }}</li>
                        <li v-if="site.phone_1"><a :href="tel(site.phone_1)" class="hover:text-[#E3B04B]">{{ site.phone_1 }}</a></li>
                        <li v-if="site.phone_2"><a :href="tel(site.phone_2)" class="hover:text-[#E3B04B]">{{ site.phone_2 }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ year }} Cinnamon Trust. A final-year student project, Canterbury Christ Church University (Saegis Campus).</p>
                <p>Prototype: sample data, payments in test mode.</p>
            </div>
        </div>
    </footer>
</template>