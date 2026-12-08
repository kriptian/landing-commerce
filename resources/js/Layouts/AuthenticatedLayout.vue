<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AlertModal from '@/Components/AlertModal.vue';
import AdminNavigation from '@/Components/Admin/AdminNavigation.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import PaymentReminderModal from '@/Components/Admin/PaymentReminderModal.vue';
import OndiAssistant from '@/Components/Admin/OndiAssistant.vue';
import { resolveAdminModules, resolveHomeNavigation } from '@/Navigation/adminNavigation';

const page = usePage();
const drawerOpen = ref(false);
const drawer = ref(null);
const drawerTrigger = ref(null);
const navigation = ref(null);
const showUpgradeStep1 = ref(false);
const showUpgradeStep2 = ref(false);

const auth = computed(() => page.props.auth || {});
const store = computed(() => auth.value.store || auth.value.user?.store || null);
const plan = computed(() => store.value?.plan || 'emprendedor');
const isPos = computed(() => route().current('admin.physical-sales.index'));
const navigationModules = computed(() => resolveAdminModules(auth.value, page.props.adminNotifications));
const homeNavigation = computed(() => resolveHomeNavigation(auth.value, page.props.adminNotifications));
const shellHomeHref = computed(() => {
    if (auth.value.capabilities?.dashboard === 'enabled') return route('dashboard');
    const firstEnabled = navigationModules.value
        .flatMap((module) => module.items)
        .find((item) => item.state === 'enabled');
    return firstEnabled ? route(firstEnabled.routeName) : route('profile.edit');
});
const catalogUrl = computed(() => store.value?.slug
    ? route('catalogo.index', { store: store.value.slug })
    : null);
const whatsappUpgradeHref = computed(() => {
    const text = encodeURIComponent(`Hola, soy la tienda ${store.value?.name || 'Mi tienda'} y deseo mejorar mi plan.`);
    return `https://wa.me/573208204198?text=${text}`;
});

const openUpgrade = () => {
    drawerOpen.value = false;
    showUpgradeStep1.value = true;
};
const cancelUpgrade = () => {
    showUpgradeStep1.value = false;
    showUpgradeStep2.value = false;
};
const toUpgradeContact = () => {
    showUpgradeStep1.value = false;
    showUpgradeStep2.value = true;
};
const closeDrawer = () => {
    drawerOpen.value = false;
};

