<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const open = ref(false);
const question = ref('');
const sending = ref(false);
const error = ref('');
const messages = ref([]);
const scrollArea = ref(null);
const input = ref(null);
const requestKey = ref(null);

const actionRoutes = {
    dashboard: () => route('dashboard'),
    'products.index': () => route('admin.products.index'),
    'products.create': () => route('admin.products.create'),
    'products.import': () => route('admin.products.import.index'),
    'categories.index': () => route('admin.categories.index'),
    'orders.index': action => route('admin.orders.index', action.status ? { status: action.status } : {}),
    'inventory.index': () => route('admin.inventory.index'),
    'reports.index': () => route('admin.reports.index'),
    'customers.index': () => route('admin.customers.index'),
    'coupons.index': () => route('admin.coupons.index'),
    'catalog-customization.index': () => route('admin.catalog-customization.index'),
    'gallery.index': () => route('admin.gallery-images.index'),
    'pdf-catalog.index': () => route('admin.pdf-catalog-builder.index'),
};
const statusLabels = {
    recibido: 'Recibidos',
    en_preparacion: 'En preparación',
    en_proceso: 'En proceso',
    despachado: 'Despachados',
    en_camino: 'En camino',
    entregado: 'Entregados',
    cancelado: 'Cancelados',
};

const goToAction = action => {
    const resolver = actionRoutes[action?.action];
    if (!resolver) return;
    open.value = false;
    router.visit(resolver(action));
};

const starterQuestions = [
    '¿Cómo creo mi primer producto?',
    '¿Cómo personalizo mi catálogo?',
    '¿Cómo genero un catálogo PDF?',
];

const greeting = {
    role: 'assistant',
    content: 'Hola, soy Ondi. Puedo guiarte paso a paso para configurar y usar tu tienda. ¿Qué necesitas hacer?',
    suggestions: starterQuestions,
};

const scrollToLatest = async () => {
    await nextTick();
    if (scrollArea.value) scrollArea.value.scrollTop = scrollArea.value.scrollHeight;
};

const persist = () => {
    sessionStorage.setItem('ondi-help-messages', JSON.stringify(messages.value.slice(-12)));
};

const send = async (suggestion = null) => {
    const text = String(suggestion || question.value).trim();
    if (!text || sending.value) return;

    const history = messages.value
        .filter(message => !message.greeting)
        .slice(-6)
        .map(message => ({ role: message.role, content: message.content }));
    messages.value.push({ role: 'user', content: text });
    question.value = '';
    sending.value = true;
    error.value = '';
    requestKey.value ||= window.crypto.randomUUID();
    persist();
    await scrollToLatest();

    try {
        const response = await window.axios.post(route('admin.ondi.help'), {
            question: text,
            page: page.url.split('?')[0],
            history,
            idempotency_key: requestKey.value,
        });
        messages.value.push({
            role: 'assistant',
            content: response.data.answer,
            suggestions: response.data.suggestions || [],
            actions: response.data.actions || [],
            orderSummary: response.data.order_summary || null,
        });
        requestKey.value = null;
        persist();
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'No pude conectarme. Revisa tu conexión e intenta de nuevo.';
        if (messages.value.at(-1)?.role === 'user' && messages.value.at(-1)?.content === text) {
            messages.value.pop();
            question.value = text;
            persist();
        }
        if (requestError.response) requestKey.value = null;
    } finally {
        sending.value = false;
        await scrollToLatest();
        input.value?.focus();
    }
};

const reset = () => {
    messages.value = [{ ...greeting, greeting: true }];
    error.value = '';
    requestKey.value = null;
    persist();
};

onMounted(() => {
    try {
        const saved = JSON.parse(sessionStorage.getItem('ondi-help-messages') || '[]');
        messages.value = Array.isArray(saved) && saved.length ? saved : [{ ...greeting, greeting: true }];
    } catch {
        messages.value = [{ ...greeting, greeting: true }];
    }
});

watch(open, async value => {
    if (!value) return;
    await scrollToLatest();
    input.value?.focus();
});
</script>

