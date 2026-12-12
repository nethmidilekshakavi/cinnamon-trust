<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const user = usePage().props.auth.user;

const nav = [
    { label: 'Dashboard', href: () => route('admin.dashboard'), match: 'admin.dashboard' },
    { label: 'Brands', href: () => route('admin.brands.index'), match: 'admin.brands.*' },
    { label: 'Categories', href: () => route('admin.categories.index'), match: 'admin.categories.*' },
    { label: 'Form options', href: () => route('admin.options.index'), match: 'admin.options.*' },
    { label: 'Site settings', href: () => route('admin.settings.edit'), match: 'admin.settings.*' },
];

const active = (m) => route().current(m);
</script>

<template>
    <div class="min-h-screen bg-[#FFF8E7] text-[#14241B]">
        <header class="bg-[#14503A] text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                <Link :href="route('admin.dashboard')" class="flex items-center gap-3">
                    <img src="/images/welcome/logo2.png" alt="" class="h-9 w-9 rounded-full bg-white object-contain" onerror="this.style.display='none'" />
                    <span>
                        <span class="block text-lg font-extrabold leading-tight">Cinnamon Trust</span>
                        <span class="block text-xs font-semibold text-[#E3B04B]">Owner / Admin</span>
                    </span>
                </Link>
                <div class="flex items-center gap-3 text-sm">
                    <Link :href="route('market.index')" class="hidden hover:text-[#E3B04B] sm:block">View website</Link>
                    <span class="hidden text-white/70 sm:block">{{ user.name }}</span>
                    <Link :href="route('logout')" method="post" as="button" class="rounded-full border border-white/40 px-4 py-1.5 font-semibold hover:bg-white/10">Log out</Link>
                </div>
            </div>
            <nav class="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-4 pb-3 text-sm font-semibold">
                <Link v-for="n in nav" :key="n.label" :href="n.href()"
                    class="whitespace-nowrap rounded-full px-4 py-1.5 transition"
                    :class="active(n.match) ? 'bg-[#E3B04B] text-[#14241B]' : 'text-white/85 hover:bg-white/10'">{{ n.label }}</Link>
            </nav>
        </header>
        <main class="mx-auto max-w-6xl px-4 py-8">
            <slot />
        </main>
    </div>
</template>