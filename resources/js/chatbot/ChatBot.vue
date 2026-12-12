<script setup>
import { nextTick, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { brandAnswer, findAnswer, hasSinhala, KB, UI } from './engine.js';

const open = ref(false);
const lang = ref('en');
const input = ref('');
const listening = ref(false);
const speakOn = ref(true);
const notice = ref('');
const messages = ref([]);
const brands = ref([]);
const box = ref(null);

const SR = typeof window !== 'undefined' ? window.SpeechRecognition || window.webkitSpeechRecognition : null;
let recognition = null;

const t = (key) => UI[key][lang.value];
const greeting = () => KB.find((e) => e.id === 'greet');

const scrollDown = () => nextTick(() => { if (box.value) box.value.scrollTop = box.value.scrollHeight; });

let audioQueue = [];
let audioEl = null;

const stopAudio = () => {
    audioQueue = [];
    if (audioEl) {
        audioEl.pause();
        audioEl = null;
    }
    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
};

// split a long answer into pieces the online voice accepts (about 180 characters)
const pieces = (text) => {
    const out = [];
    let cur = '';
    for (const part of text.replace(/\s+/g, ' ').split(/(?<=[.!?])\s+/)) {
        if ((cur + ' ' + part).trim().length <= 180) {
            cur = (cur + ' ' + part).trim();
        } else {
            if (cur) out.push(cur);
            cur = part;
            while (cur.length > 180) {
                const cut = cur.lastIndexOf(' ', 180);
                out.push(cur.slice(0, cut > 0 ? cut : 180));
                cur = cur.slice(cut > 0 ? cut + 1 : 180);
            }
        }
    }
    if (cur) out.push(cur);
    return out;
};

// free online Sinhala voice (used only when the device has no Sinhala voice)
const playSinhala = (text) => {
    audioQueue = pieces(text);

    const next = () => {
        const q = audioQueue.shift();
        if (!q) { audioEl = null; return; }

        const a = new Audio('https://translate.google.com/translate_tts?ie=UTF-8&client=tw-ob&tl=si&q=' + encodeURIComponent(q));
        audioEl = a;
        a.onended = next;
        a.onerror = () => { audioQueue = []; notice.value = UI.ttsFail.si; };
        a.play().catch(() => { audioQueue = []; notice.value = UI.ttsFail.si; });
    };

    next();
};

const speak = (text, l) => {
    if (!speakOn.value) return;

    stopAudio();

    const voices = 'speechSynthesis' in window ? window.speechSynthesis.getVoices() : [];
    const voice = voices.find((v) => v.lang.toLowerCase().startsWith(l === 'si' ? 'si' : 'en'));

    if (l === 'si' && !voice) {
        playSinhala(text);
        return;
    }

    if (!('speechSynthesis' in window)) return;

    const u = new SpeechSynthesisUtterance(text);
    u.lang = voice ? voice.lang : l === 'si' ? 'si-LK' : 'en-US';
    if (voice) u.voice = voice;
    window.speechSynthesis.speak(u);
};

const reply = (entry, l) => {
    if (entry) {
        messages.value.push({ from: 'bot', text: entry[l], links: (entry.links || []).map((x) => ({ label: x[l], href: x.href })) });
        speak(entry[l], l);
    } else {
        messages.value.push({ from: 'bot', text: UI.fallback[l], links: [], chips: true });
        speak(UI.fallback[l], l);
    }
    scrollDown();
};

const ask = (text) => {
    const q = String(text ?? input.value).trim();
    if (!q) return;

    notice.value = '';
    input.value = '';
    messages.value.push({ from: 'me', text: q });

    const l = hasSinhala(q) ? 'si' : lang.value;
    if (hasSinhala(q)) lang.value = 'si';

    const fromDb = brandAnswer(q, brands.value, l);
    if (fromDb) {
        messages.value.push({ from: 'bot', text: fromDb.text, links: fromDb.links });
        speak(fromDb.text, l);
    } else {
        reply(findAnswer(q), l);
    }
    scrollDown();
};

const toggleLang = () => {
    lang.value = lang.value === 'en' ? 'si' : 'en';
    try { localStorage.setItem('ct-chat-lang', lang.value); } catch (e) { /* ignore */ }
};

const listen = () => {
    notice.value = '';

    if (!SR) {
        notice.value = UI.noVoice[lang.value];
        return;
    }

    if (listening.value && recognition) {
        recognition.stop();
        return;
    }

    recognition = new SR();
    recognition.lang = lang.value === 'si' ? 'si-LK' : 'en-US';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;
    recognition.onstart = () => { listening.value = true; };
    recognition.onend = () => { listening.value = false; };
    recognition.onerror = (e) => {
        listening.value = false;
        const map = {
            'not-allowed': 'micDenied', 'service-not-allowed': 'micDenied', 'no-speech': 'micNone',
            'language-not-supported': 'micLang', 'network': 'micNet', 'audio-capture': 'micDenied',
        };
        if (e.error !== 'aborted') notice.value = UI[map[e.error] || 'micOther'][lang.value];
    };
    recognition.onresult = (e) => ask(e.results[0][0].transcript);

    try { recognition.start(); } catch (e) { listening.value = false; }
};

const go = (href) => {
    router.visit(href);
};

const toggleOpen = () => {
    open.value = !open.value;
    if (open.value) { scrollDown(); loadBrands(); }
    else stopAudio();
};

const loadBrands = () => {
    fetch('/chatbot/brands', { headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : []))
        .then((d) => { brands.value = Array.isArray(d) ? d : []; })
        .catch(() => { brands.value = []; });
};

onMounted(() => {
    loadBrands();
    try {
        const saved = localStorage.getItem('ct-chat-lang') || localStorage.getItem('ct-lang') || 'en';
        lang.value = String(saved).startsWith('si') ? 'si' : 'en';
    } catch (e) { /* ignore */ }

    messages.value.push({ from: 'bot', text: greeting()[lang.value], links: [], chips: true });

    if ('speechSynthesis' in window) window.speechSynthesis.getVoices();
});
</script>

<template>
    <div class="ct-chat fixed bottom-4 left-4 z-50 font-sans">
        <!-- panel -->
        <div v-if="open" class="mb-3 flex h-[32rem] max-h-[75vh] w-[22rem] max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-black/10">
            <div class="flex items-center gap-2 bg-[#14503A] px-4 py-3 text-white">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-extrabold">{{ t('title') }}</p>
                    <p class="truncate text-[11px] text-[#E3B04B]">{{ t('hint') }}</p>
                </div>
                <button type="button" @click="toggleLang" class="rounded-full border border-white/40 px-2.5 py-1 text-xs font-bold hover:bg-white/10" title="Language">
                    {{ lang === 'en' ? 'EN' : '\u0dc3\u0dd2\u0d82' }}
                </button>
                <button type="button" @click="speakOn = !speakOn; if (!speakOn) stopAudio()"
                    class="rounded-full border border-white/40 px-2 py-1 text-xs font-bold hover:bg-white/10" :title="speakOn ? 'Voice reply on' : 'Voice reply off'">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 5L6 9H2v6h4l5 4V5z" />
                        <path v-if="speakOn" d="M15.5 8.5a5 5 0 010 7M18.5 5.5a9 9 0 010 13" />
                        <path v-else d="M22 9l-6 6M16 9l6 6" />
                    </svg>
                </button>
                <button type="button" @click="toggleOpen" class="rounded-full px-2 py-1 text-lg leading-none hover:bg-white/10" aria-label="Close">&times;</button>
            </div>

            <div ref="box" class="flex-1 space-y-3 overflow-y-auto bg-[#FFF8E7] px-3 py-4">
                <div v-for="(m, i) in messages" :key="i" class="flex" :class="m.from === 'me' ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[88%]">
                        <div class="whitespace-pre-line rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed"
                            :class="m.from === 'me' ? 'bg-[#14503A] text-white' : 'bg-white text-[#14241B] shadow-sm'">{{ m.text }}</div>

                        <div v-if="m.links && m.links.length" class="mt-2 flex flex-wrap gap-2">
                            <button v-for="x in m.links" :key="x.href" type="button" @click="go(x.href)"
                                class="rounded-full border border-[#14503A] bg-white px-3 py-1 text-xs font-bold text-[#14503A] hover:bg-[#14503A] hover:text-white">{{ x.label }}</button>
                        </div>

                        <div v-if="m.chips" class="mt-2 flex flex-wrap gap-2">
                            <button v-for="c in UI.chips" :key="c.q" type="button" @click="ask(c.q)"
                                class="rounded-full bg-[#E3B04B] px-3 py-1 text-xs font-bold text-[#14241B] hover:bg-[#f0c260]">{{ c[lang] }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="notice" class="bg-amber-50 px-4 py-2 text-xs text-amber-800">{{ notice }}</p>
            <p v-if="listening" class="bg-green-50 px-4 py-2 text-xs font-semibold text-green-800">{{ t('listening') }}</p>

            <form @submit.prevent="ask()" class="flex items-center gap-2 border-t border-black/5 bg-white p-3">
                <button type="button" @click="listen" :title="'Voice'"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-[#14503A] text-[#14503A] hover:bg-[#14503A]/10"
                    :class="listening ? 'animate-pulse bg-red-50 text-red-600 border-red-500' : ''">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="9" y="2" width="6" height="12" rx="3" />
                        <path d="M5 11a7 7 0 0014 0M12 18v4" />
                    </svg>
                </button>
                <input v-model="input" type="text" :placeholder="t('placeholder')"
                    class="min-w-0 flex-1 rounded-full border border-[#E8DFC9] px-4 py-2 text-sm focus:border-[#14503A] focus:ring-[#14503A]" />
                <button type="submit" :disabled="!input.trim()" class="rounded-full bg-[#14503A] px-4 py-2 text-sm font-bold text-white disabled:opacity-40">{{ t('send') }}</button>
            </form>
        </div>

        <!-- launcher -->
        <button type="button" @click="toggleOpen" aria-label="Chat"
            class="grid h-14 w-14 place-items-center rounded-full bg-[#14503A] text-[#E3B04B] shadow-xl ring-4 ring-[#E3B04B]/40 transition hover:scale-105">
            <svg v-if="!open" viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a8 8 0 01-11.6 7.1L3 21l1.9-5.4A8 8 0 1121 12z" />
            </svg>
            <span v-else class="text-2xl leading-none">&times;</span>
        </button>
    </div>
</template>