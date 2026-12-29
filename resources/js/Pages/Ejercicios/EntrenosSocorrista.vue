<script setup>
import GeneralLayout from '@/Layouts/GeneralLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import WorkoutExerciseDetail from '@/Components/WorkoutExerciseDetail.vue';
import WorkoutFeedbackModal from '@/Components/WorkoutFeedbackModal.vue';
import WorkoutFeedbackView from '@/Components/WorkoutFeedbackView.vue';
import { formatDate, todayKey } from '@/utils/dates';

const props = defineProps({
    entrenamientos: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

const expandedWorkoutId = ref(null);
const feedbackWorkout = ref(null);
const pastOpen = ref(false);

function statusLabel(status) {
    if (status === 'completed') return 'Completado';
    if (status === 'pending') return 'Pendiente';
    return 'Futuro';
}

function statusColor(status) {
    if (status === 'completed') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400';
    if (status === 'pending') return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400';
    return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400';
}

function canComplete(workout) {
    return !workout.is_completed && workout.workout_date <= todayKey();
}

const upcomingWorkouts = computed(() => {
    const today = todayKey();
    return props.entrenamientos.filter(e => e.workout_date >= today);
});

const pastWorkouts = computed(() => {
    const today = todayKey();
    return props.entrenamientos.filter(e => e.workout_date < today);
});

// Al llegar desde un aviso (?entreno=ID) se abre ese entreno.
onMounted(async () => {
    const id = Number(new URLSearchParams(window.location.search).get('entreno'));
    const workout = props.entrenamientos.find((item) => item.id === id);
    if (!workout) return;

    pastOpen.value = pastWorkouts.value.includes(workout);
    expandedWorkoutId.value = pastOpen.value ? `past-${id}` : id;
    await nextTick();
    document.getElementById(`entreno-${id}`)?.scrollIntoView({ block: 'center' });
});
</script>

<template>
    <Head title="Entrenamientos" />
    <GeneralLayout>
        <div class="md:py-4">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Flash messages -->
                <div
                    v-if="flash.success"
                    class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 shadow-sm dark:border-green-900/30 dark:bg-green-900/20 dark:text-green-400"
                >
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash.error"
                    class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm dark:border-red-900/30 dark:bg-red-900/20 dark:text-red-400"
                >
                    {{ flash.error }}
                </div>

                <!-- Próximos entrenamientos -->
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:border dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="border-b border-gray-200 p-4 sm:p-6 dark:border-zinc-800">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">Próximos entrenamientos</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-zinc-400">Sesiones programadas por tu entrenador. Expande cada sesión para ver el detalle de todos los ejercicios, series, metros y descansos.</p>
                    </div>

                    <div v-if="upcomingWorkouts.length === 0" class="p-4 sm:p-6 text-center text-sm text-gray-500 dark:text-zinc-400">
                        <p>No hay entrenamientos programados próximamente.</p>
                    </div>

                    <div v-else class="divide-y divide-gray-100 dark:divide-zinc-800">
                        <div
                            v-for="workout in upcomingWorkouts"
                            :id="`entreno-${workout.id}`"
                            :key="workout.id"
                            class="bg-white dark:bg-zinc-950"
                        >
                            <!-- Header del entrenamiento -->
                            <div
                                role="button"
                                tabindex="0"
                                class="flex cursor-pointer items-center justify-between gap-3 p-4 hover:bg-gray-50 sm:gap-4 sm:p-5 transition dark:hover:bg-zinc-900/50"
                                @click="expandedWorkoutId = expandedWorkoutId === workout.id ? null : workout.id"
                                @keydown.enter="expandedWorkoutId = expandedWorkoutId === workout.id ? null : workout.id"
                                @keydown.space="expandedWorkoutId = expandedWorkoutId === workout.id ? null : workout.id"
                            >
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-zinc-100">{{ workout.title }}</h3>
                                    <div class="mt-2 flex flex-wrap items-center gap-2 sm:gap-3">
                                        <p class="text-xs font-medium text-blue-600 dark:text-blue-400">
                                            📅 {{ formatDate(workout.workout_date) }}
                                        </p>
                                        <span :class="`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ${statusColor(workout.completion_status)}`">
                                            {{ statusLabel(workout.completion_status) }}
                                        </span>
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-zinc-800 dark:text-zinc-300">
                                            {{ workout.exercises.length }} {{ workout.exercises.length === 1 ? 'ejercicio' : 'ejercicios' }}
                                        </span>
                                    </div>
                                    <button
                                        v-if="canComplete(workout)"
                                        type="button"
                                        class="mt-3 w-full rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 sm:hidden"
                                        @click.stop="feedbackWorkout = workout"
                                    >
                                        Marcar realizado
                                    </button>
                                </div>

                                <!-- Indicador de expansión -->
                                <div class="flex shrink-0 items-center gap-4">
                                    <button
                                        v-if="canComplete(workout)"
                                        type="button"
                                        class="hidden rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700 sm:inline-flex"
                                        @click.stop="feedbackWorkout = workout"
                                    >
                                        Marcar realizado
                                    </button>
                                    <svg
                                        class="h-5 w-5 shrink-0 transition-transform"
                                        :class="expandedWorkoutId === workout.id ? 'rotate-180' : ''"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                </div>
                            </div>

                            <!-- Detalle expandible -->
                            <transition
                                enter-active-class="transition duration-200 ease-out"
                                enter-from-class="opacity-0 -translate-y-2"
                                enter-to-class="opacity-100 translate-y-0"
                                leave-active-class="transition duration-150 ease-in"
                                leave-from-class="opacity-100 translate-y-0"
                                leave-to-class="opacity-0 -translate-y-2"
                            >
                                <div v-if="expandedWorkoutId === workout.id" class="border-t border-gray-100 bg-gray-50 p-3 sm:p-5 dark:border-zinc-800 dark:bg-zinc-900/40">
                                    <div class="space-y-3">
                                        <WorkoutExerciseDetail
                                            v-for="(exercise, index) in workout.exercises"
                                            :key="`${workout.id}-${index}`"
                                            :exercise="exercise"
                                            :number="index + 1"
                                        />

                                        <div v-if="workout.is_completed || canComplete(workout)" class="rounded-lg border border-gray-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                                            <WorkoutFeedbackView v-if="workout.feedback" :feedback="workout.feedback" class="mb-3" />
                                            <button
                                                type="button"
                                                class="rounded-lg px-4 py-2.5 text-sm font-semibold transition"
                                                :class="workout.is_completed
                                                    ? 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'
                                                    : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                                                @click="feedbackWorkout = workout"
                                            >
                                                {{ workout.feedback ? 'Editar valoración' : workout.is_completed ? 'Añadir valoración' : 'Marcar realizado' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </transition>
                        </div>
                    </div>
                </div>

                <!-- Entrenamientos pasados (colapsable) -->
                <div v-if="pastWorkouts.length > 0" class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:border dark:border-zinc-800 dark:bg-zinc-950">
                    <details :open="pastOpen">
                        <summary class="cursor-pointer border-b border-gray-200 p-4 sm:p-6 hover:bg-gray-50 transition dark:border-zinc-800 dark:hover:bg-zinc-900/50">
                            <span class="text-base font-semibold text-gray-700 dark:text-zinc-200">Historial de entrenamientos</span>
                            <span class="ml-2 text-sm text-gray-400 dark:text-zinc-400">({{ pastWorkouts.length }})</span>
                        </summary>

                        <div class="divide-y divide-gray-100 dark:divide-zinc-800">
                            <div
                                v-for="workout in pastWorkouts"
                                :id="`entreno-${workout.id}`"
                                :key="workout.id"
                                class="bg-white dark:bg-zinc-950"
                            >
                                <!-- Header del entrenamiento -->
                                <div
                                    role="button"
                                    tabindex="0"
                                    class="flex cursor-pointer items-center justify-between gap-3 p-4 hover:bg-gray-50 sm:gap-4 sm:p-5 transition dark:hover:bg-zinc-900/50"
                                    @click="expandedWorkoutId = expandedWorkoutId === `past-${workout.id}` ? null : `past-${workout.id}`"
                                    @keydown.enter="expandedWorkoutId = expandedWorkoutId === `past-${workout.id}` ? null : `past-${workout.id}`"
                                    @keydown.space="expandedWorkoutId = expandedWorkoutId === `past-${workout.id}` ? null : `past-${workout.id}`"
                                >
                                    <div class="flex-1">
                                        <h3 class="text-sm font-semibold text-gray-900 dark:text-zinc-100">{{ workout.title }}</h3>
                                        <div class="mt-2 flex flex-wrap items-center gap-2 sm:gap-3">
                                            <p class="text-xs font-medium text-gray-500 dark:text-zinc-400">
                                                📅 {{ formatDate(workout.workout_date) }}
                                            </p>
                                            <span :class="`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ${statusColor(workout.completion_status)}`">
                                                {{ statusLabel(workout.completion_status) }}
                                            </span>
                                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-zinc-800 dark:text-zinc-300">
                                                {{ workout.exercises.length }} ejercicios
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Indicador de expansión -->
                                    <svg
                                        class="h-5 w-5 shrink-0 transition-transform"
                                        :class="expandedWorkoutId === `past-${workout.id}` ? 'rotate-180' : ''"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                </div>

                                <!-- Detalle expandible -->
                                <transition
                                    enter-active-class="transition duration-200 ease-out"
                                    enter-from-class="opacity-0 -translate-y-2"
                                    enter-to-class="opacity-100 translate-y-0"
                                    leave-active-class="transition duration-150 ease-in"
                                    leave-from-class="opacity-100 translate-y-0"
                                    leave-to-class="opacity-0 -translate-y-2"
                                >
                                    <div v-if="expandedWorkoutId === `past-${workout.id}`" class="border-t border-gray-100 bg-gray-100/50 p-3 sm:p-5 dark:border-zinc-800 dark:bg-zinc-900/40">
                                        <div class="space-y-3">
                                            <WorkoutExerciseDetail
                                                v-for="(exercise, index) in workout.exercises"
                                                :key="`past-${workout.id}-${index}`"
                                                :exercise="exercise"
                                                :number="index + 1"
                                            />

                                            <div v-if="workout.is_completed || canComplete(workout)" class="rounded-lg border border-gray-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                                                <WorkoutFeedbackView v-if="workout.feedback" :feedback="workout.feedback" class="mb-3" />
                                                <button
                                                    type="button"
                                                    class="rounded-lg px-4 py-2.5 text-sm font-semibold transition"
                                                    :class="workout.is_completed
                                                        ? 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'
                                                        : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                                                    @click="feedbackWorkout = workout"
                                                >
                                                    {{ workout.feedback ? 'Editar valoración' : workout.is_completed ? 'Añadir valoración' : 'Marcar realizado' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </transition>
                            </div>
                        </div>
                    </details>
                </div>

                <!-- Vacío -->
                <div v-if="entrenamientos.length === 0" class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-12 text-center dark:border dark:border-zinc-800 dark:bg-zinc-950">
                    <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-zinc-100">No tienes entrenamientos asignados</h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-zinc-400">Tu entrenador aún no ha creado entrenamientos para ti.</p>
                </div>
            </div>
        </div>

        <WorkoutFeedbackModal :workout="feedbackWorkout" @close="feedbackWorkout = null" />
    </GeneralLayout>
</template>

