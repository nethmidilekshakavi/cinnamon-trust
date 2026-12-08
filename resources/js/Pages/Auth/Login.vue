<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const loginAs = computed(() => usePage().props.loginAs ?? null);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />

    <div class="grid min-h-screen bg-[#FBF6EA] lg:grid-cols-2">
        <div class="relative hidden overflow-hidden p-14 text-white lg:flex lg:flex-col lg:justify-between [&>*]:relative [&>*]:z-10" style="background-image: url('/images/auth/a46c193ad095787a7cae5413dda85e26.jpg'), linear-gradient(135deg, #0B3B2C, #14503A 55%, #8A5427); background-size: cover; background-position: center;">
            <div style="position:absolute;inset:0;z-index:0;background:linear-gradient(180deg, rgba(11,59,44,0.80), rgba(11,59,44,0.50) 50%, rgba(11,59,44,0.88));"></div>
            <Link href="/" class="flex items-center gap-3">
                <span class="grid h-20 w-20 place-items-center overflow-hidden rounded-full bg-white ring-4 ring-[#E3B04B]/80">
                    <img src="/images/welcome/logo2.png" alt="" class="h-full w-full object-cover mix-blend-multiply" />
                </span>
                <span class="text-3xl font-extrabold tracking-tight">Cinnamon Trust</span>
            </Link>
            <div>
                <h2 class="text-5xl font-extrabold leading-tight text-[#E3B04B] xl:text-7xl">Welcome back</h2>
                <p class="mt-5 max-w-lg text-xl text-white/90 xl:text-2xl">
                    Sri Lankan cinnamon brands and buyers around the world, in one marketplace.
                </p>
            </div>
            <p class="text-sm text-white/60">Pure Ceylon cinnamon. Verified brands.</p>
        </div>

        <div class="flex items-center justify-center px-5 py-10">
            <div class="w-full max-w-md">
                <Link href="/" class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="grid h-11 w-11 place-items-center overflow-hidden rounded-full bg-white ring-2 ring-[#14503A]/40">
                        <img src="/images/welcome/logo2.png" alt="" class="h-full w-full object-cover mix-blend-multiply" />
                    </span>
                    <span class="text-lg font-bold text-[#14503A]">Cinnamon Trust</span>
                </Link>

                <div class="rounded-3xl bg-white p-7 shadow-xl ring-1 ring-[#14503A]/10 sm:p-9">
                    <h1 class="text-2xl font-extrabold text-[#14241B]">Log in</h1>
                    <p class="mt-1 text-sm text-[#14241B]/60">Enter your email and password.</p>

                    <div v-if="status" class="mt-4 rounded-xl bg-green-50 px-4 py-2 text-sm font-medium text-green-700">{{ status }}</div>

                    <form @submit.prevent="submit" class="mt-6 space-y-5">
                        <div>
                            <label for="email" class="block text-sm font-semibold text-[#14241B]">Email</label>
                            <input id="email" v-model="form.email" type="email" required autofocus autocomplete="username"
                                class="mt-1 w-full rounded-xl border border-[#14503A]/20 bg-[#FBF6EA]/50 px-4 py-3 text-[#14241B] focus:border-[#14503A] focus:ring-[#14503A]" />
                            <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold text-[#14241B]">Password</label>
                            <div class="relative">
                                <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" required autocomplete="current-password"
                                    class="mt-1 w-full rounded-xl border border-[#14503A]/20 bg-[#FBF6EA]/50 px-4 py-3 pr-16 text-[#14241B] focus:border-[#14503A] focus:ring-[#14503A]" />
                                <button type="button" @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#14503A]">
                                    {{ showPassword ? 'Hide' : 'Show' }}
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <label class="flex items-center gap-2 text-[#14241B]/80">
                                <input v-model="form.remember" type="checkbox" class="rounded border-[#14503A]/40 text-[#14503A] focus:ring-[#14503A]" />
                                Remember me
                            </label>
                            <Link v-if="canResetPassword" :href="route('password.request')" class="font-semibold text-[#14503A] hover:underline">Forgot password?</Link>
                        </div>

                        <button type="submit" :disabled="form.processing"
                            class="w-full rounded-full bg-[#14503A] py-3 text-base font-bold text-white shadow transition hover:bg-[#0B3B2C] disabled:opacity-60">
                            Log in
                        </button>
                    </form>

                    <p class="mt-6 text-center text-sm text-[#14241B]/70">
                        New here?
                        <Link :href="route('register')" class="font-bold text-[#14503A] hover:underline">Create an account</Link>
                    </p>
                </div>
                <p class="mt-5 text-center text-sm"><Link href="/" class="text-[#14241B]/60 hover:underline">Back to home</Link></p>
            </div>
        </div>
    </div>
</template>