const handleKeydown = (event) => {
    if (! drawerOpen.value) return;

    if (event.key === 'Escape') {
        closeDrawer();
        return;
    }

    if (event.key !== 'Tab') return;
    const focusable = drawer.value?.querySelectorAll('a[href], button:not([disabled])') || [];
    if (! focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (! event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
};

const handleExternalUpgrade = () => openUpgrade();
const handleExternalModules = async (event) => {
    drawerOpen.value = true;
    await nextTick();
    if (event.detail?.module) navigation.value?.selectModuleById(event.detail.module);
};

watch(drawerOpen, async (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) {
        await nextTick();
        drawer.value?.querySelector('a[href], button:not([disabled])')?.focus();
    } else {
        drawerTrigger.value?.focus();
    }
});

watch(() => page.url, closeDrawer);

onMounted(() => {
    window.addEventListener('open-upgrade-plan', handleExternalUpgrade);
    window.addEventListener('open-admin-modules', handleExternalModules);
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('open-upgrade-plan', handleExternalUpgrade);
    window.removeEventListener('open-admin-modules', handleExternalModules);
    document.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <main v-if="isPos" id="main-content">
        <slot />
        <OndiAssistant v-if="page.props.ondi?.enabled" />
    </main>

    <div v-else class="min-h-screen bg-[#f4f6f8] text-slate-900">
        <a href="#main-content" class="sr-only z-[70] rounded-lg bg-cyan-400 px-4 py-2 font-semibold text-slate-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Ir al contenido
        </a>

        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button
                    ref="drawerTrigger"
                    dusk="admin-mobile-trigger"
                    type="button"
                    class="flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-slate-700 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                    aria-label="Abrir menú de módulos"
                    aria-controls="admin-mobile-drawer"
                    :aria-expanded="drawerOpen"
                    @click="drawerOpen = true"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h6v6H4zM14 7h6v6h-6zM4 17h6M14 17h6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span class="hidden text-sm font-bold sm:block">Módulos</span>
                </button>
                <Link :href="shellHomeHref" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400">
                <img v-if="store?.logo_url" :src="store.logo_url" :alt="`Logo de ${store.name}`" class="h-9 w-9 rounded-xl object-cover">
                <ApplicationLogo v-else class="h-8 w-auto fill-current text-slate-900" />
                <span class="truncate text-sm font-bold">{{ store?.name || 'Mi tienda' }}</span>
                </Link>
            </div>
            <div class="hidden items-center gap-2 sm:flex"><span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold capitalize text-slate-500">Plan {{ plan.replace('_', ' ') }}</span><Link :href="route('profile.edit')" class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-950 text-sm font-black text-cyan-300" :aria-label="`Perfil de ${auth.user?.name}`">{{ auth.user?.name?.charAt(0)?.toUpperCase() }}</Link></div>
        </header>

        <Transition enter-active-class="transition duration-200" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
            <div v-if="drawerOpen" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm" @click.self="closeDrawer">
                <aside
                    id="admin-mobile-drawer"
                    ref="drawer"
                    dusk="admin-mobile-drawer"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="admin-drawer-title"
                    class="flex h-full w-full flex-col bg-slate-50 shadow-2xl sm:w-[min(92vw,34rem)]"
                >
                    <div class="flex h-20 items-center justify-between border-b border-slate-200 bg-white px-5">
                        <div>
                            <p id="admin-drawer-title" class="font-bold text-slate-950">Explora ON Digital</p>
                            <p class="text-xs text-slate-500">{{ store?.name || 'Mi tienda' }}</p>
                        </div>
                        <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-950" aria-label="Cerrar menú" @click="closeDrawer">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" /></svg>
                        </button>
                    </div>
                    <div class="flex-1 overflow-y-auto px-4 py-6 sm:px-6">
                        <AdminNavigation ref="navigation" :modules="navigationModules" :home-item="homeNavigation" @navigate="closeDrawer" @upgrade="openUpgrade" />
                    </div>
                    <div class="grid grid-cols-2 gap-2 border-t border-slate-200 bg-white p-4 sm:grid-cols-3">
                        <a v-if="catalogUrl" :href="catalogUrl" target="_blank" rel="noopener" class="rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-bold text-slate-700">Ver tienda ↗</a>
                        <button v-if="plan === 'emprendedor'" type="button" class="rounded-xl bg-amber-100 px-3 py-2.5 text-sm font-bold text-amber-800" @click="openUpgrade">Mejorar plan</button>
                        <Link :href="route('profile.edit')" class="rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-bold text-slate-700" @click="closeDrawer">Perfil</Link>
                        <Link :href="route('logout')" method="post" as="button" class="rounded-xl px-3 py-2.5 text-center text-sm font-bold text-rose-600">Cerrar sesión</Link>
                    </div>
                </aside>
            </div>
        </Transition>

        <div>
            <header v-if="$slots.header" class="border-b border-slate-200/80 bg-white">
                <div class="mx-auto max-w-[92rem] px-4 py-5 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>
            <main id="main-content" class="admin-content min-w-0">
                <slot />
            </main>
        </div>

        <OndiAssistant v-if="page.props.ondi?.enabled" />

        <AlertModal
            :show="showUpgradeStep1"
            type="info"
            title="Lleva tu tienda al siguiente nivel"
            message="Las funciones marcadas como Pro requieren el plan Negociante. Te ayudaremos a elegir la mejor opcion para tu tienda."
            primary-text="Ver opciones"
            secondary-text="Ahora no"
            @primary="toUpgradeContact"
            @secondary="cancelUpgrade"
            @close="cancelUpgrade"
        />
        <AlertModal
            :show="showUpgradeStep2"
            type="warning"
            title="Habla con nuestro equipo"
            message="La activacion requiere confirmar el servicio y el pago. Continuaremos por WhatsApp sin cambiar tu plan automaticamente."
            primary-text="Abrir WhatsApp"
            secondary-text="Volver"
            :primary-href="whatsappUpgradeHref"
            @primary="cancelUpgrade"
            @secondary="() => { showUpgradeStep2 = false; showUpgradeStep1 = true; }"
            @close="cancelUpgrade"
        />
        <PaymentReminderModal
            v-if="page.props.paymentReminder && auth.user?.id"
            :reminder="page.props.paymentReminder"
            :user-id="auth.user.id"
        />
    </div>
</template>
