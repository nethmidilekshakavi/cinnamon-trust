<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ stats: Object, waiting: Array });

const cards = (s) => [
    { label: 'Waiting for approval', value: s.pending, href: route('admin.brands.index', { status: 'pending' }), hot: s.pending > 0 },
    { label: 'Approved brands', value: s.approved, href: route('admin.brands.index', { status: 'approved' }) },
    { label: 'Declined brands', value: s.declined, href: route('admin.brands.index', { status: 'declined' }) },
    { label: 'Products', value: s.products + ' (' + s.published + ' live)', href: null },
    { label: 'Orders', value: s.orders, href: null },
    { label: 'Users', value: s.users, href: null },
    { label: 'Categories', value: s.categories, href: route('admin.categories.index') },
];

const date = (d) => new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
    <Head title="Admin dashboard" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Dashboard</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">A quick look at your marketplace.</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <component :is="c.href ? Link : 'div'" v-for="c in cards(stats)" :key="c.label" :href="c.href || undefined"
                class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 transition"
                :class="[c.href ? 'hover:ring-[#14503A]' : '', c.hot ? 'ring-2 ring-[#E3B04B]' : '']">
                <p class="text-sm font-semibold text-[#14241B]/60">{{ c.label }}</p>
                <p class="mt-2 text-3xl font-extrabold text-[#14503A]">{{ c.value }}</p>
            </component>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold">Waiting for approval</h2>
                    <Link :href="route('admin.brands.index')" class="text-sm font-semibold text-[#14503A] hover:underline">See all</Link>
                </div>
                <p v-if="!waiting.length" class="mt-4 text-sm text-[#14241B]/55">No brands are waiting. All done!</p>
                <ul v-else class="mt-4 divide-y divide-black/5">
                    <li v-for="b in waiting" :key="b.id" class="flex items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ b.name }}</p>
                            <p class="truncate text-xs text-[#14241B]/55">{{ b.user?.name }} &middot; {{ b.district }} &middot; applied {{ date(b.created_at) }}</p>
                        </div>
                        <Link :href="route('admin.brands.show', b.id)" class="rounded-full bg-[#14503A] px-4 py-1.5 text-sm font-bold text-white hover:bg-[#0B3B2C]">Review</Link>
                    </li>
                </ul>
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5">
                <h2 class="text-lg font-extrabold">Manage the website</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li><Link :href="route('admin.categories.index')" class="font-semibold text-[#14503A] hover:underline">Categories</Link><span class="block text-[#14241B]/55">Add, rename, hide or reorder product categories.</span></li>
                    <li><Link :href="route('admin.settings.edit')" class="font-semibold text-[#14503A] hover:underline">Site settings</Link><span class="block text-[#14241B]/55">Contact details, home and about text, footer, announcement.</span></li>
                    <li><Link :href="route('admin.brands.index')" class="font-semibold text-[#14503A] hover:underline">Brand approvals</Link><span class="block text-[#14241B]/55">Approve or decline new sellers.</span></li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>