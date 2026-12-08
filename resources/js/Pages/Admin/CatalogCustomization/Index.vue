<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AlertModal from '@/Components/AlertModal.vue';
import Modal from '@/Components/Modal.vue';
import AdminPage from '@/Components/Admin/AdminPage.vue';
import PageHeader from '@/Components/Admin/PageHeader.vue';

const props = defineProps({
    store: {
        type: Object,
        required: true,
    },
    products: Array,
});

const form = useForm({
    gallery_type: props.store.gallery_type ?? 'products',
    gallery_show_buy_button: props.store.gallery_show_buy_button ?? true,
    catalog_use_default: props.store.catalog_use_default ?? true,
    catalog_product_template: props.store.catalog_product_template ?? 'default',
    catalog_show_buy_button: props.store.catalog_show_buy_button ?? false,
    catalog_header_style: props.store.catalog_header_style ?? 'default',
    // Colores granulares
    catalog_header_bg_color: props.store.catalog_header_bg_color ?? '#FFFFFF',
    catalog_header_text_color: props.store.catalog_header_text_color ?? '#1F2937',
    catalog_button_bg_color: props.store.catalog_button_bg_color ?? '#2563EB',
    catalog_button_text_color: props.store.catalog_button_text_color ?? '#FFFFFF',
    catalog_body_bg_color: props.store.catalog_body_bg_color ?? '#FFFFFF',
    catalog_body_text_color: props.store.catalog_body_text_color ?? '#1F2937',
    catalog_input_bg_color: props.store.catalog_input_bg_color ?? '#FFFFFF',
    catalog_input_text_color: props.store.catalog_input_text_color ?? '#1F2937',
    // Colores específicos (legacy, mantener compatibilidad)
    catalog_button_color: props.store.catalog_button_color ?? '#1F2937',
    catalog_promo_banner_color: props.store.catalog_promo_banner_color ?? '#DC2626',
    catalog_promo_banner_text_color: props.store.catalog_promo_banner_text_color ?? '#FFFFFF',
    catalog_variant_button_color: props.store.catalog_variant_button_color ?? '#2563EB',
    catalog_purchase_button_color: props.store.catalog_purchase_button_color ?? '#2563EB',
    catalog_cart_bubble_color: props.store.catalog_cart_bubble_color ?? '#2563EB',
    catalog_social_button_color: props.store.catalog_social_button_color ?? '#2563EB',
    delivery_cost: props.store.delivery_cost ?? 0,
    delivery_cost_active: props.store.delivery_cost_active ?? false,
    cookie_consent_active: props.store.cookie_consent_active ?? false,
    privacy_policy_text: props.store.privacy_policy_text ?? '',
    popup_active: props.store.popup_active ?? false,
    popup_image: null,
    popup_image_path: props.store.popup_image_path ?? null,
    popup_show_button: props.store.popup_show_button ?? false,
    popup_button_text: props.store.popup_button_text ?? 'Ver más',
    popup_button_link: props.store.popup_button_link ?? '',
    popup_frequency: props.store.popup_frequency ?? 'session',
    whatsapp_floating_button_active: props.store.whatsapp_floating_button_active ?? false,
    whatsapp_floating_button_message: props.store.whatsapp_floating_button_message ?? '',
});

const showSuccessModal = ref(false);
const showPreviewModal = ref(false);
const previewMode = ref('mobile'); // 'mobile' | 'desktop'
const showResetConfirm = ref(false);
const activeSection = ref('design');
const designStep = ref('layout');
const sections = [
    { id: 'design', label: 'Diseño', help: 'Apariencia de la tienda' },
    { id: 'gallery', label: 'Galería', help: 'Contenido destacado' },
    { id: 'delivery', label: 'Entregas', help: 'Costo de domicilio' },
    { id: 'whatsapp', label: 'WhatsApp', help: 'Contacto rápido' },
    { id: 'popup', label: 'Publicidad', help: 'Anuncio emergente' },
    { id: 'privacy', label: 'Privacidad', help: 'Cookies y políticas' },
];

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'PUT',
    })).post(route('admin.catalog-customization.update'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            showSuccessModal.value = true;
        },
        onError: (errors) => {
            // Si hay errores, se mostrarán en el formulario
        },
    });
};

const getPopupImagePreview = (file) => {
    if (!file) return '';
    return URL.createObjectURL(file);
};

// Logic for Popup Link Type
const linkType = ref('custom'); // custom, product, register
const selectedProduct = ref('');

// Initialize linkType based on existing value
if (props.store.popup_button_link === '#register') {
    linkType.value = 'register';
} else if (props.store.popup_button_link && props.store.popup_button_link.includes('/p/')) {
    // Attempt to guess it's a product? For now default to custom to avoid overwriting unless user explicitly changes
    linkType.value = 'custom'; 
}

watch(linkType, (val) => {
    if (val === 'register') {
        form.popup_button_link = '#register';
    } else if (val === 'custom') {
        if (form.popup_button_link === '#register') form.popup_button_link = '';
    } else if (val === 'product') {
        if (form.popup_button_link === '#register') form.popup_button_link = '';
        selectedProduct.value = ''; // Reset selection
        productsQuery.value = ''; // Reset search text
    }
});

watch(selectedProduct, (val) => {
    if (linkType.value === 'product' && val) {
        form.popup_button_link = route('catalogo.show', { store: props.store.slug, product: val });
        // Update query text to match selected product name if not already
        const prod = props.products.find(p => p.id === val);
        if (prod) {
            productsQuery.value = prod.name;
        }
    }
});

// Searchable Product Logic
const productsQuery = ref('');
const showProductDropdown = ref(false);
const filteredProducts = computed(() => {
    if (!productsQuery.value) return props.products;
    const lower = productsQuery.value.toLowerCase();
    return props.products.filter(p => p.name.toLowerCase().includes(lower));
});

const selectProduct = (product) => {
    selectedProduct.value = product.id;
    productsQuery.value = product.name;
    showProductDropdown.value = false;
};