<template>
    <div class="fixed bottom-5 right-4 z-[60] sm:bottom-7 sm:right-7">
        <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="translate-y-4 opacity-0 scale-95" leave-active-class="transition duration-150 ease-in" leave-to-class="translate-y-4 opacity-0 scale-95">
            <section v-if="open" role="dialog" aria-label="Asistente Ondi" class="absolute bottom-16 right-0 flex h-[min(38rem,calc(100vh-7rem))] w-[min(24rem,calc(100vw-2rem))] origin-bottom-right flex-col overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-[0_24px_80px_-20px_rgba(15,23,42,0.45)]">
                <header class="relative overflow-hidden bg-slate-950 px-5 pb-5 pt-4 text-white">
                    <div class="absolute -right-8 -top-12 h-32 w-32 rounded-full bg-cyan-400/20 blur-2xl"></div>
                    <div class="relative flex items-center gap-3">
                        <img src="/images/ondi-head.png" alt="Ondi" class="h-11 w-11 rounded-2xl object-cover ring-1 ring-cyan-300/40 shadow-lg shadow-cyan-500/20">
                        <span class="min-w-0 flex-1"><strong class="block text-base">Ondi</strong><span class="flex items-center gap-1.5 text-xs text-slate-300"><i class="h-1.5 w-1.5 rounded-full bg-emerald-400"></i>Asistente de ON Digital</span></span>
                        <button type="button" class="rounded-xl p-2 text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Nueva conversación" title="Nueva conversación" @click="reset">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12a8 8 0 1 0 2.34-5.66L4 8.68M4 4v4.68h4.68" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                        <button type="button" class="rounded-xl p-2 text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Cerrar Ondi" @click="open = false">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" /></svg>
                        </button>
                    </div>
                </header>

                <div ref="scrollArea" class="flex-1 space-y-4 overflow-y-auto bg-slate-50/80 px-4 py-5 [scrollbar-width:thin]">
                    <div v-for="(message, index) in messages" :key="index" class="flex" :class="message.role === 'user' ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[88%]">
                            <div class="whitespace-pre-line rounded-2xl px-4 py-3 text-sm leading-6 shadow-sm" :class="message.role === 'user' ? 'rounded-br-md bg-violet-600 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-slate-700'">{{ message.content }}</div>
                            <div v-if="message.role === 'assistant' && message.orderSummary" class="mt-2 rounded-2xl border border-cyan-100 bg-white p-3 shadow-sm">
                                <div class="grid grid-cols-3 gap-2 text-center">
                                    <div class="rounded-xl bg-slate-50 px-2 py-2"><strong class="block text-lg text-slate-950">{{ message.orderSummary.total }}</strong><span class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Total</span></div>
                                    <div class="rounded-xl bg-amber-50 px-2 py-2"><strong class="block text-lg text-amber-800">{{ message.orderSummary.pending }}</strong><span class="text-[10px] font-bold uppercase tracking-wide text-amber-700">Pendientes</span></div>
                                    <div class="rounded-xl bg-emerald-50 px-2 py-2"><strong class="block text-lg text-emerald-800">{{ message.orderSummary.statuses?.entregado || 0 }}</strong><span class="text-[10px] font-bold uppercase tracking-wide text-emerald-700">Entregados</span></div>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span v-for="(count, status) in message.orderSummary.statuses" v-show="count > 0" :key="status" class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600">{{ statusLabels[status] || status }}: {{ count }}</span>
                                </div>
                            </div>
                            <div v-if="message.role === 'assistant' && message.actions?.length" class="mt-2 grid gap-2">
                                <button v-for="action in message.actions" :key="`${action.action}-${action.status || ''}`" type="button" class="flex min-h-10 w-full items-center justify-between rounded-xl bg-slate-950 px-3 py-2 text-left text-xs font-bold text-white transition hover:bg-violet-700" @click="goToAction(action)">
                                    <span>{{ action.label }}</span><span aria-hidden="true">&rarr;</span>
                                </button>
                            </div>
                            <div v-if="message.role === 'assistant' && message.suggestions?.length" class="mt-2 flex flex-wrap gap-2">
                                <button v-for="suggestion in message.suggestions" :key="suggestion" type="button" class="rounded-full border border-violet-200 bg-white px-3 py-1.5 text-left text-xs font-semibold text-violet-700 transition hover:border-violet-400 hover:bg-violet-50" @click="send(suggestion)">{{ suggestion }}</button>
                            </div>
                        </div>
                    </div>
                    <div v-if="sending" class="flex justify-start"><span class="rounded-2xl rounded-bl-md border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-sm"><span class="inline-flex gap-1"><i class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-400"></i><i class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-400 [animation-delay:120ms]"></i><i class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-400 [animation-delay:240ms]"></i></span></span></div>
                </div>

                <div class="border-t border-slate-200 bg-white p-3">
                    <p v-if="error" class="mb-2 rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ error }}</p>
                    <form class="flex items-end gap-2" @submit.prevent="send()">
                        <label class="sr-only" for="ondi-question">Pregunta para Ondi</label>
                        <textarea id="ondi-question" ref="input" v-model="question" rows="1" maxlength="500" class="max-h-28 min-h-11 flex-1 resize-none rounded-2xl border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-violet-400 focus:ring-violet-400" placeholder="Pregúntale a Ondi..." @keydown.enter.exact.prevent="send()"></textarea>
                        <button type="submit" :disabled="!question.trim() || sending" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-600 text-white shadow-sm transition hover:bg-violet-700 disabled:opacity-40" aria-label="Enviar pregunta">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 14-7-4 14-3-6-7-1Z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                    </form>
                    <p class="mt-2 text-center text-[10px] text-slate-400">Ondi puede equivocarse. Confirma cambios importantes.</p>
                </div>
            </section>
        </Transition>

        <button type="button" class="group flex h-14 items-center gap-2 rounded-2xl bg-slate-950 px-3 text-white shadow-[0_12px_35px_-10px_rgba(15,23,42,0.65)] transition hover:-translate-y-0.5 hover:bg-slate-900" :aria-expanded="open" aria-label="Abrir asistente Ondi" @click="open = !open">
            <img src="/images/ondi-head.png" alt="" class="h-9 w-9 rounded-xl object-cover ring-1 ring-cyan-300/40">
            <span class="hidden pr-1 text-sm font-bold sm:block">Pregúntale a Ondi</span>
        </button>
    </div>
</template>
