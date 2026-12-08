<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPage from '@/Components/Admin/AdminPage.vue';
import PageHeader from '@/Components/Admin/PageHeader.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    categories: Array,
    aiEnabled: Boolean,
    aiUsage: { type: Object, default: () => ({ limit: 0, used: 0, remaining: 0 }) },
});

const loading = ref(false);
const error = ref('');
const selectedFileName = ref('');
const enhancingRow = ref(null);
const enhancedRows = ref([]);
const expandedRows = ref([]);
const usage = ref({ ...props.aiUsage });
const form = useForm({ rows: [], idempotency_key: window.crypto.randomUUID() });
const requiredReady = computed(() => form.rows.filter(row => row.name && row.price !== '' && row.category).length);
const fieldLabels = {
    name: 'Nombre', barcode: 'Código de barras', price: 'Precio', purchase_price: 'Costo',
    category: 'Categoría', track_inventory: 'Controlar inventario', quantity: 'Cantidad', alert: 'Alerta',
};
const validationMessages = computed(() => Object.entries(form.errors).map(([key, message]) => {
    const match = key.match(/^rows\.(\d+)\.(\w+)/);
    if (!match) return String(message);
    return `Producto ${Number(match[1]) + 1} · ${fieldLabels[match[2]] || match[2]}: ${message}`;
}));
const rowHasErrors = index => Object.keys(form.errors).some(key => key.startsWith(`rows.${index}.`));

const preview = async event => {
    const file = event.target.files?.[0];
    if (!file) return;
    selectedFileName.value = file.name;
    loading.value = true;
    error.value = '';
    const payload = new FormData();
    payload.append('file', file);
    try {
        const response = await window.axios.post(route('admin.products.import.preview'), payload);
        form.rows = response.data.rows;
        expandedRows.value = [];
        enhancedRows.value = [];
        form.idempotency_key = window.crypto.randomUUID();
    } catch (requestError) {
        error.value = requestError.response?.data?.errors?.file?.[0] || requestError.response?.data?.message || 'No pudimos leer el archivo.';
    } finally {
        loading.value = false;
    }
};

const removeRow = index => {
    form.rows.splice(index, 1);
    expandedRows.value = [];
    enhancedRows.value = [];
};
const toggleDetails = index => {
    expandedRows.value = expandedRows.value.includes(index)
        ? expandedRows.value.filter(item => item !== index)
        : [...expandedRows.value, index];
};
const updateInventory = (row, enabled) => {
    row.track_inventory = enabled;
    if (!enabled) {
        row.quantity = 0;
        row.alert = null;
    }
};
const enhanceRow = async index => {
    const row = form.rows[index];
    if (!row?.name || enhancingRow.value !== null) return;
    enhancingRow.value = index;
    error.value = '';
    try {
        const response = await window.axios.post(route('admin.products.ai-draft'), {
            context: `Producto de una importación masiva. Nombre: ${row.name}. Categoría: ${row.category || 'sin definir'}. Especificaciones actuales: ${row.specifications || 'sin definir'}. Completa textos claros para catálogo sin inventar precio, inventario ni códigos.`,
            idempotency_key: window.crypto.randomUUID(),
        });
        const draft = response.data.draft || {};
        ['short_description', 'long_description', 'specifications', 'meta_keywords'].forEach(field => {
            if (!String(row[field] || '').trim() && draft[field]) row[field] = draft[field];
        });
        if (!String(row.category || '').trim() && draft.category?.name) row.category = draft.category.name;
        usage.value = response.data.usage || usage.value;
        enhancedRows.value = [...new Set([...enhancedRows.value, index])];
        if (!expandedRows.value.includes(index)) expandedRows.value.push(index);
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Ondi no pudo completar esta fila. Intenta nuevamente.';
    } finally {
        enhancingRow.value = null;
    }
};
const submit = () => form.post(route('admin.products.import.store'), {
    preserveScroll: true,
    onError: errors => {
        expandedRows.value = [...new Set(Object.keys(errors)
            .map(key => key.match(/^rows\.(\d+)\./)?.[1])
            .filter(index => index !== undefined)
            .map(Number))];
    },
});
</script>

