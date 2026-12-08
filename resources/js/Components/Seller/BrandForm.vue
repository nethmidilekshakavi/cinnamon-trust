<script setup>
import { computed, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    mode: { type: String, default: 'create' },
    brand: { type: Object, default: () => ({}) },
    options: { type: Object, required: true },
});

const editing = computed(() => props.mode === 'edit');
const b = props.brand ?? {};

const form = useForm({
    ...(props.mode === 'edit' ? { _method: 'put' } : {}),
    name: b.name ?? '',
    description: b.description ?? '',
    category: b.category ?? '',
    brand_type: b.brand_type ?? '',
    tagline: b.tagline ?? '',
    year_established: b.year_established ?? '',
    business_type: b.business_type ?? '',
    business_reg_no: b.business_reg_no ?? '',
    country: 'Sri Lanka',
    postal_code: b.postal_code ?? '',
    district: b.district ?? '',
    address: b.address ?? '',
    contact_phone: b.contact_phone ?? '',
    website: b.website ?? '',
    business_email: b.business_email ?? '',
    whatsapp: b.whatsapp ?? '',
    facebook_url: b.facebook_url ?? '',
    instagram_url: b.instagram_url ?? '',
    linkedin_url: b.linkedin_url ?? '',
    target_markets: [...(b.target_markets ?? [])],
    shipping_methods: [...(b.shipping_methods ?? [])],
    accepts_bulk: !!b.accepts_bulk,
    moq: b.moq ?? '',
    certifications: [...(b.certifications ?? [])],
    quality_description: b.quality_description ?? '',
    logo: null,
    remove_logo: false,
    cover: null,
    remove_cover: false,
    gallery: [],
    remove_gallery: [],
    certificate_files: [],
    remove_certificates: [],
});

// ----- steps -----
const steps = [
    { title: 'Your brand', fields: ['name', 'description', 'category', 'brand_type', 'tagline', 'year_established'] },
    { title: 'Business and location', fields: ['business_type', 'business_reg_no', 'country', 'postal_code', 'district', 'address'] },
    { title: 'Contact', fields: ['contact_phone', 'website', 'business_email', 'whatsapp', 'facebook_url', 'instagram_url', 'linkedin_url'] },
    { title: 'Market and shipping', fields: ['target_markets', 'shipping_methods', 'accepts_bulk', 'moq'] },
    { title: 'Certifications', fields: ['certifications', 'certificate_files', 'quality_description'] },
    { title: 'Brand media', fields: ['logo', 'cover', 'gallery'] },
];

const required = {
    name: 'Brand name',
    category: 'Brand category',
    brand_type: 'Brand type',
    tagline: 'Tagline',
    year_established: 'Year established',
    business_type: 'Business type',
    country: 'Country',
    district: 'District',
    business_email: 'Business email',
    target_markets: 'Target market',
    shipping_methods: 'Shipping method',
};

const step = ref(0);
const clientErrors = reactive({});
const errorFor = (f) => clientErrors[f] || form.errors[f];

const stepOf = (key) => {
    const root = String(key).split('.')[0];
    return steps.findIndex((s) => s.fields.includes(root));
};

const checkStep = (i) => {
    let ok = true;
    for (const f of steps[i].fields) {
        delete clientErrors[f];
        if (required[f]) {
            const v = form[f];
            const empty = Array.isArray(v) ? v.length === 0 : v === '' || v === null || v === undefined;
            if (empty) {
                clientErrors[f] = required[f] + ' is required.';
                ok = false;
            }
        }
    }
    return ok;
};

const top = ref(null);
const scrollTop = () => top.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });

const next = () => {
    if (checkStep(step.value)) {
        step.value = Math.min(step.value + 1, steps.length - 1);
        scrollTop();
    }
};
const back = () => {
    step.value = Math.max(step.value - 1, 0);
    scrollTop();
};
const goTo = (i) => {
    if (editing.value || i <= step.value) {
        step.value = i;
        scrollTop();
    }
};

// ----- helpers for the form -----
const field = 'mt-1 block w-full rounded-xl border border-[#E8DFC9] bg-white px-4 py-3 text-sm shadow-sm focus:border-[#14503A] focus:ring-[#14503A]';
const years = Array.from({ length: new Date().getFullYear() - 1899 }, (_, i) => new Date().getFullYear() - i);