// Close dropdown on outside click
const closeDropdown = () => {
    // Small delay to allow click event on item to trigger first
    setTimeout(() => {
        showProductDropdown.value = false;
    }, 200);
};

const resetToDefaults = () => {
    // Resetear todos los valores a los por defecto
    form.catalog_use_default = true;
    form.catalog_product_template = 'default';
    form.catalog_show_buy_button = false;
    form.catalog_header_style = 'default';
    // Colores granulares - valores por defecto
    form.catalog_header_bg_color = '#FFFFFF';
    form.catalog_header_text_color = '#1F2937';
    form.catalog_button_bg_color = '#2563EB';
    form.catalog_button_text_color = '#FFFFFF';
    form.catalog_body_bg_color = '#FFFFFF';
    form.catalog_body_text_color = '#1F2937';
    form.catalog_input_bg_color = '#FFFFFF';
    form.catalog_input_text_color = '#1F2937';
    // Colores específicos (legacy) - valores por defecto
    form.catalog_button_color = '#1F2937';
    form.catalog_promo_banner_color = '#DC2626';
    form.catalog_promo_banner_text_color = '#FFFFFF';
    form.catalog_variant_button_color = '#2563EB';
    form.catalog_purchase_button_color = '#2563EB';
    form.catalog_cart_bubble_color = '#2563EB';
    form.catalog_social_button_color = '#2563EB';
    showResetConfirm.value = false;
};

// Resetear colores cuando se activa modo por defecto
watch(() => form.catalog_use_default, (newValue) => {
    if (newValue) {
        form.catalog_header_bg_color = '#FFFFFF';
        form.catalog_header_text_color = '#1F2937';
        form.catalog_button_bg_color = '#2563EB';
        form.catalog_button_text_color = '#FFFFFF';
        form.catalog_body_bg_color = '#FFFFFF';
        form.catalog_body_text_color = '#1F2937';
        form.catalog_input_bg_color = '#FFFFFF';
        form.catalog_input_text_color = '#1F2937';
        form.catalog_promo_banner_color = '#DC2626';
        form.catalog_promo_banner_text_color = '#FFFFFF';
    }
});

// Plantillas de productos
const productTemplates = [
    { value: 'big', label: 'Big', description: 'Productos grandes destacados' },
    { value: 'default', label: 'Default', description: 'Grid 3x3 compacto (recomendado)' },
    { value: 'full_text', label: 'Full Text', description: 'Lista horizontal con texto completo' },
];

// Estilos de header
const headerStyles = [
    { value: 'default', label: 'Default', description: 'Header simple con logo a la izquierda' },
    { value: 'fit', label: 'Fit', description: 'Header compacto solo con iconos' },
    { value: 'banner_logo', label: 'Banner & Logo', description: 'Header con banner y logo centrado' },
];

// Colores granulares
const granularColors = [
    { 
        group: 'Header', 
        bg: 'catalog_header_bg_color', 
        text: 'catalog_header_text_color',
        bgLabel: 'Fondo del header',
        textLabel: 'Texto del header'
    },
    { 
        group: 'Botones', 
        bg: 'catalog_button_bg_color', 
        text: 'catalog_button_text_color',
        bgLabel: 'Fondo de los botones',
        textLabel: 'Texto de los botones'
    },
    { 
        group: 'Body', 
        bg: 'catalog_body_bg_color', 
        text: 'catalog_body_text_color',
        bgLabel: 'Fondo del body',
        textLabel: 'Texto del body'
    },
    { 
        group: 'Input', 
        bg: 'catalog_input_bg_color', 
        text: 'catalog_input_text_color',
        bgLabel: 'Fondo del input',
        textLabel: 'Texto del input'
    },
    { 
        group: 'Cinta de Promoción', 
        bg: 'catalog_promo_banner_color', 
        text: 'catalog_promo_banner_text_color',
        bgLabel: 'Fondo de la cinta de promoción',
        textLabel: 'Texto de la cinta de promoción'
    },
];

const getColorPreviewStyle = (bgColor, textColor) => {
    if (form.catalog_use_default) {
        return {};
    }
    return {
        backgroundColor: bgColor,
        color: textColor,
    };
};

// Estilos para la vista previa
const previewStyles = computed(() => {
    if (form.catalog_use_default) {
        return {
            header: { backgroundColor: '#FFFFFF', color: '#1F2937' },
            button: { backgroundColor: '#2563EB', color: '#FFFFFF' },
            body: { backgroundColor: '#FFFFFF', color: '#1F2937' },
            promo: { backgroundColor: '#DC2626', color: '#FFFFFF' },
            headerStyle: 'default',
        };
    }
    return {
        header: {
            backgroundColor: form.catalog_header_bg_color || '#FFFFFF',
            color: form.catalog_header_text_color || '#1F2937',
        },
        button: {
            backgroundColor: form.catalog_button_bg_color || '#2563EB',
            color: form.catalog_button_text_color || '#FFFFFF',
        },
        body: {
            backgroundColor: form.catalog_body_bg_color || '#FFFFFF',
            color: form.catalog_body_text_color || '#1F2937',
        },
        promo: {
            backgroundColor: form.catalog_promo_banner_color || '#DC2626',
            color: form.catalog_promo_banner_text_color || '#FFFFFF',
        },
        headerStyle: form.catalog_header_style || 'default',
    };
});
</script>

