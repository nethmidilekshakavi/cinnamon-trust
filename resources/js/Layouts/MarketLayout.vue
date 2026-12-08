<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const user = computed(() => usePage().props.auth?.user ?? null);
const isSeller = computed(() => !!usePage().props.isSeller);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[#FFF9EC] text-[#14241B]">
        <div v-if="$page.props.site?.announcement" class="bg-[#E3B04B] px-4 py-2 text-center text-sm font-bold text-[#14241B]">{{ $page.props.site.announcement }}</div>
        <header class="bg-[#0B3B2C] text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                <Link href="/" class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center overflow-hidden rounded-full bg-white ring-2 ring-[#E3B04B]/60">
                        <img src="/images/welcome/logo2.png" alt="" class="h-full w-full object-cover mix-blend-multiply" />
                    </span>
                    <span class="leading-tight">
                        <span class="block font-bold">Cinnamon Trust</span>
                        <span class="block text-xs text-white/70">Ceylon cinnamon marketplace</span>
                    </span>
                </Link>

                <nav class="flex flex-wrap items-center gap-4 text-sm font-medium">
                    <ThemeToggle />
                    <Link :href="route('market.index')" class="hover:text-[#E3B04B]">Marketplace</Link>
                    <Link :href="route('about')" class="hover:text-[#E3B04B]">About</Link>
                    <Link v-if="user" :href="route('orders.index')" class="hover:text-[#E3B04B]">My orders</Link>
                    <Link v-if="isSeller" :href="route('seller.dashboard')" class="hover:text-[#E3B04B]">Seller dashboard</Link>
                    <Link v-else :href="user ? route('seller.create') : route('start', 'seller')" class="hover:text-[#E3B04B]">Sell on Cinnamon Trust</Link>
                    <template v-if="user">
                        <Link :href="route('profile.edit')" class="hover:text-[#E3B04B]">{{ user.name }}</Link>
                        <Link :href="route('logout')" method="post" as="button" class="hover:text-[#E3B04B]">Log out</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="hover:text-[#E3B04B]">Log in</Link>
                        <Link :href="route('register')" class="rounded-full bg-[#E3B04B] px-4 py-1.5 font-semibold text-[#14241B]">Register</Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <SiteFooter />
        <footer v-if="false">
            Cinnamon Trust is a student prototype. Sellers and products shown are sample data.
        </footer>
    </div>
</template>