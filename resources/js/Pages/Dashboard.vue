<script setup>
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AdminPage from '@/Components/Admin/AdminPage.vue';
import SurfaceCard from '@/Components/Admin/SurfaceCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { resolveAdminModules } from '@/Navigation/adminNavigation';

const props = defineProps({
    store: Object,
    metrics: Object,
});

const page = usePage();
const copied = ref(false);
const copyError = ref(false);
const plan = computed(() => props.store?.plan || 'emprendedor');
const planLabel = computed(() => ({
    emprendedor: 'Emprendedor',
    negociante: 'Negociante',
    creador_pdf: 'Creador PDF',
})[plan.value] || plan.value);
const storeUrl = computed(() => {
    if (! props.store) return '#';
    if (props.store.custom_domain) {
        const protocol = typeof window !== 'undefined' ? window.location.protocol : 'https:';
        return `${protocol}//${props.store.custom_domain}`;
    }
    return route('catalogo.index', { store: props.store.slug });
});
const copyUrl = async () => {
    copied.value = false;
    copyError.value = false;
    try {
        await navigator.clipboard.writeText(storeUrl.value);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 1800);
    } catch (error) {
        copyError.value = true;
    }
};

const modules = computed(() => resolveAdminModules(page.props.auth || {}, page.props.adminNotifications));
const moduleStyles = {
    cyan: 'from-cyan-500 to-sky-600 shadow-cyan-900/15',
    violet: 'from-violet-500 to-indigo-600 shadow-violet-900/15',
    amber: 'from-amber-400 to-orange-500 shadow-amber-900/15',
    emerald: 'from-emerald-500 to-teal-600 shadow-emerald-900/15',
};
const iconPaths = {
    sales: 'M3 5h2l2 10h10l2-7H6M9 20h.01M17 20h.01',
    catalog: 'm4 7 8-4 8 4-8 4-8-4Zm0 0v10l8 4 8-4V7M12 11v10',
    business: 'M5 19V9M12 19V5M19 19v-7M3 19h18',
    system: 'M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
};
const openModule = module => window.dispatchEvent(new CustomEvent('open-admin-modules', { detail: { module: module.id } }));
</script>

<template>
    <Head title="Inicio" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-cyan-700">Panel de comercio</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Buenos dias, {{ page.props.auth?.user?.name }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Tienda activa
                    </span>
                    <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">{{ planLabel }}</span>
                </div>
            </div>
        </template>

        <AdminPage dusk="admin-dashboard">
            <section v-if="modules.length">
                <p class="text-xs font-black uppercase tracking-[0.18em] text-slate-400">Menú principal</p>
                <h2 class="mt-1 text-xl font-black text-slate-950">¿Qué quieres gestionar?</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4">
                    <button v-for="module in modules" :key="module.id" type="button" class="group relative flex min-h-36 flex-col rounded-2xl bg-gradient-to-br p-4 text-left shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 sm:min-h-44 sm:p-5" :class="moduleStyles[module.tone]" @click="openModule(module)">
                        <span v-if="module.items.reduce((total, item) => total + (item.badge || 0), 0)" class="absolute right-3 top-3 flex min-w-7 items-center justify-center rounded-full bg-rose-500 px-2 py-1 text-xs font-black text-white">{{ module.items.reduce((total, item) => total + (item.badge || 0), 0) }}</span>
                        <svg class="h-8 w-8" :class="module.tone === 'amber' ? 'text-slate-950' : 'text-white'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path :d="iconPaths[module.icon]" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span class="mt-auto pt-6"><strong class="block text-base" :class="module.tone === 'amber' ? 'text-slate-950' : 'text-white'">{{ module.label }}</strong><span class="mt-1 block text-xs" :class="module.tone === 'amber' ? 'text-slate-800' : 'text-white/85'">{{ module.items.length }} {{ module.items.length === 1 ? 'opción' : 'opciones' }}</span></span>
                    </button>
                </div>
            </section>

            <SurfaceCard v-if="store" class="mt-6">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <p class="text-sm font-bold text-slate-950">Comparte tu tienda</p>
                        <p class="mt-1 text-sm text-slate-500">Tu catalogo esta listo para recibir clientes.</p>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row xl:max-w-3xl">
                        <div class="min-w-0 flex-1 truncate rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 font-mono text-sm text-slate-600" :title="storeUrl">{{ storeUrl }}</div>
                        <button type="button" class="rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-800" @click="copyUrl">{{ copied ? 'Copiado' : 'Copiar enlace' }}</button>
                        <a :href="storeUrl" target="_blank" rel="noopener" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">Visitar tienda</a>
                    </div>
                </div>
                <p v-if="copied" class="mt-3 text-sm font-medium text-emerald-700" role="status">Enlace copiado al portapapeles.</p>
                <p v-if="copyError" class="mt-3 text-sm font-medium text-rose-700" role="alert">No pudimos copiar el enlace. Puedes seleccionarlo manualmente.</p>
            </SurfaceCard>

        </AdminPage>
    </AuthenticatedLayout>
</template>