<template>
    <Head title="Personalizar Catálogo" />

    <AuthenticatedLayout>
        <AdminPage>
            <PageHeader eyebrow="Tienda online" title="Personalizacion" description="Define la presentacion, promociones, entregas y mensajes que veran tus compradores." />
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="p-4 text-gray-900 sm:p-6">
                        <form @submit.prevent="submit">
                            <nav class="sticky top-0 z-20 -mx-4 -mt-4 mb-5 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:-mt-6 sm:px-6" aria-label="Secciones de personalización">
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
                                    <button v-for="section in sections" :key="section.id" type="button" class="rounded-xl border px-3 py-2.5 text-left transition" :class="activeSection === section.id ? 'border-cyan-600 bg-cyan-50 text-cyan-900 ring-1 ring-cyan-600' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'" @click="activeSection = section.id"><strong class="block text-sm">{{ section.label }}</strong><span class="hidden text-[11px] text-slate-500 sm:block">{{ section.help }}</span></button>
                                </div>
                            </nav>
                            <div class="mb-5 rounded-2xl bg-slate-950 p-4 text-white"><p class="text-xs font-bold uppercase tracking-wider text-cyan-300">Paso actual</p><h2 class="mt-1 text-lg font-black">{{ sections.find(section => section.id === activeSection)?.label }}</h2><p class="mt-1 text-sm text-slate-300">Cambia solo lo que necesites. Las demás opciones permanecen guardadas.</p></div>
                            <!-- Configuración de Galería -->
                            <div v-show="activeSection === 'gallery'" class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Galería Principal</h3>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Tipo de Galería
                                    </label>
                                    <div class="flex gap-4">
                                        <label class="flex items-center">
                                            <input
                                                type="radio"
                                                v-model="form.gallery_type"
                                                value="products"
                                                class="mr-2"
                                            />
                                            <span class="text-sm text-gray-700">Productos Destacados</span>
                                        </label>
                                        <label class="flex items-center">
                                            <input
                                                type="radio"
                                                v-model="form.gallery_type"
                                                value="custom"
                                                class="mr-2"
                                            />
                                            <span class="text-sm text-gray-700">Imágenes Personalizadas</span>
                                        </label>
                                    </div>
                                    <p class="mt-2 text-xs text-gray-500">
                                        Selecciona si quieres mostrar productos destacados o imágenes personalizadas en la galería principal del catálogo.
                                    </p>
                                </div>

                                <div v-if="form.gallery_type === 'products'" class="mb-4">
                                    <label class="flex items-center cursor-pointer">
                                        <input
                                            type="checkbox"
                                            v-model="form.gallery_show_buy_button"
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                        />
                                        <span class="ml-3 text-sm font-medium text-gray-700">
                                            Mostrar botón "Comprar ahora" en la galería
                                        </span>
                                    </label>
                                </div>

                                <div v-if="form.gallery_type === 'custom'" class="mb-4">
                                    <Link 
                                        :href="route('admin.gallery-images.index')"
                                        class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                                    >
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        Gestionar Imágenes de la Galería
                                    </Link>
                                    <p class="mt-2 text-xs text-gray-500">
                                        Agrega, edita y organiza las imágenes personalizadas de tu galería. Puedes linkear cada imagen a un producto específico.
                                    </p>
                                </div>
                            </div>

                            <!-- Configuración de Envíos -->
                            <div v-show="activeSection === 'delivery'" class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Configuración de Domicilios</h3>
                                
                                <div class="mb-4">
                                    <label class="flex items-center cursor-pointer mb-4">
                                        <input
                                            type="checkbox"
                                            v-model="form.delivery_cost_active"
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                        />
                                        <span class="ml-3 text-sm font-medium text-gray-700">
                                            Activar costo de envío automático
                                        </span>
                                    </label>
                                    
                                    <div v-if="form.delivery_cost_active" class="transition-all duration-300 ease-in-out">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Costo del Domicilio
                                        </label>
                                        <div class="relative rounded-md shadow-sm max-w-xs">
                                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                <span class="text-gray-500 sm:text-sm">$</span>
                                            </div>
                                            <input
                                                type="number"
                                                v-model="form.delivery_cost"
                                                class="block w-full rounded-md border-gray-300 pl-7 pr-12 focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                                placeholder="0"
                                                min="0"
                                                step="50"
                                            />
                                        </div>
                                        <p class="mt-2 text-xs text-gray-500">
                                            Este valor se sumará al total en el checkout y se incluirá como "Costo de envío" en el pedido de WhatsApp.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Configuración de Políticas de Privacidad y Cookies -->
                            <div v-show="activeSection === 'privacy'" class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Políticas de Privacidad y Cookies</h3>
                                
                                <div class="mb-4">
                                    <label class="flex items-center cursor-pointer mb-4">
                                        <input
                                            type="checkbox"
                                            v-model="form.cookie_consent_active"
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                        />
                                        <span class="ml-3 text-sm font-medium text-gray-700">
                                            Mostrar aviso de cookies y privacidad
                                        </span>
                                    </label>
                                    
                                    <div v-if="form.cookie_consent_active" class="transition-all duration-300 ease-in-out">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Texto de Política de Privacidad
                                        </label>
                                        <textarea
                                            v-model="form.privacy_policy_text"
                                            rows="10"
                                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                            placeholder="Ingresa aquí los términos de tu política de privacidad..."
                                        ></textarea>
                                        <p class="mt-2 text-xs text-gray-500">
                                            Este texto se mostrará en una página dedicada cuando los usuarios hagan clic en "Más información" en el aviso de cookies.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Configuración de Popup Publicitario -->
                            <div v-show="activeSection === 'popup'" class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Publicidad (Popup)</h3>
                                
                                <label class="flex items-center cursor-pointer mb-4">
                                    <input
                                        type="checkbox"
                                        v-model="form.popup_active"
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    />
                                    <span class="ml-3 text-sm font-medium text-gray-700">
                                        Activar Popup Publicitario
                                    </span>
                                </label>

                                <div v-if="form.popup_active" class="mb-4 ml-8">
                                    <label class="flex items-center cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="form.popup_frequency === 'hourly'"
                                            @change="form.popup_frequency = $event.target.checked ? 'hourly' : 'session'"
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                        />
                                        <span class="ml-3 text-sm text-gray-700">
                                            Mostrar cada hora (Frecuente)
                                        </span>
                                    </label>
                                    <p class="mt-1 ml-7 text-xs text-gray-500">
                                        Si se activa, el popup aparecerá nuevamente después de 1 hora. Si está desactivado, solo aparecerá una vez por sesión de navegador.
                                    </p>
                                </div>
                                
                                <div v-if="form.popup_active" class="space-y-4 border-t pt-4">
                                    <!-- Imagen -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Imagen del Popup</label>
                                        <div class="flex items-center space-x-4">
                                            <div v-if="form.popup_image_path || form.popup_image" class="w-24 h-32 bg-gray-100 rounded overflow-hidden shadow-sm flex-shrink-0 relative">
                                                <img 
                                                    v-if="form.popup_image"
                                                    :src="getPopupImagePreview(form.popup_image)" 
                                                    class="w-full h-full object-cover"
                                                />
                                                <img 
                                                    v-else-if="form.popup_image_path"
                                                    :src="form.popup_image_path" 
                                                    class="w-full h-full object-cover"
                                                />
                                            </div>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                @change="(e) => form.popup_image = e.target.files[0]"
                                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                            />
                                        </div>
                                        <p class="text-xs text-gray-500 mt-2">
                                            Dimensiones recomendadas: <span class="font-bold">600x600px</span> (cuadrada) o <span class="font-bold">600x800px</span> (vertical). Evita imágenes muy anchas.
                                        </p>
                                    </div>

                                    <!-- Botón Config -->
                                    <div class="border-t pt-4 mt-4">
                                        <label class="flex items-center cursor-pointer mb-2">
                                            <input
                                                type="checkbox"
                                                v-model="form.popup_show_button"
                                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                            />
                                            <span class="ml-2 text-sm font-medium text-gray-700">Mostrar botón de acción</span>
                                        </label>
                                        
                                        <div v-if="form.popup_show_button" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Texto del botón</label>
                                                <input
                                                    type="text"
                                                    v-model="form.popup_button_text"
                                                    placeholder="Ej: Comprar ahora"
                                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Enlace</label>
                                                <select
                                                    v-model="linkType"
                                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm mb-2"
                                                >
                                                    <option value="custom">URL Personalizada</option>
                                                    <option value="product">Producto</option>
                                                    <option value="register">Registro / Login</option>
                                                </select>

                                                <template v-if="linkType === 'custom'">
                                                    <input
                                                        type="text"
                                                        v-model="form.popup_button_link"
                                                        placeholder="https://..."
                                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                                    />
                                                </template>
                                                <template v-else-if="linkType === 'product'">
                                                    <div class="relative">
                                                        <div class="relative">
                                                            <input
                                                                type="text"
                                                                v-model="productsQuery"
                                                                @focus="showProductDropdown = true"
                                                                @blur="closeDropdown"
                                                                @keydown.enter.prevent="() => {}"
                                                                placeholder="Buscar producto..."
                                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10"
                                                            />
                                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                                <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                                                                </svg>
                                                            </div>
                                                        </div>
                                                        
                                                        <div 
                                                            v-if="showProductDropdown" 
                                                            class="absolute z-10 mt-1 w-full bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm"
                                                        >
                                                            <div 
                                                                v-for="product in filteredProducts" 
                                                                :key="product.id"
                                                                @mousedown.prevent="selectProduct(product)"
                                                                class="cursor-pointer select-none relative py-2 pl-3 pr-9 hover:bg-blue-50 text-gray-900"
                                                            >
                                                                <span class="block truncate font-medium">{{ product.name }}</span>
                                                                <span class="block truncate text-xs text-gray-500">{{ product.price ? '$ ' + Intl.NumberFormat('es-CO').format(product.price) : 'Sin precio' }}</span>
                                                            </div>
                                                            <div v-if="filteredProducts.length === 0" class="py-2 px-3 text-gray-500 text-sm">
                                                                No se encontraron productos
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <p v-if="form.popup_button_link && selectedProduct" class="text-xs text-green-600 mt-1 truncate flex items-center gap-1">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                        Producto seleccionado
                                                    </p>
                                                </template>
                                                <template v-else-if="linkType === 'register'">
                                                    <p class="text-sm text-gray-500 py-2">
                                                        El botón abrirá el formulario de registro.
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Configuración de Botón Flotante de WhatsApp -->
                            <div v-show="activeSection === 'whatsapp'" class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Botón Flotante de WhatsApp</h3>
                                
                                <label class="flex items-center cursor-pointer mb-4">
                                    <input
                                        type="checkbox"
                                        v-model="form.whatsapp_floating_button_active"
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    />
                                    <span class="ml-3 text-sm font-medium text-gray-700">
                                        Activar Botón Flotante en el catálogo
                                    </span>
                                </label>

                                <div v-if="form.whatsapp_floating_button_active" class="transition-all duration-300 ease-in-out">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Mensaje predeterminado de WhatsApp
                                    </label>
                                    <textarea
                                        v-model="form.whatsapp_floating_button_message"
                                        rows="3"
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                        placeholder="Ej: Hola, tengo una consulta sobre sus productos..."
                                    ></textarea>
                                    <p class="mt-2 text-xs text-gray-500">
                                        Este es el mensaje que aparecerá preescrito cuando los clientes hagan clic en el botón flotante e inicien un chat contigo. Se enviará al número principal de tu tienda.
                                    </p>
                                </div>
                            </div>

                            <!-- Modo por defecto -->
                            <div v-show="activeSection === 'design'" class="mb-4 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <label class="flex items-center cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="form.catalog_use_default"
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    />
                                    <span class="ml-3 text-sm font-medium text-gray-700">
                                        Usar modo por defecto
                                    </span>
                                </label>
                                <p class="mt-2 ml-8 text-xs text-gray-500">
                                    Cuando está activado, se usarán los colores predeterminados del sistema.
                                </p>
                            </div>

                            <div v-show="activeSection === 'design' && !form.catalog_use_default" class="mb-5 grid grid-cols-3 gap-2 rounded-xl bg-slate-100 p-1.5">
                                <button type="button" class="rounded-lg px-2 py-2 text-xs font-bold transition sm:text-sm" :class="designStep === 'layout' ? 'bg-white text-cyan-800 shadow-sm' : 'text-slate-600'" @click="designStep = 'layout'">Productos</button>
                                <button type="button" class="rounded-lg px-2 py-2 text-xs font-bold transition sm:text-sm" :class="designStep === 'header' ? 'bg-white text-cyan-800 shadow-sm' : 'text-slate-600'" @click="designStep = 'header'">Encabezado</button>
                                <button type="button" class="rounded-lg px-2 py-2 text-xs font-bold transition sm:text-sm" :class="designStep === 'colors' ? 'bg-white text-cyan-800 shadow-sm' : 'text-slate-600'" @click="designStep = 'colors'">Colores</button>
                            </div>

                            <!-- Plantillas de Productos -->
                            <div v-show="activeSection === 'design' && !form.catalog_use_default && designStep === 'layout'" class="mb-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Plantilla de Lista de Productos</h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <button
                                        v-for="template in productTemplates"
                                        :key="template.value"
                                        type="button"
                                        @click="form.catalog_product_template = template.value"
                                        :class="[
                                            'relative p-4 border-2 rounded-lg transition-all text-left',
                                            form.catalog_product_template === template.value
                                                ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-200'
                                                : 'border-gray-300 bg-white hover:border-gray-400'
                                        ]"
                                    >
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="font-semibold text-gray-800">{{ template.label }}</span>
                                            <div v-if="form.catalog_product_template === template.value" class="w-5 h-5 bg-blue-600 rounded-full flex items-center justify-center">
                                                <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-600 mb-3">{{ template.description }}</p>
                                        <!-- Preview visual -->
                                        <div class="mt-3 bg-gray-100 rounded p-2 h-24 overflow-hidden flex items-center justify-center">
                                            <div v-if="template.value === 'big'" class="w-full space-y-1.5 px-1">
                                                <div class="h-14 bg-blue-300 rounded"></div>
                                                <div class="h-6 bg-blue-200 rounded"></div>
                                            </div>
                                            <div v-else-if="template.value === 'default'" class="grid grid-cols-3 gap-1 w-full px-1">
                                                <div v-for="i in 9" :key="i" class="aspect-square bg-blue-300 rounded"></div>
                                            </div>
                                            <div v-else class="w-full space-y-1.5 px-1">
                                                <div v-for="i in 3" :key="i" class="h-8 bg-blue-300 rounded flex items-center gap-1.5">
                                                    <div class="w-6 h-6 bg-blue-400 rounded ml-1.5 flex-shrink-0"></div>
                                                    <div class="flex-1 space-y-0.5 min-w-0">
                                                        <div class="h-1.5 bg-blue-200 rounded w-3/4"></div>
                                                        <div class="h-1.5 bg-blue-200 rounded w-1/2"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </button>
                                </div>
                                
                                <!-- Checkbox para mostrar botón "Comprar Ahora" -->
                                <div class="mt-4 pt-4 border-t border-gray-200">
                                    <label class="flex items-center cursor-pointer">
                                        <input
                                            type="checkbox"
                                            v-model="form.catalog_show_buy_button"
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                        />
                                        <span class="ml-2 text-sm font-medium text-gray-700">
                                            Botón "Comprar Ahora"
                                        </span>
                                    </label>
                                    <p class="mt-1 ml-6 text-xs text-gray-500">
                                        Muestra un botón "Comprar Ahora" en cada producto de la lista
                                    </p>
                                </div>
                            </div>

                            <!-- Estilos de Header -->
                            <div v-show="activeSection === 'design' && !form.catalog_use_default && designStep === 'header'" class="mb-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Estilo de Header</h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <button
                                        v-for="style in headerStyles"
                                        :key="style.value"
                                        type="button"
                                        @click="form.catalog_header_style = style.value"
                                        :class="[
                                            'relative p-4 border-2 rounded-lg transition-all text-left',
                                            form.catalog_header_style === style.value
                                                ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-200'
                                                : 'border-gray-300 bg-white hover:border-gray-400'
                                        ]"
                                    >
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="font-semibold text-gray-800">{{ style.label }}</span>
                                            <div v-if="form.catalog_header_style === style.value" class="w-5 h-5 bg-blue-600 rounded-full flex items-center justify-center">
                                                <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-600">{{ style.description }}</p>
                                        <!-- Preview visual -->
                                        <div class="mt-3 bg-gray-100 rounded p-2">
                                            <div v-if="style.value === 'default'" class="bg-blue-200 rounded p-2 flex items-center justify-between">
                                                <div class="w-8 h-8 bg-blue-400 rounded"></div>
                                                <div class="flex gap-1">
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                </div>
                                            </div>
                                            <div v-else-if="style.value === 'fit'" class="bg-blue-200 rounded p-2 flex items-center justify-between">
                                                <div class="w-8 h-8 bg-blue-400 rounded"></div>
                                                <div class="flex gap-1">
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                </div>
                                            </div>
                                            <div v-else class="space-y-1">
                                                <div class="bg-gray-800 rounded p-1 flex justify-end">
                                                    <div class="w-4 h-4 bg-gray-400 rounded"></div>
                                                </div>
                                                <div class="bg-blue-200 rounded p-2 flex items-center justify-center">
                                                    <div class="w-12 h-12 bg-blue-400 rounded"></div>
                                                </div>
                                                <div class="bg-blue-200 rounded p-1 flex items-center gap-1">
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                    <div class="w-4 h-4 bg-blue-400 rounded"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <!-- Colores Granulares -->
                            <div v-show="activeSection === 'design' && !form.catalog_use_default && designStep === 'colors'" class="mb-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Editar Colores</h3>
                                <div class="grid gap-3 md:grid-cols-2">
                                    <div v-for="colorGroup in granularColors" :key="colorGroup.group" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                        <h4 class="text-sm font-black text-slate-800">{{ colorGroup.group }}</h4>
                                        <div class="mt-3 grid grid-cols-2 gap-3">
                                            <label class="text-xs font-bold text-slate-600">Fondo<div class="mt-1 flex items-center gap-2"><input v-model="form[colorGroup.bg]" type="color" class="h-10 w-11 cursor-pointer rounded-lg border border-slate-300 p-1"><input v-model="form[colorGroup.bg]" type="text" aria-label="Código del color de fondo" class="min-w-0 flex-1 rounded-lg border-slate-300 px-2 text-xs" placeholder="#FFFFFF"></div></label>
                                            <label class="text-xs font-bold text-slate-600">Texto<div class="mt-1 flex items-center gap-2"><input v-model="form[colorGroup.text]" type="color" class="h-10 w-11 cursor-pointer rounded-lg border border-slate-300 p-1"><input v-model="form[colorGroup.text]" type="text" aria-label="Código del color de texto" class="min-w-0 flex-1 rounded-lg border-slate-300 px-2 text-xs" placeholder="#000000"></div></label>
                                        </div>
                                        <div class="mt-3 rounded-lg border border-slate-200 p-2 text-center text-xs font-bold" :style="getColorPreviewStyle(form[colorGroup.bg], form[colorGroup.text])">Así se verá</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Botones de acción -->
                            <div class="sticky bottom-2 z-20 mt-5 flex flex-wrap items-center justify-end gap-2 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-xl backdrop-blur">
                                <button
                                    type="button"
                                    @click="showResetConfirm = true"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-red-600 bg-white border border-red-300 rounded-lg shadow-sm hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                                    </svg>
                                    Restablecer
                                </button>
                                <button
                                    type="button"
                                    @click="showPreviewModal = true"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    Vista previa
                                </button>
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-lg shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg v-if="!form.processing" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                    </svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 animate-spin">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                                    </svg>
                                    <span v-if="form.processing">Guardando...</span>
                                    <span v-else>Guardar cambios</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
        </AdminPage>
    </AuthenticatedLayout>

    <!-- Modal de éxito -->
    <AlertModal
        :show="showSuccessModal"
        type="success"
        title="¡Cambios guardados!"
        message="Tu personalización del catálogo se ha actualizado correctamente."
        primary-text="Entendido"
        @primary="showSuccessModal = false"
        @close="showSuccessModal = false"
    />

    <!-- Modal de confirmación para restablecer -->
    <Modal :show="showResetConfirm" @close="showResetConfirm = false" maxWidth="md">
        <div class="p-6">
            <div class="flex items-center justify-center w-12 h-12 mx-auto mb-4 bg-red-100 rounded-full">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6 text-red-600">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 text-center mb-2">
                ¿Restablecer configuración?
            </h3>
            <p class="text-sm text-gray-600 text-center mb-6">
                Esta acción restablecerá todos los valores de personalización a los valores por defecto del sistema. Esta acción no se puede deshacer.
            </p>
            <div class="flex items-center justify-center gap-3">
                <button
                    @click="showResetConfirm = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
                >
                    Cancelar
                </button>
                <button
                    @click="resetToDefaults"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                >
                    Restablecer
                </button>
            </div>
        </div>
    </Modal>

    <!-- Modal de vista previa -->
    <Modal :show="showPreviewModal" @close="showPreviewModal = false" :maxWidth="previewMode === 'desktop' ? '5xl' : 'md'">
        <div class="p-3 sm:p-4 max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between mb-3 sm:mb-4 flex-shrink-0 relative">
                <h3 class="flex-1 text-center text-lg sm:text-xl font-serif font-light tracking-wider text-gray-900">Vista Previa del Catálogo</h3>
                <button
                    @click="showPreviewModal = false"
                    class="absolute right-0 p-2 rounded-lg hover:bg-gray-100 transition-colors flex-shrink-0"
                    aria-label="Cerrar"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5 sm:w-6 sm:h-6 text-gray-500">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            
            <!-- Selector de vista -->
            <div class="flex items-center justify-center gap-3 sm:gap-4 mb-3 sm:mb-4 flex-shrink-0">
                <button
                    @click="previewMode = 'mobile'"
                    :class="[
                        'px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base font-medium transition-colors',
                        previewMode === 'mobile'
                            ? 'bg-blue-600 text-white'
                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                    ]"
                >
                    📱 Móvil
                </button>
                <button
                    @click="previewMode = 'desktop'"
                    :class="[
                        'px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base font-medium transition-colors',
                        previewMode === 'desktop'
                            ? 'bg-blue-600 text-white'
                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                    ]"
                >
                    🖥️ Escritorio
                </button>
            </div>
            
            <!-- Contenedor scrollable para las previews -->
            <div class="flex-1 overflow-y-auto -mx-4 sm:-mx-6 px-4 sm:px-6">

            <!-- Vista previa móvil -->
            <div v-if="previewMode === 'mobile'" class="mx-auto bg-gray-100 rounded-2xl p-4" style="max-width: 375px;">
                <div class="bg-white rounded-xl shadow-xl overflow-hidden" style="height: 600px;">
                    <!-- Cinta de promoción (PRIMERO, antes del header) -->
                    <div v-if="!form.catalog_use_default || form.catalog_promo_banner_color" class="relative overflow-hidden" :style="previewStyles.promo">
                        <div class="flex whitespace-nowrap animate-scroll text-xs font-bold uppercase py-2.5 px-4">
                            <span class="flex items-center gap-1 mx-2">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                            <span class="flex items-center gap-1 mx-2">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                            <span class="flex items-center gap-1 mx-2">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                        </div>
                    </div>
                    
                    <!-- Header Default -->
                    <div v-if="(previewStyles.headerStyle === 'default' || form.catalog_use_default) && previewStyles.headerStyle !== 'banner_logo' && previewStyles.headerStyle !== 'fit'" class="px-4 py-3 border-b flex items-center justify-between" :style="previewStyles.header">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-gray-300"></div>
                            <span class="font-semibold text-sm">{{ props.store.name }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-full bg-gray-200"></div>
                            <div class="w-6 h-6 rounded-full" :style="{ backgroundColor: previewStyles.button.backgroundColor }"></div>
                        </div>
                    </div>
                    
                    <!-- Header Fit -->
                    <div v-else-if="previewStyles.headerStyle === 'fit'" class="px-4 py-2 border-b flex items-center justify-between" :style="previewStyles.header">
                        <div class="w-6 h-6 rounded-full bg-gray-300"></div>
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-full bg-gray-200"></div>
                            <div class="w-6 h-6 rounded-full" :style="{ backgroundColor: previewStyles.button.backgroundColor }"></div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-gray-300"></div>
                            <span class="font-serif font-light text-xs tracking-wider">{{ props.store.name }}</span>
                        </div>
                    </div>
                    
                    <!-- Header Banner & Logo -->
                    <template v-else-if="previewStyles.headerStyle === 'banner_logo'">
                        <!-- Banner superior oscuro -->
                        <div class="bg-gray-800 text-white py-2 px-4 flex justify-end items-center gap-2">
                            <div class="w-5 h-5 rounded-full bg-gray-600"></div>
                            <div class="w-5 h-5 rounded-full bg-gray-600"></div>
                        </div>
                        <!-- Área principal con logo centrado (con fondo personalizado) -->
                        <div class="px-4 py-6 flex flex-col items-center gap-3" :style="previewStyles.header">
                            <div class="w-16 h-16 rounded-full bg-gray-300 ring-2 ring-gray-200"></div>
                            <span class="font-serif font-light text-xs tracking-wider" :style="{ color: previewStyles.header.color }">{{ props.store.name }}</span>
                        </div>
                        <!-- Barra de navegación inferior -->
                        <div class="px-4 py-2 border-t flex items-center justify-between" :style="previewStyles.header">
                            <div class="flex items-center gap-2">
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                            </div>
                            <div class="flex items-center gap-1">
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                                <div class="w-5 h-5 rounded-full bg-gray-200"></div>
                            </div>
                        </div>
                    </template>
                    
                    <!-- Body -->
                    <div class="p-4 overflow-y-auto" :style="{ ...previewStyles.body, height: previewStyles.headerStyle === 'banner_logo' ? 'calc(600px - 180px)' : (previewStyles.headerStyle === 'fit' ? 'calc(600px - 80px)' : (form.catalog_promo_banner_color && !form.catalog_use_default ? 'calc(600px - 100px)' : 'calc(600px - 60px)')) }">
                        <!-- Galería dinámica -->
                        <div class="mb-4 relative overflow-hidden rounded-xl shadow-lg">
                            <div class="relative h-48 bg-gradient-to-br from-gray-200 to-gray-300">
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="w-32 h-32 bg-gray-400 rounded-lg"></div>
                                </div>
                                <!-- Overlay con información -->
                                <div class="absolute inset-0 flex flex-col justify-between p-3">
                                    <div class="bg-white/70 backdrop-blur-sm rounded-lg px-3 py-2">
                                        <div class="h-4 bg-gray-500 rounded mb-1.5 w-3/4"></div>
                                        <div class="h-3 bg-gray-400 rounded w-1/2"></div>
                                    </div>
                                    <div class="flex justify-center">
                                        <button class="px-4 py-2 rounded-full text-xs font-bold shadow-lg" :style="previewStyles.button">
                                            COMPRAR
                                        </button>
                                    </div>
                                </div>
                                <!-- Indicadores -->
                                <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex gap-1.5">
                                    <div class="w-6 h-1.5 bg-white rounded-full"></div>
                                    <div class="w-1.5 h-1.5 bg-white/50 rounded-full"></div>
                                    <div class="w-1.5 h-1.5 bg-white/50 rounded-full"></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Big -->
                        <div v-if="form.catalog_product_template === 'big'" class="space-y-4">
                            <div v-for="i in 2" :key="i" class="border rounded-lg overflow-hidden">
                                <div class="h-48 bg-gray-200"></div>
                                <div class="p-4">
                                    <div class="h-5 bg-gray-300 rounded mb-2"></div>
                                    <div class="h-4 bg-gray-300 rounded w-3/4 mb-3"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-6 bg-gray-400 rounded w-24"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-5 py-2.5 rounded-lg text-sm font-bold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Default -->
                        <div v-else-if="form.catalog_product_template === 'default'" class="grid grid-cols-2 gap-3">
                            <div v-for="i in 6" :key="i" class="border rounded-lg overflow-hidden">
                                <div class="h-32 bg-gray-200"></div>
                                <div class="p-2">
                                    <div class="h-3 bg-gray-300 rounded mb-1.5"></div>
                                    <div class="h-3 bg-gray-300 rounded w-2/3 mb-2"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-4 bg-gray-400 rounded w-16"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-3 py-1.5 rounded text-xs font-semibold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Full Text -->
                        <div v-else class="space-y-3">
                            <div v-for="i in 3" :key="i" class="flex gap-3 border rounded-lg p-3">
                                <div class="w-20 h-20 rounded-lg bg-gray-200 flex-shrink-0"></div>
                                <div class="flex-1 min-w-0">
                                    <div class="h-4 bg-gray-300 rounded mb-2"></div>
                                    <div class="h-3 bg-gray-300 rounded w-full mb-1"></div>
                                    <div class="h-3 bg-gray-300 rounded w-3/4 mb-3"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-4 bg-gray-400 rounded w-20"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-3 py-1.5 rounded text-xs font-semibold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vista previa escritorio -->
            <div v-if="previewMode === 'desktop'" class="flex justify-center">
                <div class="w-full max-w-4xl bg-gray-100 rounded-lg p-2 sm:p-3 overflow-x-auto">
                    <div class="bg-white rounded-lg shadow-xl overflow-hidden" style="max-height: 60vh; display: flex; flex-direction: column;">
                    <!-- Cinta de promoción (PRIMERO, antes del header) -->
                    <div v-if="!form.catalog_use_default || form.catalog_promo_banner_color" class="relative overflow-hidden flex-shrink-0" :style="previewStyles.promo">
                        <div class="flex whitespace-nowrap animate-scroll text-sm font-bold uppercase py-3 px-6">
                            <span class="flex items-center gap-2 mx-4">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                            <span class="flex items-center gap-2 mx-4">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                            <span class="flex items-center gap-2 mx-4">🔥 Ofertas hasta 50% • Toca para ver ↗</span>
                        </div>
                    </div>
                    
                    <!-- Header Default -->
                    <div v-if="(previewStyles.headerStyle === 'default' || form.catalog_use_default) && previewStyles.headerStyle !== 'banner_logo' && previewStyles.headerStyle !== 'fit'" class="px-6 py-4 border-b flex items-center justify-between flex-shrink-0" :style="previewStyles.header">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gray-300"></div>
                            <span class="font-semibold">{{ props.store.name }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                            <div class="w-8 h-8 rounded-full" :style="{ backgroundColor: previewStyles.button.backgroundColor }"></div>
                        </div>
                    </div>
                    
                    <!-- Header Fit -->
                    <div v-else-if="previewStyles.headerStyle === 'fit'" class="px-6 py-3 border-b flex items-center justify-between flex-shrink-0" :style="previewStyles.header">
                        <div class="w-8 h-8 rounded-full bg-gray-300"></div>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                            <div class="w-8 h-8 rounded-full" :style="{ backgroundColor: previewStyles.button.backgroundColor }"></div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-10 h-10 rounded-full bg-gray-300"></div>
                            <span class="font-serif font-light text-sm tracking-wider">{{ props.store.name }}</span>
                        </div>
                    </div>
                    
                    <!-- Header Banner & Logo -->
                    <template v-else-if="previewStyles.headerStyle === 'banner_logo'">
                        <!-- Banner superior oscuro -->
                        <div class="bg-gray-800 text-white py-2 px-6 flex justify-end items-center gap-3 flex-shrink-0">
                            <div class="w-6 h-6 rounded-full bg-gray-600"></div>
                            <div class="w-6 h-6 rounded-full bg-gray-600"></div>
                        </div>
                        <!-- Área principal con logo centrado (con fondo personalizado) -->
                        <div class="px-6 py-6 flex flex-col items-center gap-3 flex-shrink-0" :style="previewStyles.header">
                            <div class="w-20 h-20 rounded-full bg-gray-300 ring-2 ring-gray-200"></div>
                            <span class="font-serif font-light text-base tracking-wider" :style="{ color: previewStyles.header.color }">{{ props.store.name }}</span>
                        </div>
                        <!-- Barra de navegación inferior -->
                        <div class="px-6 py-3 border-t flex items-center justify-between flex-shrink-0" :style="previewStyles.header">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                                <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-gray-200"></div>
                                <div class="w-7 h-7 rounded-full bg-gray-200"></div>
                                <div class="w-7 h-7 rounded-full bg-gray-200"></div>
                                <div class="w-7 h-7 rounded-full bg-gray-200"></div>
                            </div>
                        </div>
                    </template>
                    
                    <!-- Body con scroll -->
                    <div class="flex-1 overflow-y-auto p-4 sm:p-6" :style="previewStyles.body">
                        <!-- Galería dinámica -->
                        <div class="mb-6 relative overflow-hidden rounded-xl shadow-lg">
                            <div class="relative h-64 bg-gradient-to-br from-gray-200 to-gray-300">
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="w-48 h-48 bg-gray-400 rounded-lg"></div>
                                </div>
                                <!-- Overlay con información -->
                                <div class="absolute inset-0 flex flex-col justify-between p-4 sm:p-6">
                                    <div class="bg-white/70 backdrop-blur-sm rounded-lg px-4 py-3">
                                        <div class="h-5 bg-gray-500 rounded mb-2 w-2/3"></div>
                                        <div class="h-4 bg-gray-400 rounded w-1/2"></div>
                                    </div>
                                    <div class="flex justify-center">
                                        <button class="px-6 py-3 rounded-full text-sm font-bold shadow-xl" :style="previewStyles.button">
                                            COMPRAR
                                        </button>
                                    </div>
                                </div>
                                <!-- Indicadores -->
                                <div class="absolute bottom-3 left-1/2 transform -translate-x-1/2 flex gap-2">
                                    <div class="w-8 h-2 bg-white rounded-full"></div>
                                    <div class="w-2 h-2 bg-white/50 rounded-full"></div>
                                    <div class="w-2 h-2 bg-white/50 rounded-full"></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Big -->
                        <div v-if="form.catalog_product_template === 'big'" class="grid grid-cols-2 gap-6">
                            <div v-for="i in 2" :key="i" class="border rounded-lg overflow-hidden">
                                <div class="h-56 bg-gray-200"></div>
                                <div class="p-5">
                                    <div class="h-5 bg-gray-300 rounded mb-2"></div>
                                    <div class="h-4 bg-gray-300 rounded w-3/4 mb-4"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-6 bg-gray-400 rounded w-28"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-6 py-3 rounded-lg text-sm font-bold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Default -->
                        <div v-else-if="form.catalog_product_template === 'default'" class="grid grid-cols-3 gap-4">
                            <div v-for="i in 6" :key="i" class="border rounded-lg overflow-hidden">
                                <div class="h-40 bg-gray-200"></div>
                                <div class="p-4">
                                    <div class="h-4 bg-gray-300 rounded mb-2"></div>
                                    <div class="h-4 bg-gray-300 rounded w-2/3 mb-3"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-5 bg-gray-400 rounded w-24"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-4 py-2 rounded-lg text-sm font-semibold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Plantilla Full Text -->
                        <div v-else class="space-y-4">
                            <div v-for="i in 4" :key="i" class="flex gap-4 border rounded-lg p-4">
                                <div class="w-32 h-32 rounded-lg bg-gray-200 flex-shrink-0"></div>
                                <div class="flex-1 min-w-0">
                                    <div class="h-5 bg-gray-300 rounded mb-2"></div>
                                    <div class="h-4 bg-gray-300 rounded w-full mb-1"></div>
                                    <div class="h-4 bg-gray-300 rounded w-3/4 mb-4"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="h-5 bg-gray-400 rounded w-24"></div>
                                        <button v-if="form.catalog_show_buy_button" class="px-4 py-2 rounded-lg text-sm font-semibold" :style="previewStyles.button">
                                            Comprar Ahora
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </Modal>
</template>
