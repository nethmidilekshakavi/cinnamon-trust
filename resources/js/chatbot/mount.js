import { createApp } from 'vue';
import ChatBot from './ChatBot.vue';

const start = () => {
    if (document.getElementById('ct-chatbot')) return;

    const el = document.createElement('div');
    el.id = 'ct-chatbot';
    document.body.appendChild(el);
    createApp(ChatBot).mount(el);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
} else {
    start();
}