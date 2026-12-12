<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

defineProps({ groups: Array });

const forms = reactive({});
const formFor = (key) => {
    if (!forms[key]) forms[key] = useForm({ group: key, label: '', label_si: '', sort_order: 0, is_active: true });
    return forms[key];
};
const addOption = (key) => {
    const f = formFor(key);
    f.post(route('admin.options.store'), { preserveScroll: true, onSuccess: () => f.reset('label', 'label_si') });
};

const editing = ref(null);
const draft = reactive({ label: '', label_si: '', sort_order: 0, is_active: true });
const editError = ref('');
const startEdit = (o) => {
    editing.value = o.id;
    editError.value = '';
    draft.label = o.label;
    draft.label_si = o.label_si ?? '';
    draft.sort_order = o.sort_order;
    draft.is_active = !!o.is_active;
};
const save = (o) => {
    router.put(route('admin.options.update', o.id), { ...draft }, {
        preserveScroll: true,
        onError: (e) => { editError.value = e.label || ''; },
        onSuccess: () => { editing.value = null; },
    });
};
const toggle = (o) => {
    router.put(route('admin.options.update', o.id), { label: o.label, label_si: o.label_si ?? '', sort_order: o.sort_order, is_active: !o.is_active }, { preserveScroll: true });
};

const remove = (o) => {
    const note = o.used ? ' ' + o.used + ' brand(s) use it and will have to choose again.' : '';
    if (!confirm('Delete "' + o.label + '"?' + note)) return;
    router.delete(route('admin.options.destroy', o.id), { preserveScroll: true });
};

const input = 'rounded-xl border border-[#E8DFC9] px-3 py-2 text-sm focus:border-[#14503A] focus:ring-[#14503A]';
</script>

<template>
    <Head title="Form options" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Form options</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">
            These are the choices sellers see in the brand registration form. Add a new choice, give it a Sinhala name, change the order or hide it.
            If you rename or delete an option, brands that already chose it are updated too.
        </p>

        <section v-for="g in groups" :key="g.key" class="mt-8 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-6">
            <h2 class="text-lg font-extrabold">{{ g.title }}</h2>

            <form @submit.prevent="addOption(g.key)" class="mt-4 flex flex-wrap items-end gap-3">
                <div class="min-w-[12rem] flex-1">
                    <label class="text-sm font-semibold">English name</label>
                    <input v-model="formFor(g.key).label" type="text" :class="input" class="mt-1 block w-full" />
                    <p v-if="formFor(g.key).errors.label" class="mt-1 text-sm text-red-600">{{ formFor(g.key).errors.label }}</p>
                </div>
                <div class="min-w-[12rem] flex-1">
                    <label class="text-sm font-semibold">Sinhala name (optional)</label>
                    <input v-model="formFor(g.key).label_si" type="text" :class="input" class="mt-1 block w-full" />
                </div>
                <div>
                    <label class="text-sm font-semibold">Order</label>
                    <input v-model="formFor(g.key).sort_order" type="number" min="0" max="999" :class="input" class="mt-1 block w-24" />
                </div>
                <button type="submit" :disabled="formFor(g.key).processing || !formFor(g.key).label.trim()"
                    class="rounded-full bg-[#14503A] px-6 py-2.5 text-sm font-bold text-white disabled:opacity-40">Add option</button>
            </form>

            <ul class="mt-4 divide-y divide-black/5">
                <li v-for="o in g.options" :key="o.id" class="flex flex-wrap items-center gap-3 py-3">
                    <template v-if="editing === o.id">
                        <div class="min-w-[10rem] flex-1">
                            <input v-model="draft.label" type="text" placeholder="English name" :class="input" class="block w-full" />
                            <p v-if="editError" class="mt-1 text-sm text-red-600">{{ editError }}</p>
                        </div>
                        <input v-model="draft.label_si" type="text" placeholder="Sinhala name" :class="input" class="min-w-[10rem] flex-1" />
                        <input v-model="draft.sort_order" type="number" min="0" max="999" :class="input" class="w-24" />
                        <label class="flex items-center gap-2 text-sm font-semibold">
                            <input v-model="draft.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show
                        </label>
                        <button type="button" @click="save(o)" class="rounded-full bg-[#14503A] px-5 py-1.5 text-sm font-bold text-white">Save</button>
                        <button type="button" @click="editing = null" class="rounded-full border border-black/20 px-5 py-1.5 text-sm font-semibold">Cancel</button>
                    </template>
                    <template v-else>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ o.label }}</p>
                            <p class="truncate text-xs text-[#14241B]/55">Sinhala: {{ o.label_si || '-' }} &middot; order {{ o.sort_order }} &middot; {{ o.used }} in use</p>
                        </div>
                        <button type="button" @click="toggle(o)" class="rounded-full px-3 py-1 text-xs font-bold"
                            :class="o.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600'">{{ o.is_active ? 'Visible' : 'Hidden' }}</button>
                        <button type="button" @click="startEdit(o)" class="rounded-full border border-[#14503A] px-4 py-1.5 text-sm font-semibold text-[#14503A] hover:bg-[#14503A]/5">Edit</button>
                        <button type="button" @click="remove(o)" class="rounded-full border border-red-500 px-4 py-1.5 text-sm font-semibold text-red-600 hover:bg-red-50">Delete</button>
                    </template>
                </li>
                <li v-if="!g.options.length" class="py-3 text-sm text-[#14241B]/55">No options yet.</li>
            </ul>
        </section>
    </AdminLayout>
</template>