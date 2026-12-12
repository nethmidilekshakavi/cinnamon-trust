<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({ categories: Array });

const page = usePage();
const deleteError = computed(() => page.props.errors?.category);

const add = useForm({ name: '', name_si: '', sort_order: 0, is_active: true, image: null });
const addFile = ref(null);
const addCategory = () => add.post(route('admin.categories.store'), {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => { add.reset(); if (addFile.value) addFile.value.value = ''; },
});

const imageError = computed(() => page.props.errors?.image);
const uploadImage = (c, e) => {
    const file = e.target.files[0];
    if (!file) return;
    router.post(route('admin.categories.image', c.id), { image: file }, { preserveScroll: true, forceFormData: true });
    e.target.value = '';
};
const removeImage = (c) => router.delete(route('admin.categories.image.remove', c.id), { preserveScroll: true });

const editing = ref(null);
const draft = reactive({ name: '', name_si: '', sort_order: 0, is_active: true });
const errors = ref({});

const startEdit = (c) => {
    editing.value = c.id;
    draft.name = c.name;
    draft.name_si = c.name_si ?? '';
    draft.sort_order = c.sort_order;
    draft.is_active = !!c.is_active;
    errors.value = {};
};

const save = (c) => {
    router.put(route('admin.categories.update', c.id), { ...draft }, {
        preserveScroll: true,
        onError: (e) => { errors.value = e; },
        onSuccess: () => { editing.value = null; },
    });
};

const toggle = (c) => {
    router.put(route('admin.categories.update', c.id), { name: c.name, sort_order: c.sort_order, is_active: !c.is_active }, { preserveScroll: true });
};

const remove = (c) => {
    if (!confirm('Delete the category "' + c.name + '"?')) return;
    router.delete(route('admin.categories.destroy', c.id), { preserveScroll: true });
};

const input = 'rounded-xl border border-[#E8DFC9] px-3 py-2 text-sm focus:border-[#14503A] focus:ring-[#14503A]';
</script>

<template>
    <Head title="Categories" />

    <AdminLayout>
        <h1 class="text-3xl font-extrabold">Categories</h1>
        <p class="mt-1 text-sm text-[#14241B]/60">These appear in the marketplace filters, the product form and the website footer. Hidden categories are not shown to buyers or sellers.</p>

        <form @submit.prevent="addCategory" class="mt-6 flex flex-wrap items-end gap-3 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <div class="min-w-[14rem] flex-1">
                <label class="text-sm font-semibold">New category</label>
                <input v-model="add.name" type="text" placeholder="For example: Cinnamon soap" :class="input" class="mt-1 block w-full" />
                <p v-if="add.errors.name" class="mt-1 text-sm text-red-600">{{ add.errors.name }}</p>
            </div>
            <div class="min-w-[12rem] flex-1">
                <label class="text-sm font-semibold">Sinhala name (optional)</label>
                <input v-model="add.name_si" type="text" :class="input" class="mt-1 block w-full" />
            </div>
            <div>
                <label class="text-sm font-semibold">Order</label>
                <input v-model="add.sort_order" type="number" min="0" max="999" :class="input" class="mt-1 block w-24" />
            </div>
            <div>
                <label class="text-sm font-semibold">Image (optional)</label>
                <input ref="addFile" type="file" accept="image/*" @input="add.image = $event.target.files[0]" class="mt-1 block w-56 text-sm" />
                <p v-if="add.errors.image" class="mt-1 text-sm text-red-600">{{ add.errors.image }}</p>
            </div>
            <label class="flex items-center gap-2 pb-2 text-sm font-semibold">
                <input v-model="add.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show to buyers
            </label>
            <button type="submit" :disabled="add.processing || !add.name.trim()" class="rounded-full bg-[#14503A] px-7 py-2.5 text-sm font-bold text-white disabled:opacity-40">Add category</button>
        </form>

        <p v-if="imageError" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700">{{ imageError }}</p>
        <p v-if="deleteError" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700">{{ deleteError }}</p>

        <div class="mt-6 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5">
            <p v-if="!categories.length" class="p-10 text-center text-[#14241B]/55">No categories yet.</p>

            <ul v-else class="divide-y divide-black/5">
                <li v-for="c in categories" :key="c.id" class="flex flex-wrap items-center gap-3 p-4 sm:px-6">
                    <template v-if="editing === c.id">
                        <div class="min-w-[12rem] flex-1">
                            <input v-model="draft.name" type="text" :class="input" class="block w-full" />
                            <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
                        </div>
                        <input v-model="draft.name_si" type="text" placeholder="Sinhala name" :class="input" class="min-w-[10rem] flex-1" />
                        <input v-model="draft.sort_order" type="number" min="0" max="999" :class="input" class="w-24" />
                        <label class="flex items-center gap-2 text-sm font-semibold">
                            <input v-model="draft.is_active" type="checkbox" class="rounded border-[#E8DFC9] text-[#14503A] focus:ring-[#14503A]" /> Show
                        </label>
                        <button type="button" @click="save(c)" class="rounded-full bg-[#14503A] px-5 py-1.5 text-sm font-bold text-white">Save</button>
                        <button type="button" @click="editing = null" class="rounded-full border border-black/20 px-5 py-1.5 text-sm font-semibold">Cancel</button>
                    </template>

                    <template v-else>
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-[#14503A]/10">
                            <img v-if="c.image_url" :src="c.image_url" :alt="c.name" class="h-full w-full object-cover" />
                            <span v-else class="grid h-full w-full place-items-center text-xs text-[#14241B]/40">No image</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ c.name }}<span v-if="c.name_si" class="ml-2 text-sm font-normal text-[#14241B]/55">{{ c.name_si }}</span></p>
                            <p class="text-xs text-[#14241B]/55">{{ c.products_count }} product{{ c.products_count === 1 ? '' : 's' }} &middot; order {{ c.sort_order }} &middot; /{{ c.slug }}</p>
                        </div>
                        <label class="cursor-pointer rounded-full border border-black/20 px-3 py-1 text-xs font-semibold hover:bg-black/5">
                            {{ c.image_url ? 'Change image' : 'Add image' }}
                            <input type="file" accept="image/*" class="hidden" @change="uploadImage(c, $event)" />
                        </label>
                        <button v-if="c.image_url" type="button" @click="removeImage(c)" class="text-xs font-semibold text-red-600 hover:underline">Remove image</button>
                        <button type="button" @click="toggle(c)" class="rounded-full px-3 py-1 text-xs font-bold"
                            :class="c.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600'">{{ c.is_active ? 'Visible' : 'Hidden' }}</button>
                        <button type="button" @click="startEdit(c)" class="rounded-full border border-[#14503A] px-4 py-1.5 text-sm font-semibold text-[#14503A] hover:bg-[#14503A]/5">Edit</button>
                        <button type="button" @click="remove(c)" class="rounded-full border border-red-500 px-4 py-1.5 text-sm font-semibold text-red-600 hover:bg-red-50">Delete</button>
                    </template>
                </li>
            </ul>
        </div>
    </AdminLayout>
</template>