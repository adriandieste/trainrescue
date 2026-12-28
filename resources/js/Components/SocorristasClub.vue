<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

// ...existing code...

const props = defineProps({
    clubmates: {
        type: Array,
        default: () => [],
    },
    clubName: {
        type: String,
        default: '',
    },
});

function getInitials(name) {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();
}

// Lógica de abandono del club
const showLeaveModal = ref(false);
const isLeaving = ref(false);

function openLeaveModal() {
    showLeaveModal.value = true;
}

function cancelLeave() {
    showLeaveModal.value = false;
}

function confirmLeave() {
    isLeaving.value = true;
    router.delete(route('clubs.leave'), {
        preserveScroll: false,
        onFinish: () => {
            isLeaving.value = false;
            showLeaveModal.value = false;
        },
    });
}
</script>

<template>
    <div class="w-full">
        <!-- Cabecera con botón Abandonar Club -->
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">Socorristas del club</h2>
                <p v-if="clubmates.length > 0" class="text-sm text-gray-600 dark:text-zinc-400">
                    {{ clubmates.length }} miembro(s) en <strong>{{ clubName }}</strong>.
                </p>
            </div>
            <button
                type="button"
                @click="openLeaveModal"
                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-black"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H5a3 3 0 01-3-3V7a3 3 0 013-3h5a3 3 0 013 3v1" />
                </svg>
                Salir del club
            </button>
        </div>

        <!-- Tabla de miembros -->
        <div v-if="clubmates.length === 0" class="rounded-lg border border-gray-200 bg-white p-4 sm:p-6 text-center dark:border-zinc-800 dark:bg-zinc-950">
            <p class="text-gray-600 dark:text-zinc-400">No tienes compañeros en tu club aún.</p>
        </div>

        <div v-else class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
            <table class="block w-full md:table">
                <thead class="hidden bg-gray-50 dark:bg-zinc-900 md:table-header-group">
                    <tr class="border-b border-gray-200 dark:border-zinc-800">
                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-700 dark:text-zinc-400">Miembro</th>
                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-700 dark:text-zinc-400">Email</th>
                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-700 dark:text-zinc-400">Rol</th>
                    </tr>
                </thead>
                <tbody class="block divide-y divide-gray-200 dark:divide-zinc-800 md:table-row-group">
                    <tr v-for="clubmate in clubmates" :key="clubmate.id" class="flex items-center justify-between gap-3 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-zinc-900/50 md:table-row md:p-0">
                        <td class="block min-w-0 md:table-cell md:px-6 md:py-4">
                            <div class="flex items-center gap-3">
                                <div v-if="clubmate.avatar_url" class="h-10 w-10 flex-shrink-0 overflow-hidden rounded-full border border-gray-200 dark:border-zinc-700">
                                    <img :src="clubmate.avatar_url" :alt="clubmate.name" class="h-full w-full object-cover">
                                </div>
                                <div v-else class="h-10 w-10 flex-shrink-0 rounded-full bg-blue-100 flex items-center justify-center font-semibold text-blue-600 text-sm dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ getInitials(clubmate.name) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-900 dark:text-zinc-100">
                                        {{ clubmate.name }}
                                        <span v-if="clubmate.id === currentUserId" class="ml-1 text-xs font-normal text-blue-500 dark:text-blue-400">(yo)</span>
                                    </p>
                                    <p class="truncate text-xs text-gray-500 dark:text-zinc-400 md:hidden">{{ clubmate.email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-4 sm:px-6 py-4 text-gray-600 dark:text-zinc-400 md:table-cell">{{ clubmate.email }}</td>
                        <td class="block shrink-0 md:table-cell md:px-6 md:py-4">
                            <span
                                class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium md:px-3 md:py-1 md:text-sm"
                                :class="clubmate.role === 'entrenador' ? 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'"
                            >
                                {{ clubmate.role_label }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal de confirmación de abandono -->
        <Teleport to="body">
            <div v-if="showLeaveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="cancelLeave">
                <div class="mx-4 w-full max-w-md rounded-2xl bg-white p-4 sm:p-6 shadow-xl dark:border dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/15">
                        <svg class="h-6 w-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H5a3 3 0 01-3-3V7a3 3 0 013-3h5a3 3 0 013 3v1" />
                        </svg>
                    </div>

                    <h3 class="mb-2 text-lg font-bold text-gray-900 dark:text-zinc-100">¿Abandonar el club?</h3>
                    <p class="mb-6 text-sm text-gray-600 dark:text-zinc-400">
                        Vas a salir de <strong>{{ clubName }}</strong>. Perderás el acceso a la lista de compañeros y deberás solicitar una nueva invitación para volver a unirte.
                    </p>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            @click="cancelLeave"
                            class="flex-1 rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="confirmLeave"
                            :disabled="isLeaving"
                            class="flex-1 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                        >
                            {{ isLeaving ? 'Saliendo...' : 'Sí, abandonar' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>


