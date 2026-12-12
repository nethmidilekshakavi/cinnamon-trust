<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ settings: Object });

const form = useForm({ ...props.settings });

const save = () => form.put(route('admin.settings.update'), { preserveScroll: true });

const input = 'mt-1 block w-full rounded-xl border border-[#E8DFC9] bg-white px-4 py-3 text-sm focus:border-[#14503A] focus:ring-[#14503A]';

const groups = [
    { title: 'Announcement banner', hint: 'Shown at the very top of the website. Leave empty to hide it.', fields: [
        ['announcement', 'Announcement', 'text', 'For example: Free shipping on orders over $50 this week!'],
    ] },
    { title: 'Home page', hint: 'Texts on the welcome page and the About page.', fields: [
        ['hero_subtitle', 'Home page text under the title', 'text'],
        ['welcome_heading', 'Home page heading (second section)', 'text'],
        ['about_intro', 'About page introduction', 'textarea'],
    ] },
    { title: 'Footer and contact', hint: 'Shown in the footer of every page.', fields: [
        ['footer_about', 'Footer description', 'text'],
        ['contact_email', 'Email', 'email'],
        ['phone_1', 'Phone 1', 'text'],
        ['phone_2', 'Phone 2 (optional)', 'text'],
        ['address_1', 'Address line 1', 'text'],
        ['address_2', 'Address line 2 (optional)', 'text'],
    ] },
    { title: 'Social media', hint: 'Optional. Links appear in the footer when filled.', fields: [
        ['facebook_url', 'Facebook page', 'url', 'https://facebook.com/...'],
        ['instagram_url', 'Instagram page', 'url', 'https://instagram.com/...'],
    ] },
];
</script>

<template>
    <Head title="Site settings" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Site settings</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">Change the texts and contact details of the website without touching any code.</p>

        <form @submit.prevent="save" class="mt-6 space-y-6">
            <section v-for="g in groups" :key="g.title" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-6">
                <h2 class="text-lg font-extrabold">{{ g.title }}</h2>
                <p class="text-sm text-[#14241B]/55">{{ g.hint }}</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div v-for="[key, label, type, ph] in g.fields" :key="key" :class="type === 'textarea' || key === 'announcement' || key === 'footer_about' || key === 'hero_subtitle' ? 'sm:col-span-2' : ''">
                        <label :for="key" class="text-sm font-semibold">{{ label }}</label>
                        <textarea v-if="type === 'textarea'" :id="key" v-model="form[key]" rows="3" :class="input"></textarea>
                        <input v-else :id="key" v-model="form[key]" :type="type" :placeholder="ph || ''" :class="input" />
                        <p v-if="form.errors[key]" class="mt-1 text-sm text-red-600">{{ form.errors[key] }}</p>
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-4">
                <button type="submit" :disabled="form.processing" class="rounded-full bg-[#E3B04B] px-8 py-3 text-sm font-bold text-[#14241B] shadow hover:bg-[#f0c260] disabled:opacity-60">
                    {{ form.processing ? 'Saving...' : 'Save settings' }}
                </button>
                <span v-if="form.recentlySuccessful" class="text-sm font-semibold text-green-700">Saved. The website is updated.</span>
            </div>
        </form>
    </AdminLayout>
</template>