const toggle = (list, value) => {
    const i = list.indexOf(value);
    if (i === -1) list.push(value);
    else list.splice(i, 1);
};

const fileUrl = (p) => '/storage/' + p;
const fileName = (p) => String(p).split('/').pop();

// logo
const logoPreview = ref(null);
const pickLogo = (e) => {
    const file = e.target.files[0] ?? null;
    form.logo = file;
    form.remove_logo = false;
    logoPreview.value = file ? URL.createObjectURL(file) : null;
};
const logoShown = computed(() => {
    if (logoPreview.value) return logoPreview.value;
    if (form.remove_logo) return null;
    return props.brand.logo_path ? fileUrl(props.brand.logo_path) : null;
});

// cover
const coverPreview = ref(null);
const pickCover = (e) => {
    const file = e.target.files[0] ?? null;
    form.cover = file;
    form.remove_cover = false;
    coverPreview.value = file ? URL.createObjectURL(file) : null;
};
const coverShown = computed(() => {
    if (coverPreview.value) return coverPreview.value;
    if (form.remove_cover) return null;
    return props.brand.cover_path ? fileUrl(props.brand.cover_path) : null;
});

// gallery (max 6)
const galleryPreviews = ref([]);
const existingGallery = computed(() => (props.brand.gallery ?? []).filter((p) => !form.remove_gallery.includes(p)));
const galleryCount = computed(() => existingGallery.value.length + form.gallery.length);
const pickGallery = (e) => {
    for (const file of Array.from(e.target.files)) {
        if (galleryCount.value >= 6) break;
        form.gallery.push(file);
        galleryPreviews.value.push(URL.createObjectURL(file));
    }
    e.target.value = '';
};
const dropNewGallery = (i) => {
    form.gallery.splice(i, 1);
    galleryPreviews.value.splice(i, 1);
};

// certificate files (max 4)
const existingCerts = computed(() => (props.brand.certificate_files ?? []).filter((p) => !form.remove_certificates.includes(p)));
const certCount = computed(() => existingCerts.value.length + form.certificate_files.length);
const pickCerts = (e) => {
    for (const file of Array.from(e.target.files)) {
        if (certCount.value >= 4) break;
        form.certificate_files.push(file);
    }
    e.target.value = '';
};

// ----- submit -----
const submit = () => {
    for (let i = 0; i < steps.length; i++) {
        if (!checkStep(i)) {
            step.value = i;
            scrollTop();
            return;
        }
    }

    const url = editing.value ? route('seller.brand.update') : route('seller.brand.store');

    form
        .transform((d) => ({
            ...d,
            accepts_bulk: d.accepts_bulk ? 1 : 0,
            remove_logo: d.remove_logo ? 1 : 0,
            remove_cover: d.remove_cover ? 1 : 0,
        }))
        .post(url, {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                const first = Object.keys(errors).map(stepOf).filter((i) => i >= 0).sort()[0];
                if (first !== undefined) {
                    step.value = first;
                    scrollTop();
                }
            },
            onSuccess: () => {
                if (editing.value) {
                    form.logo = null;
                    form.cover = null;
                    form.gallery = [];
                    form.certificate_files = [];
                    form.remove_logo = false;
                    form.remove_cover = false;
                    form.remove_gallery = [];
                    form.remove_certificates = [];
                    logoPreview.value = null;
                    coverPreview.value = null;
                    galleryPreviews.value = [];
                }
            },
        });
};

