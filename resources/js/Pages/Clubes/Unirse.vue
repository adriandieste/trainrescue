<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps({
    estado: { type: String, required: true }, // invalido | invitado | listo | miembro | otro_club | entrenador
    code: { type: String, required: true },
    club: { type: Object, default: null },
});

const form = useForm({});
const join = () => form.post(route('clubs.join.store', { code: props.code }));

const message = computed(() => ({
    invalido: 'Este enlace ya no funciona. Pide uno nuevo a tu entrenador.',
    invitado: 'Entra o crea tu cuenta de socorrista para unirte al club.',
    listo: 'Verás los entrenos del club, y sus entrenadores podrán ver tus marcas y tus valoraciones.',
    miembro: 'Ya formas parte de este club.',
    otro_club: 'Ya perteneces a otro club. Tendrías que salir de él antes de unirte a este.',
    entrenador: 'Este enlace es para socorristas. Como entrenador, envía una solicitud al club desde Inicio.',
}[props.estado]));

const primary = 'block w-full rounded-2xl bg-blue-600 py-4 text-center text-lg font-bold text-white shadow-lg shadow-blue-500/30 transition hover:bg-blue-700 disabled:opacity-60';
const secondary = 'block w-full rounded-2xl border border-slate-300 py-4 text-center text-lg font-bold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900';
</script>

<template>
    <AuthLayout>
        <Head :title="club ? `Unirse a ${club.name}` : 'Enlace no válido'" />

        <div class="text-center">
            <template v-if="club">
                <img v-if="club.logo_url" :src="club.logo_url" :alt="club.name" class="mx-auto h-20 w-20 rounded-2xl border border-slate-200 object-cover dark:border-zinc-700">
                <div v-else class="mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-blue-100 text-3xl font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">{{ club.name.charAt(0).toUpperCase() }}</div>
                <p class="mt-4 text-sm font-medium text-slate-500 dark:text-zinc-400">Invitación al club</p>
                <h2 class="break-words text-3xl font-bold text-slate-800 dark:text-zinc-100">{{ club.name }}</h2>
                <p v-if="club.description" class="mt-2 text-sm text-slate-600 dark:text-zinc-400">{{ club.description }}</p>
            </template>
            <h2 v-else class="text-3xl font-bold text-slate-800 dark:text-zinc-100">Enlace no válido</h2>

            <p class="mt-4 text-slate-600 dark:text-zinc-300">{{ message }}</p>
        </div>

        <div class="mt-8 space-y-3">
            <template v-if="estado === 'invitado'">
                <Link :href="route('register')" :class="primary">Crear cuenta</Link>
                <Link :href="route('login')" :class="secondary">Ya tengo cuenta</Link>
            </template>
            <template v-else-if="estado === 'listo'">
                <button type="button" :class="primary" :disabled="form.processing" @click="join">{{ form.processing ? 'Entrando...' : 'Unirme al club' }}</button>
                <Link :href="route('dashboard')" :class="secondary">Ahora no</Link>
            </template>
            <Link v-else :href="route('dashboard')" :class="primary">Ir a Inicio</Link>
        </div>
    </AuthLayout>
</template>