<template>
    <Head title="Importar productos" />
    <AuthenticatedLayout>
        <AdminPage>
            <PageHeader eyebrow="Catálogo" title="Carga varios productos sin complicarte" description="Descarga la guía, llena una fila por producto y revisa todo antes de importarlo.">
                <template #actions><Link :href="route('admin.products.index')" class="ui-secondary-button">Volver</Link></template>
            </PageHeader>

            <section class="ui-card overflow-hidden">
                <div class="grid border-b border-slate-200 sm:grid-cols-3">
                    <div class="border-b border-slate-200 p-5 sm:border-b-0 sm:border-r"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-violet-100 text-sm font-black text-violet-700">1</span><h2 class="mt-3 font-bold text-slate-950">Descarga la plantilla</h2><p class="mt-1 text-sm text-slate-500">Incluye encabezados y una fila de ejemplo.</p><a :href="route('admin.products.import.template')" class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-slate-950 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800">Descargar CSV</a></div>
                    <div class="border-b border-slate-200 p-5 sm:border-b-0 sm:border-r"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-100 text-sm font-black text-sky-700">2</span><h2 class="mt-3 font-bold text-slate-950">Llena tus productos</h2><p class="mt-1 text-sm text-slate-500">Nombre, precio y categoría son obligatorios. No cambies los encabezados.</p></div>
                    <div class="p-5"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-700">3</span><h2 class="mt-3 font-bold text-slate-950">Carga y confirma</h2><p class="mt-1 text-sm text-slate-500">Corrige la vista previa o deja que Ondi complete los textos.</p></div>
                </div>
                <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[1fr_22rem]">
                    <label class="flex min-h-44 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-sky-200 bg-sky-50/60 p-6 text-center transition hover:border-sky-400 hover:bg-sky-50">
                        <span class="text-base font-bold text-slate-900">{{ selectedFileName || 'Seleccionar CSV o Excel' }}</span>
                        <span class="mt-2 text-sm text-slate-600">Máximo 5 MB y 500 filas.</span>
                        <span class="mt-4 rounded-full bg-white px-4 py-2 text-xs font-bold text-sky-700 shadow-sm">Buscar archivo</span>
                        <input type="file" accept=".csv,.txt,.xlsx,.xls" class="sr-only" @change="preview">
                    </label>
                    <div class="rounded-2xl bg-slate-950 p-5 text-sm text-slate-200">
                        <p class="font-bold text-white">Antes de cargar</p>
                        <p class="mt-2 leading-6">Usa exactamente el nombre de una categoría existente. Puedes revisar y editar cada fila después.</p>
                        <div class="mt-4 rounded-xl bg-white/10 p-3 text-xs leading-5"><strong class="block text-white">¿Controlar inventario?</strong><span class="mt-1 block"><b>si:</b> cantidad es el stock inicial y alerta avisa cuando queden pocas unidades.</span><span class="mt-1 block"><b>no:</b> el producto se vende sin limitar existencias; cantidad y alerta se ignoran.</span></div>
                        <p class="mt-4 font-bold text-white">Columnas obligatorias</p>
                        <p class="mt-2">nombre, precio, categoría</p>
                        <p class="mt-4 font-bold text-white">Opcionales</p>
                        <p class="mt-2 leading-6">código_de_barras, costo, cantidad, alerta, controlar_inventario, descripción_corta, descripción_larga, especificaciones, palabras_clave</p>
                    </div>
                </div>
                <p v-if="loading" class="mt-4 text-sm font-semibold text-sky-700">Leyendo archivo...</p>
                <p v-if="error" class="mt-4 rounded-xl bg-red-50 p-3 text-sm font-semibold text-red-700">{{ error }}</p>
            </section>

            <form v-if="form.rows.length" class="ui-card mt-6 overflow-hidden" @submit.prevent="submit">
                <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div><h2 class="font-bold text-slate-900">Revisa antes de crear</h2><p class="text-sm text-slate-500">{{ requiredReady }} de {{ form.rows.length }} filas tienen los datos esenciales.</p></div>
                    <div class="flex flex-col gap-2 sm:items-end"><button class="ui-primary-button w-full sm:w-auto" :disabled="form.processing || requiredReady !== form.rows.length">{{ form.processing ? 'Importando...' : `Importar ${form.rows.length} productos` }}</button><span v-if="aiEnabled" class="text-xs text-slate-500">Ondi: {{ usage.remaining }} créditos disponibles</span></div>
                </div>
                <div v-if="validationMessages.length" class="m-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><p class="font-black">No pudimos importar todavía. Revisa lo siguiente:</p><ul class="mt-2 list-disc space-y-1 pl-5"><li v-for="message in validationMessages" :key="message">{{ message }}</li></ul></div>
                <div class="space-y-3 p-4 lg:hidden">
                    <article v-for="(row, index) in form.rows" :key="`mobile-${index}`" class="rounded-2xl border bg-white p-4 shadow-sm" :class="rowHasErrors(index) ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200'">
                        <div class="flex items-center justify-between gap-3"><span class="text-xs font-black uppercase tracking-wide text-slate-400">Producto {{ index + 1 }}</span><button type="button" class="text-xs font-bold text-red-600" @click="removeRow(index)">Quitar</button></div>
                        <label class="mt-3 block text-xs font-bold text-slate-600">Nombre<input v-model="row.name" class="mt-1 block w-full rounded-xl border-slate-200" required></label>
                        <div class="mt-3 grid grid-cols-2 gap-3"><label class="block text-xs font-bold text-slate-600">Precio<input v-model="row.price" type="number" min="0" step="0.01" class="mt-1 block w-full rounded-xl border-slate-200" required></label><label class="block text-xs font-bold text-slate-600">Cantidad<input v-model="row.quantity" type="number" min="0" class="mt-1 block w-full rounded-xl border-slate-200 disabled:bg-slate-100 disabled:text-slate-400" :disabled="!row.track_inventory"></label></div>
                        <label class="mt-3 block text-xs font-bold text-slate-600">Categoría<input v-model="row.category" list="import-categories" class="mt-1 block w-full rounded-xl border-slate-200" required></label>
                        <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-50 p-3"><span><strong class="block text-sm text-slate-800">Controlar inventario</strong><span class="text-xs text-slate-500">{{ row.track_inventory ? 'Sí, descontar existencias' : 'No, vender sin límite' }}</span></span><button type="button" role="switch" :aria-checked="row.track_inventory" class="relative h-7 w-12 rounded-full transition" :class="row.track_inventory ? 'bg-emerald-500' : 'bg-slate-300'" @click="updateInventory(row, !row.track_inventory)"><span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition" :class="row.track_inventory ? 'left-6' : 'left-1'"></span></button></div>
                        <div class="mt-4 flex gap-2"><button type="button" class="min-h-10 flex-1 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700" @click="toggleDetails(index)">{{ expandedRows.includes(index) ? 'Ocultar detalles' : 'Editar detalles' }}</button><button v-if="aiEnabled" type="button" :disabled="enhancingRow !== null || !row.name || usage.remaining < 1" class="min-h-10 flex-1 rounded-xl bg-violet-100 px-3 text-xs font-bold text-violet-700 disabled:opacity-40" @click="enhanceRow(index)">{{ enhancingRow === index ? 'Ondi pensando...' : enhancedRows.includes(index) ? 'Completado por Ondi' : 'Completar con Ondi' }}</button></div>
                        <div v-if="expandedRows.includes(index)" class="mt-4 space-y-3 border-t border-slate-100 pt-4"><label class="block text-xs font-bold text-slate-600">Código de barras<input v-model="row.barcode" inputmode="numeric" class="mt-1 block w-full rounded-xl border-slate-200"></label><div class="grid grid-cols-2 gap-3"><label class="block text-xs font-bold text-slate-600">Costo<input v-model="row.purchase_price" type="number" min="0" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="block text-xs font-bold text-slate-600">Alerta de inventario<input v-model="row.alert" type="number" min="0" class="mt-1 block w-full rounded-xl border-slate-200 disabled:bg-slate-100" :disabled="!row.track_inventory"></label></div><label class="block text-xs font-bold text-slate-600">Descripción corta<textarea v-model="row.short_description" rows="2" class="mt-1 block w-full rounded-xl border-slate-200"></textarea></label><label class="block text-xs font-bold text-slate-600">Descripción completa<textarea v-model="row.long_description" rows="3" class="mt-1 block w-full rounded-xl border-slate-200"></textarea></label><label class="block text-xs font-bold text-slate-600">Especificaciones<input v-model="row.specifications" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="block text-xs font-bold text-slate-600">Palabras clave<input v-model="row.meta_keywords" class="mt-1 block w-full rounded-xl border-slate-200"></label></div>
                    </article>
                </div>
                <div class="hidden overflow-x-auto lg:block">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="p-3">Producto</th><th class="p-3">Precio</th><th class="p-3">Categoría</th><th class="p-3">Inventario</th><th class="p-3">Acciones</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            <template v-for="(row, index) in form.rows" :key="index"><tr :class="rowHasErrors(index) ? 'bg-red-50' : ''">
                                <td class="p-2"><input v-model="row.name" class="w-56 rounded-lg border-slate-200" required></td>
                                <td class="p-2"><input v-model="row.price" type="number" min="0" step="0.01" class="w-28 rounded-lg border-slate-200"></td>
                                <td class="p-2"><input v-model="row.category" list="import-categories" class="w-44 rounded-lg border-slate-200"></td>
                                <td class="p-2"><div class="flex items-center gap-2"><select :value="String(row.track_inventory)" class="rounded-lg border-slate-200 text-xs font-bold" @change="updateInventory(row, $event.target.value === 'true')"><option value="true">Sí</option><option value="false">No</option></select><input v-model="row.quantity" type="number" min="0" aria-label="Cantidad" class="w-20 rounded-lg border-slate-200 disabled:bg-slate-100" :disabled="!row.track_inventory"></div></td>
                                <td class="p-2"><div class="flex items-center gap-2"><button type="button" class="rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-700" @click="toggleDetails(index)">Detalles</button><button v-if="aiEnabled" type="button" :disabled="enhancingRow !== null || !row.name || usage.remaining < 1" class="rounded-lg bg-violet-100 px-2 py-1.5 text-xs font-bold text-violet-700 disabled:opacity-40" @click="enhanceRow(index)">{{ enhancingRow === index ? 'Pensando...' : enhancedRows.includes(index) ? 'Ondi listo' : 'Completar con Ondi' }}</button><button type="button" class="px-2 py-1.5 text-xs font-bold text-red-600" @click="removeRow(index)">Quitar</button></div></td>
                            </tr><tr v-if="expandedRows.includes(index)" class="bg-slate-50/70"><td colspan="5" class="p-4"><div class="grid gap-3 lg:grid-cols-2"><label class="text-xs font-bold text-slate-600">Código de barras<input v-model="row.barcode" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="text-xs font-bold text-slate-600">Costo<input v-model="row.purchase_price" type="number" min="0" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="text-xs font-bold text-slate-600">Alerta de inventario<input v-model="row.alert" type="number" min="0" class="mt-1 block w-full rounded-xl border-slate-200 disabled:bg-slate-100" :disabled="!row.track_inventory"></label><label class="text-xs font-bold text-slate-600">Descripción corta<input v-model="row.short_description" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="text-xs font-bold text-slate-600 lg:col-span-2">Descripción completa<textarea v-model="row.long_description" rows="2" class="mt-1 block w-full rounded-xl border-slate-200"></textarea></label><label class="text-xs font-bold text-slate-600">Especificaciones<input v-model="row.specifications" class="mt-1 block w-full rounded-xl border-slate-200"></label><label class="text-xs font-bold text-slate-600">Palabras clave<input v-model="row.meta_keywords" class="mt-1 block w-full rounded-xl border-slate-200"></label></div></td></tr></template>
                        </tbody>
                    </table>
                    <datalist id="import-categories"><option v-for="category in categories" :key="category" :value="category" /></datalist>
                </div>
                <div class="sticky bottom-3 border-t border-slate-200 bg-white/95 p-3 backdrop-blur lg:hidden"><button class="ui-primary-button w-full" :disabled="form.processing || requiredReady !== form.rows.length">{{ form.processing ? 'Importando...' : `Importar ${form.rows.length} productos` }}</button></div>
            </form>
        </AdminPage>
    </AuthenticatedLayout>
</template>