const hasServerErrors = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <form @submit.prevent="submit" novalidate class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-8">
        <div ref="top"></div>

        <!-- progress -->
        <ol class="mb-6 flex items-center gap-1 sm:gap-2">
            <li v-for="(s, i) in steps" :key="s.title" class="flex flex-1 flex-col items-center">
                <button type="button" @click="goTo(i)" class="flex w-full flex-col items-center gap-1 focus:outline-none">
                    <span class="grid h-9 w-9 place-items-center rounded-full text-sm font-bold transition"
                        :class="i === step ? 'bg-[#14503A] text-[#E3B04B] ring-4 ring-[#E3B04B]/40' : i < step ? 'bg-[#E3B04B] text-[#14241B]' : 'bg-[#F4EBD3] text-[#14241B]/60'">
                        {{ i < step ? '&#10003;' : i + 1 }}
                    </span>
                    <span class="hidden text-center text-[11px] font-semibold leading-tight sm:block" :class="i === step ? 'text-[#14503A]' : 'text-[#14241B]/55'">{{ s.title }}</span>
                </button>
            </li>
        </ol>
        <div class="mb-6 h-1.5 overflow-hidden rounded-full bg-[#F4EBD3]">
            <div class="h-full rounded-full bg-[#14503A] transition-all" :style="{ width: ((step + 1) / steps.length) * 100 + '%' }"></div>
        </div>

        <p v-if="hasServerErrors" class="mb-5 rounded-xl bg-red-50 px-4 py-2 text-sm font-medium text-red-700">Please check the highlighted fields.</p>

        <!-- STEP 1 -->
        <section v-show="step === 0">
            <h2 class="text-xl font-extrabold">1. Your brand</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="text-sm font-semibold">Brand name</label>
                    <input id="name" v-model="form.name" type="text" placeholder="For example: Ceylon Gold Spice" :class="field" />
                    <InputError class="mt-2" :message="errorFor('name')" />
                </div>
                <div>
                    <label for="category" class="text-sm font-semibold">Brand category</label>
                    <select id="category" v-model="form.category" :class="field">
                        <option value="" disabled>Select a category</option>
                        <option v-for="o in options.categories" :key="o" :value="o">{{ o }}</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('category')" />
                </div>
                <div>
                    <label for="brand_type" class="text-sm font-semibold">Brand type</label>
                    <select id="brand_type" v-model="form.brand_type" :class="field">
                        <option value="" disabled>Select a type</option>
                        <option v-for="o in options.brandTypes" :key="o" :value="o">{{ o }}</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('brand_type')" />
                </div>
                <div>
                    <label for="tagline" class="text-sm font-semibold">Brand tagline</label>
                    <input id="tagline" v-model="form.tagline" type="text" maxlength="160" placeholder="A short line about your brand" :class="field" />
                    <InputError class="mt-2" :message="errorFor('tagline')" />
                </div>
                <div>
                    <label for="year" class="text-sm font-semibold">Year established</label>
                    <select id="year" v-model="form.year_established" :class="field">
                        <option value="" disabled>Select a year</option>
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('year_established')" />
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="text-sm font-semibold">About your brand <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <textarea id="description" v-model="form.description" rows="4"
                        placeholder="Tell buyers who you are, how long you have grown cinnamon and what makes your products special."
                        :class="field"></textarea>
                    <InputError class="mt-2" :message="errorFor('description')" />
                </div>
            </div>
        </section>

        <!-- STEP 2 -->
        <section v-show="step === 1">
            <h2 class="text-xl font-extrabold">2. Business and location</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="business_type" class="text-sm font-semibold">Business type</label>
                    <select id="business_type" v-model="form.business_type" :class="field">
                        <option value="" disabled>Select a business type</option>
                        <option v-for="o in options.businessTypes" :key="o" :value="o">{{ o }}</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('business_type')" />
                </div>
                <div>
                    <label for="reg" class="text-sm font-semibold">Business registration number <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="reg" v-model="form.business_reg_no" type="text" :class="field" />
                    <InputError class="mt-2" :message="errorFor('business_reg_no')" />
                </div>
                <div>
                    <label for="country" class="text-sm font-semibold">Country <span class="font-normal text-[#14241B]/50">(Sri Lankan brands only)</span></label>
                    <select id="country" v-model="form.country" :class="field" disabled>
                        <option value="" disabled>Select a country</option>
                        <option value="Sri Lanka">Sri Lanka</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('country')" />
                </div>
                <div>
                    <label for="district" class="text-sm font-semibold">District</label>
                    <select id="district" v-model="form.district" :class="field">
                        <option value="" disabled>Select a district</option>
                        <option v-for="d in options.districts" :key="d" :value="d">{{ d }}</option>
                    </select>
                    <InputError class="mt-2" :message="errorFor('district')" />
                </div>
                <div>
                    <label for="address" class="text-sm font-semibold">Address <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="address" v-model="form.address" type="text" :class="field" />
                    <InputError class="mt-2" :message="errorFor('address')" />
                </div>
                <div>
                    <label for="postal" class="text-sm font-semibold">Postal code <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="postal" v-model="form.postal_code" type="text" :class="field" />
                    <InputError class="mt-2" :message="errorFor('postal_code')" />
                </div>
            </div>
        </section>

        <!-- STEP 3 -->
        <section v-show="step === 2">
            <h2 class="text-xl font-extrabold">3. How buyers can reach you</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="business_email" class="text-sm font-semibold">Business email</label>
                    <input id="business_email" v-model="form.business_email" type="email" placeholder="hello@yourbrand.lk" :class="field" />
                    <InputError class="mt-2" :message="errorFor('business_email')" />
                </div>
                <div>
                    <label for="contact_phone" class="text-sm font-semibold">Contact phone <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="contact_phone" v-model="form.contact_phone" type="text" placeholder="+94 77 123 4567" :class="field" />
                    <InputError class="mt-2" :message="errorFor('contact_phone')" />
                </div>
                <div>
                    <label for="whatsapp" class="text-sm font-semibold">WhatsApp number <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="whatsapp" v-model="form.whatsapp" type="text" placeholder="+94 77 123 4567" :class="field" />
                    <InputError class="mt-2" :message="errorFor('whatsapp')" />
                </div>
                <div>
                    <label for="website" class="text-sm font-semibold">Website <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="website" v-model="form.website" type="url" placeholder="https://" :class="field" />
                    <InputError class="mt-2" :message="errorFor('website')" />
                </div>
                <div>
                    <label for="facebook" class="text-sm font-semibold">Facebook page <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="facebook" v-model="form.facebook_url" type="url" placeholder="https://facebook.com/..." :class="field" />
                    <InputError class="mt-2" :message="errorFor('facebook_url')" />
                </div>
                <div>
                    <label for="instagram" class="text-sm font-semibold">Instagram page <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="instagram" v-model="form.instagram_url" type="url" placeholder="https://instagram.com/..." :class="field" />
                    <InputError class="mt-2" :message="errorFor('instagram_url')" />
                </div>
                <div class="sm:col-span-2">
                    <label for="linkedin" class="text-sm font-semibold">LinkedIn page <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                    <input id="linkedin" v-model="form.linkedin_url" type="url" placeholder="https://linkedin.com/company/..." :class="field" />
                    <InputError class="mt-2" :message="errorFor('linkedin_url')" />
                </div>
            </div>
        </section>

        <!-- STEP 4 -->
        <section v-show="step === 3">
            <h2 class="text-xl font-extrabold">4. Market and shipping</h2>
            <div class="mt-5 space-y-6">
                <div>
                    <p class="text-sm font-semibold">Target market <span class="font-normal text-[#14241B]/50">(choose one or more)</span></p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button v-for="o in options.targetMarkets" :key="o" type="button" @click="toggle(form.target_markets, o)"
                            class="rounded-full border px-4 py-2 text-sm font-medium transition"
                            :class="form.target_markets.includes(o) ? 'border-[#14503A] bg-[#14503A] text-white' : 'border-[#E8DFC9] bg-white text-[#14241B] hover:border-[#14503A]'">
                            {{ o }}
                        </button>
                    </div>
                    <InputError class="mt-2" :message="errorFor('target_markets')" />
                </div>

                <div>
                    <p class="text-sm font-semibold">Available shipping methods <span class="font-normal text-[#14241B]/50">(choose one or more)</span></p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button v-for="o in options.shippingMethods" :key="o" type="button" @click="toggle(form.shipping_methods, o)"
                            class="rounded-full border px-4 py-2 text-sm font-medium transition"
                            :class="form.shipping_methods.includes(o) ? 'border-[#14503A] bg-[#14503A] text-white' : 'border-[#E8DFC9] bg-white text-[#14241B] hover:border-[#14503A]'">
                            {{ o }}
                        </button>
                    </div>
                    <InputError class="mt-2" :message="errorFor('shipping_methods')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-sm font-semibold">Accept bulk orders</p>
                        <div class="mt-2 inline-flex overflow-hidden rounded-full border border-[#E8DFC9]">
                            <button type="button" @click="form.accepts_bulk = true" class="px-6 py-2 text-sm font-semibold"
                                :class="form.accepts_bulk ? 'bg-[#14503A] text-white' : 'bg-white text-[#14241B]'">Yes</button>
                            <button type="button" @click="form.accepts_bulk = false" class="px-6 py-2 text-sm font-semibold"
                                :class="!form.accepts_bulk ? 'bg-[#14503A] text-white' : 'bg-white text-[#14241B]'">No</button>
                        </div>
                    </div>
                    <div v-if="form.accepts_bulk">
                        <label for="moq" class="text-sm font-semibold">Minimum order quantity (MOQ) <span class="font-normal text-[#14241B]/50">(optional)</span></label>
                        <input id="moq" v-model="form.moq" type="number" min="1" placeholder="For example: 100" :class="field" />
                        <InputError class="mt-2" :message="errorFor('moq')" />
                    </div>
                </div>
            </div>
        </section>

        <!-- STEP 5 -->
        <section v-show="step === 4">
            <h2 class="text-xl font-extrabold">5. Certifications and quality</h2>
            <p class="mt-1 text-sm text-[#14241B]/60">All optional. Buyers trust brands that show their standards.</p>
            <div class="mt-5 space-y-6">
                <div>
                    <p class="text-sm font-semibold">Certifications</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button v-for="o in options.certifications" :key="o" type="button" @click="toggle(form.certifications, o)"
                            class="rounded-full border px-4 py-2 text-sm font-medium transition"
                            :class="form.certifications.includes(o) ? 'border-[#B5832F] bg-[#E3B04B] text-[#14241B]' : 'border-[#E8DFC9] bg-white text-[#14241B] hover:border-[#B5832F]'">
                            {{ o }}
                        </button>
                    </div>
                    <InputError class="mt-2" :message="errorFor('certifications')" />
                </div>

                <div>
                    <p class="text-sm font-semibold">Upload certificates <span class="font-normal text-[#14241B]/50">(PDF, JPG or PNG, up to 4 files, 4 MB each)</span></p>
                    <ul v-if="existingCerts.length || form.certificate_files.length" class="mt-2 space-y-2">
                        <li v-for="p in existingCerts" :key="p" class="flex items-center justify-between rounded-xl bg-[#FBF6EA] px-4 py-2 text-sm">
                            <a :href="fileUrl(p)" target="_blank" class="truncate font-medium text-[#14503A] underline">{{ fileName(p) }}</a>
                            <button type="button" @click="form.remove_certificates.push(p)" class="ml-3 shrink-0 text-xs font-semibold text-red-600">Remove</button>
                        </li>
                        <li v-for="(f, i) in form.certificate_files" :key="'n' + i" class="flex items-center justify-between rounded-xl bg-[#FBF6EA] px-4 py-2 text-sm">
                            <span class="truncate">{{ f.name }}</span>
                            <button type="button" @click="form.certificate_files.splice(i, 1)" class="ml-3 shrink-0 text-xs font-semibold text-red-600">Remove</button>
                        </li>
                    </ul>
                    <input v-if="certCount < 4" type="file" multiple accept=".pdf,.jpg,.jpeg,.png" @change="pickCerts"
                        class="mt-3 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-[#14503A] file:px-5 file:py-2 file:font-semibold file:text-white" />
                    <InputError class="mt-2" :message="errorFor('certificate_files')" />
                </div>

                <div>
                    <label for="quality" class="text-sm font-semibold">Quality standards description</label>
                    <textarea id="quality" v-model="form.quality_description" rows="4"
                        placeholder="How do you grow, process and test your cinnamon?" :class="field"></textarea>
                    <InputError class="mt-2" :message="errorFor('quality_description')" />
                </div>
            </div>
        </section>

        <!-- STEP 6 -->
        <section v-show="step === 5">
            <h2 class="text-xl font-extrabold">6. Brand media</h2>
            <p class="mt-1 text-sm text-[#14241B]/60">All optional. You can change these later in your brand profile.</p>

            <div class="mt-5 space-y-8">
                <!-- logo -->
                <div>
                    <p class="text-sm font-semibold">Brand logo</p>
                    <div class="mt-2 flex flex-wrap items-center gap-5">
                        <div class="grid h-36 w-36 shrink-0 place-items-center overflow-hidden rounded-3xl bg-[#F4EBD3] ring-1 ring-black/5">
                            <img v-if="logoShown" :src="logoShown" alt="" class="h-full w-full object-cover" />
                            <span v-else class="text-4xl font-bold text-[#B5832F]">?</span>
                        </div>
                        <div class="min-w-0">
                            <input type="file" accept="image/png,image/jpeg,image/webp" @change="pickLogo"
                                class="block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-[#14503A] file:px-5 file:py-2 file:font-semibold file:text-white" />
                            <p class="mt-2 text-xs text-[#14241B]/55">JPG, PNG or WebP, up to 5 MB.</p>
                            <button v-if="editing && (props.brand.logo_path || logoPreview) && !form.remove_logo" type="button"
                                @click="form.remove_logo = true; form.logo = null; logoPreview = null"
                                class="mt-2 text-xs font-semibold text-red-600">Remove logo</button>
                            <InputError class="mt-2" :message="errorFor('logo')" />
                        </div>
                    </div>
                </div>

                <!-- cover -->
                <div>
                    <p class="text-sm font-semibold">Brand cover image</p>
                    <div class="mt-2 overflow-hidden rounded-3xl bg-[#F4EBD3] ring-1 ring-black/5">
                        <div class="grid aspect-[16/6] w-full place-items-center">
                            <img v-if="coverShown" :src="coverShown" alt="" class="h-full w-full object-cover" />
                            <span v-else class="text-sm font-medium text-[#B5832F]">Wide photo of your brand or farm</span>
                        </div>
                    </div>
                    <input type="file" accept="image/png,image/jpeg,image/webp" @change="pickCover"
                        class="mt-3 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-[#14503A] file:px-5 file:py-2 file:font-semibold file:text-white" />
                    <p class="mt-1 text-xs text-[#14241B]/55">JPG, PNG or WebP, up to 4 MB.</p>
                    <button v-if="editing && (props.brand.cover_path || coverPreview) && !form.remove_cover" type="button"
                        @click="form.remove_cover = true; form.cover = null; coverPreview = null"
                        class="mt-1 text-xs font-semibold text-red-600">Remove cover</button>
                    <InputError class="mt-2" :message="errorFor('cover')" />
                </div>

                <!-- gallery -->
                <div>
                    <p class="text-sm font-semibold">Brand gallery images <span class="font-normal text-[#14241B]/50">({{ galleryCount }} of 6)</span></p>
                    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div v-for="p in existingGallery" :key="p" class="relative aspect-square overflow-hidden rounded-2xl ring-1 ring-black/5">
                            <img :src="fileUrl(p)" alt="" class="h-full w-full object-cover" />
                            <button type="button" @click="form.remove_gallery.push(p)"
                                class="absolute right-2 top-2 rounded-full bg-black/70 px-2.5 py-1 text-xs font-bold text-white">Remove</button>
                        </div>
                        <div v-for="(u, i) in galleryPreviews" :key="'g' + i" class="relative aspect-square overflow-hidden rounded-2xl ring-1 ring-black/5">
                            <img :src="u" alt="" class="h-full w-full object-cover" />
                            <button type="button" @click="dropNewGallery(i)"
                                class="absolute right-2 top-2 rounded-full bg-black/70 px-2.5 py-1 text-xs font-bold text-white">Remove</button>
                        </div>
                    </div>
                    <input v-if="galleryCount < 6" type="file" multiple accept="image/png,image/jpeg,image/webp" @change="pickGallery"
                        class="mt-3 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-[#14503A] file:px-5 file:py-2 file:font-semibold file:text-white" />
                    <p class="mt-1 text-xs text-[#14241B]/55">JPG, PNG or WebP, up to 4 MB each.</p>
                    <InputError class="mt-2" :message="errorFor('gallery')" />
                </div>
            </div>
        </section>

        <!-- buttons -->
        <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-black/5 pt-6">
            <button v-if="step > 0" type="button" @click="back"
                class="rounded-full border border-[#14503A] px-7 py-3 text-sm font-bold text-[#14503A] hover:bg-[#14503A]/5">Back</button>

            <button v-if="step < steps.length - 1" type="button" @click="next"
                class="rounded-full bg-[#14503A] px-8 py-3 text-sm font-bold text-white shadow hover:bg-[#0B3B2C]">Next</button>

            <button v-if="step === steps.length - 1 || editing" type="submit" :disabled="form.processing"
                class="rounded-full bg-[#E3B04B] px-8 py-3 text-sm font-bold text-[#14241B] shadow hover:bg-[#f0c260] disabled:opacity-60">
                {{ form.processing ? 'Saving...' : editing ? 'Save changes' : 'Create my brand' }}
            </button>

            <span v-if="form.recentlySuccessful" class="text-sm font-semibold text-green-700">Saved.</span>
            <span class="ml-auto text-xs text-[#14241B]/50">Step {{ step + 1 }} of {{ steps.length }}</span>
        </div>
    </form>
</template>