<script setup>
import { computed, ref } from 'vue';
import GeneralLayout from '@/Layouts/GeneralLayout.vue';
import ClubTimesPanel from './Partials/ClubTimesPanel.vue';
import PersonalBestsTable from './Partials/PersonalBestsTable.vue';
import PushNotificationsCard from '@/Components/PushNotificationsCard.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    userProfile: {
        type: Object,
        required: true,
    },
    personalBestTests: {
        type: Array,
        default: () => [],
    },
    clubTimePanel: {
        type: Object,
        default: null,
    },
});

// El enlace «Avisos en el móvil» de la campana abre directamente los ajustes.
const activeTab = ref(new URLSearchParams(usePage().url.split('?')[1]).get('tab') === 'ajustes' ? 'ajustes' : 'perfil');
const isEntrenador = computed(() => props.userProfile.rol === 'entrenador');
const roleLabel = computed(() => props.userProfile.role_label ?? (isEntrenador.value ? 'Entrenador' : 'Socorrista'));
const attendanceRate = computed(() => Number(props.userProfile.attendance_rate ?? 0));
const completedSessions = computed(() => Number(props.userProfile.attendance_completed_sessions ?? 0));
const eligibleSessions = computed(() => Number(props.userProfile.attendance_eligible_sessions ?? 0));
const showAttendanceBadge = computed(() => !isEntrenador.value);
const attendanceBadgeClass = computed(() => {
    if (attendanceRate.value >= 80) {
        return 'border border-green-200 bg-green-50 text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-300';
    }

    if (attendanceRate.value >= 50) {
        return 'border border-yellow-200 bg-yellow-50 text-yellow-700 dark:border-yellow-500/30 dark:bg-yellow-500/10 dark:text-yellow-300';
    }

    return 'border border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300';
});

// Avatar reactivo: se actualiza cuando Inertia actualiza los shared props tras guardar [CA-4]
const authUser = computed(() => usePage().props.auth.user);
const avatarUrl = computed(() => authUser.value.avatar ? `/storage/${authUser.value.avatar}` : null);
const userInitials = computed(() =>
    authUser.value.name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2)
);
</script>

<template>
    <Head title="Perfil" />

    <GeneralLayout>
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <div class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                <div class="bg-white dark:bg-zinc-950">
                    <div class="flex flex-col items-center text-center">
                        <div class="mb-3 flex h-16 w-16 shrink-0 sm:mb-4 sm:h-20 sm:w-20 items-center justify-center overflow-hidden rounded-full border-4 border-neutral-200 bg-indigo-100 text-2xl font-semibold text-indigo-600 dark:border-zinc-700 dark:bg-indigo-900/30 dark:text-indigo-400">
                            <img
                                v-if="avatarUrl"
                                :src="avatarUrl"
                                :alt="authUser.name"
                                class="h-full w-full object-cover"
                            />
                            <span v-else>{{ userInitials }}</span>
                        </div>
                        <h3 class="text-2xl font-bold text-neutral-900 sm:text-3xl dark:text-white">{{ userProfile.name }}</h3>
                        <p class="mt-1 break-all text-sm text-neutral-600 sm:text-lg dark:text-zinc-400">{{ userProfile.email }}</p>
                    </div>

                    <div class="mt-5 flex flex-wrap justify-center gap-2 sm:mt-6 sm:gap-4">
                        <div class="min-w-[130px] flex-1 rounded-xl sm:flex-none border border-neutral-200 bg-neutral-50 p-3 px-4 sm:px-6 text-center shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-xs font-medium uppercase tracking-wider text-neutral-500 dark:text-zinc-400">Rol</p>
                            <p class="mt-0.5 text-base font-bold sm:text-lg text-neutral-900 dark:text-white">
                                {{ roleLabel }}
                            </p>
                        </div>

                        <div class="min-w-[130px] flex-1 rounded-xl sm:flex-none border border-neutral-200 bg-neutral-50 p-3 px-4 sm:px-6 text-center shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-xs font-medium uppercase tracking-wider text-neutral-500 dark:text-zinc-400">Club</p>
                            <p class="mt-0.5 text-base font-bold sm:text-lg text-neutral-900 dark:text-white">
                                {{ userProfile.club ?? 'Sin club' }}
                            </p>
                        </div>

                        <div
                            v-if="showAttendanceBadge"
                            class="min-w-[180px] flex-1 rounded-xl sm:flex-none p-3 px-4 sm:px-6 text-center shadow-sm"
                            :class="attendanceBadgeClass"
                        >
                            <p class="text-xs font-medium uppercase tracking-wider opacity-80">Asistencia media</p>
                            <p class="mt-0.5 text-base font-bold sm:text-lg">
                                {{ attendanceRate }}%
                            </p>
                            <p class="mt-1 text-xs opacity-80">
                                {{ completedSessions }}/{{ eligibleSessions }} sesiones realizadas
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mx-auto mt-6 grid w-full max-w-md grid-cols-2 gap-1 rounded-xl border border-neutral-200 bg-neutral-100/80 p-1 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm font-semibold transition-all duration-200"
                        :class="activeTab === 'perfil'
                            ? 'bg-white text-blue-600 shadow-sm ring-1 ring-neutral-200 dark:bg-zinc-800 dark:text-blue-400 dark:ring-zinc-700'
                            : 'text-neutral-500 hover:text-neutral-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        @click="activeTab = 'perfil'"
                    >
                        Perfil
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm font-semibold transition-all duration-200"
                        :class="activeTab === 'ajustes'
                            ? 'bg-white text-blue-600 shadow-sm ring-1 ring-neutral-200 dark:bg-zinc-800 dark:text-blue-400 dark:ring-zinc-700'
                            : 'text-neutral-500 hover:text-neutral-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        @click="activeTab = 'ajustes'"
                    >
                        Ajustes
                    </button>
                </div>
            </div>

            <section v-if="activeTab === 'perfil'" class="space-y-6">
                <ClubTimesPanel
                    v-if="isEntrenador && clubTimePanel"
                    :club="clubTimePanel.club"
                    :filters="clubTimePanel.filters"
                    :options="clubTimePanel.options"
                    :records="clubTimePanel.records"
                />

                <PersonalBestsTable
                    v-if="!isEntrenador"
                    :tests="personalBestTests"
                    :can-edit="true"
                    :user-id="authUser.id"
                />
            </section>

            <section v-else class="space-y-6">
                <div class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-xl font-semibold text-red-600 transition hover:text-red-700 dark:text-red-500 dark:hover:text-red-400"
                    >
                        Cerrar Sesión
                    </Link>
                </div>
                <div v-if="!isEntrenador" id="avisos" class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <PushNotificationsCard class="max-w-xl" />
                </div>
                <div id="editar-perfil" class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div id="seguridad" class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div id="privacidad" class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </section>
        </div>
    </GeneralLayout>
</template>
