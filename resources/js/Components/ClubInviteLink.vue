<script setup>
import { router } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { ref, watch } from 'vue';

const props = defineProps({ url: { type: String, required: true }, club: { type: Object, required: true } });

const qr = ref('');
const copied = ref(false);
const confirming = ref(false);
const processing = ref(false);
const input = ref(null);
const canShare = typeof navigator !== 'undefined' && Boolean(navigator.share);

watch(() => props.url, async (url) => {
    // Siempre negro sobre blanco: en modo oscuro muchas cámaras no lo leen invertido.
    qr.value = await QRCode.toDataURL(url, { width: 640, margin: 2, errorCorrectionLevel: 'M' });
}, { immediate: true });

async function copy() {
    try {
        await navigator.clipboard.writeText(props.url);
    } catch {
        input.value.select();
        document.execCommand('copy');
    }
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
}

function share() {
    navigator.share({ title: props.club.name, text: `Únete a ${props.club.name} en Train & Rescue`, url: props.url }).catch(() => {});
}

function regenerate() {
    processing.value = true;
    router.post(route('clubs.invite-link.regenerate', props.club.id), {}, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; confirming.value = false; },
    });
}

const secondary = 'rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800';
</script>

<template>
    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
        <img v-if="qr" :src="qr" :alt="`Código QR para unirse a ${club.name}`" class="h-40 w-40 shrink-0 rounded-lg border border-gray-200 bg-white dark:border-zinc-700">

        <div class="w-full min-w-0">
            <h4 class="text-sm font-semibold text-blue-800 dark:text-blue-400">Invitar con enlace o QR</h4>
            <p class="mt-1 text-sm text-gray-600 dark:text-zinc-400">Cualquier socorrista que abra el enlace o escanee el código entra directamente en el club, aunque todavía no tenga cuenta.</p>

            <input ref="input" :value="url" readonly aria-label="Enlace de invitación" class="mt-3 w-full rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm text-gray-700 dark:border-blue-900 dark:bg-zinc-900 dark:text-zinc-300" @focus="$event.target.select()">

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700" @click="copy">{{ copied ? 'Copiado' : 'Copiar enlace' }}</button>
                <button v-if="canShare" type="button" :class="secondary" @click="share">Compartir</button>
                <a :href="qr" download="qr-club.png" :class="secondary">Descargar QR</a>
                <button v-if="!confirming" type="button" :class="secondary" @click="confirming = true">Crear enlace nuevo</button>
            </div>

            <div v-if="confirming" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
                <p>El enlace y el QR actuales dejarán de funcionar. Hazlo si se han compartido con quien no debían o si has expulsado a alguien.</p>
                <div class="mt-2 flex gap-2">
                    <button type="button" class="rounded-lg bg-amber-600 px-3 py-2 text-sm font-medium text-white disabled:opacity-60" :disabled="processing" @click="regenerate">Sí, crear uno nuevo</button>
                    <button type="button" :class="secondary" @click="confirming = false">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
</template>
