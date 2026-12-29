<script setup>
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';
import { currentSubscription, disablePush, enablePush, pushSupport } from '@/utils/push';

const publicKey = computed(() => usePage().props.pushPublicKey);

// cargando | activo | inactivo | bloqueado | ios-install | insecure | unsupported | sin-configurar
const state = ref('cargando');
const busy = ref(false);
const message = ref({ text: '', error: false });

async function refresh() {
    const support = pushSupport();
    if (support !== 'ok') {
        state.value = support;
    } else if (!publicKey.value) {
        state.value = 'sin-configurar';
    } else if (Notification.permission === 'denied') {
        state.value = 'bloqueado';
    } else {
        state.value = (await currentSubscription()) && Notification.permission === 'granted' ? 'activo' : 'inactivo';
    }
}

onMounted(refresh);

async function run(action, fallbackError) {
    busy.value = true;
    message.value = { text: '', error: false };
    try {
        const text = await action();
        message.value = { text: text ?? '', error: false };
    } catch (error) {
        console.error(error);
        message.value = { text: error.response?.data?.message ?? fallbackError, error: true };
    } finally {
        await refresh();
        busy.value = false;
    }
}

const enable = () => run(async () => {
    const result = await enablePush(publicKey.value);
    return result.ok ? 'Avisos activados en este dispositivo.' : '';
}, 'No se pudieron activar los avisos. Inténtalo de nuevo.');

const disable = () => run(async () => {
    await disablePush();
    return 'Avisos desactivados en este dispositivo.';
}, 'No se pudieron desactivar los avisos.');

const sendTest = () => run(async () => (await axios.post(route('push.test'))).data.message, 'No se pudo enviar el aviso de prueba.');

const help = computed(() => ({
    bloqueado: 'Has bloqueado los avisos de esta web. Permítelos en los ajustes de tu navegador o del móvil y vuelve a esta página.',
    'ios-install': 'En iPhone y iPad, primero añade la app a la pantalla de inicio: en Safari toca Compartir y luego «Añadir a pantalla de inicio». Después ábrela desde ahí y activa los avisos aquí.',
    insecure: 'Los avisos solo funcionan con una conexión segura (https).',
    unsupported: 'Este navegador no admite avisos.',
    'sin-configurar': 'Los avisos todavía no están configurados en el servidor.',
}[state.value]));
</script>

<template>
    <section>
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-lg font-medium text-gray-900 dark:text-zinc-100">Avisos en el móvil</h2>
            <span
                v-if="state === 'activo'"
                class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400"
            >
                Activados aquí
            </span>
        </div>
        <p class="mt-1 text-sm text-gray-600 dark:text-zinc-400">
            Te avisamos de los entrenos nuevos, los cambios de fecha y, la tarde anterior, del entreno del día siguiente. Se activan en cada dispositivo por separado.
        </p>

        <p v-if="help" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-300">
            {{ help }}
        </p>

        <div v-if="state === 'activo' || state === 'inactivo'" class="mt-4 flex flex-wrap gap-2">
            <button
                v-if="state === 'inactivo'"
                type="button"
                class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60"
                :disabled="busy"
                @click="enable"
            >
                {{ busy ? 'Activando...' : 'Activar avisos' }}
            </button>
            <template v-else>
                <button
                    type="button"
                    class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100 disabled:opacity-60 dark:border-blue-900/30 dark:bg-blue-900/20 dark:text-blue-400"
                    :disabled="busy"
                    @click="sendTest"
                >
                    Enviar aviso de prueba
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-60 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                    :disabled="busy"
                    @click="disable"
                >
                    Desactivar
                </button>
            </template>
        </div>

        <p v-if="message.text" role="status" class="mt-3 text-sm font-medium" :class="message.error ? 'text-red-600 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'">
            {{ message.text }}
        </p>
    </section>
</template>
