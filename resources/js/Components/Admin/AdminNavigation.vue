<script setup>
import { computed, ref, watch } from 'vue';
import AdminNavItem from './AdminNavItem.vue';
import { isNavigationItemActive } from '@/Navigation/adminNavigation';

const props = defineProps({
    modules: { type: Array, required: true },
    homeItem: { type: Object, default: null },
});

const emit = defineEmits(['navigate', 'upgrade']);
const selectedModuleId = ref(null);
const selectedModule = computed(() => props.modules.find(module => module.id === selectedModuleId.value) || null);
const activeModule = () => props.modules.find(module => module.items.some(isNavigationItemActive));
const toneClasses = {
    cyan: 'border-cyan-200 bg-gradient-to-br from-cyan-500 to-sky-600 text-white shadow-cyan-900/15',
    violet: 'border-violet-200 bg-gradient-to-br from-violet-500 to-indigo-600 text-white shadow-violet-900/15',
    amber: 'border-amber-200 bg-gradient-to-br from-amber-400 to-orange-500 text-slate-950 shadow-amber-900/15',
    emerald: 'border-emerald-200 bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-emerald-900/15',
};
const iconPaths = {
    sales: 'M4 5h2l1.5 8.5h9.8a2 2 0 0 0 2-1.6L20 8H7M9 19h.01M17 19h.01',
    catalog: 'm4 7 8-4 8 4-8 4-8-4Zm0 0v10l8 4 8-4V7M12 11v10',
    business: 'M5 19V9M12 19V5M19 19v-7M3 19h18',
    system: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm0-5v2m0 14v2M3 12h2m14 0h2M5.6 5.6 7 7m10 10 1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4',
};

const selectModule = module => {
    selectedModuleId.value = module.id;
};
const selectModuleById = id => {
    if (props.modules.some(module => module.id === id)) selectedModuleId.value = id;
};

defineExpose({ selectModuleById });

watch(() => props.modules, () => {
    const current = activeModule();
    if (current) selectedModuleId.value = current.id;
    else if (!props.modules.some(module => module.id === selectedModuleId.value)) selectedModuleId.value = null;
}, { immediate: true, deep: true });
</script>

<template>
    <nav aria-label="Navegación administrativa">
        <div v-if="homeItem" class="mb-5">
            <AdminNavItem :item="homeItem" light @navigate="emit('navigate')" @upgrade="emit('upgrade')" />
        </div>

        <div v-if="!selectedModule">
            <div class="mb-4">
                <p class="text-xs font-black uppercase tracking-[0.18em] text-slate-400">Menú principal</p>
                <h2 class="mt-1 text-xl font-black text-slate-950">¿Qué quieres gestionar?</h2>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button
                    v-for="module in modules"
                    :id="`admin-module-${module.id}`"
                    :key="module.id"
                    type="button"
                    class="group relative min-h-36 overflow-hidden rounded-2xl border p-4 text-left shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400 focus-visible:ring-offset-2"
                    :class="toneClasses[module.tone]"
                    :aria-controls="`admin-module-options-${module.id}`"
                    aria-expanded="false"
                    @click="selectModule(module)"
                >
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path :d="iconPaths[module.icon]" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <strong class="mt-5 block text-base">{{ module.label }}</strong>
                    <span class="mt-1 block text-xs opacity-80">{{ module.items.length }} opciones</span>
                    <span v-if="module.items.some(item => item.badge > 0)" class="absolute right-3 top-3 flex min-w-6 items-center justify-center rounded-full bg-rose-500 px-1.5 py-1 text-xs font-black text-white">{{ module.items.reduce((total, item) => total + (item.badge || 0), 0) }}</span>
                </button>
            </div>
        </div>

        <section v-else :id="`admin-module-options-${selectedModule.id}`" :aria-labelledby="`admin-module-${selectedModule.id}`">
            <button dusk="admin-modules-back" type="button" class="mb-5 inline-flex min-h-10 items-center gap-2 rounded-xl px-2 text-sm font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-900" @click="selectedModuleId = null">
                <span aria-hidden="true">&larr;</span> Todos los módulos
            </button>
            <div class="mb-5 flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl" :class="toneClasses[selectedModule.tone]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path :d="iconPaths[selectedModule.icon]" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
                <span><h2 class="text-xl font-black text-slate-950">{{ selectedModule.label }}</h2><p class="text-sm text-slate-500">{{ selectedModule.description }}</p></span>
            </div>
            <div class="space-y-2">
                <AdminNavItem
                    v-for="item in selectedModule.items"
                    :key="item.id"
                    :item="item"
                    light
                    @navigate="emit('navigate')"
                    @upgrade="emit('upgrade')"
                />
            </div>
        </section>
    </nav>
</template>
