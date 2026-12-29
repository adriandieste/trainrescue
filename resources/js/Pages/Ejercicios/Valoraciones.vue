<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import WorkoutFeedbackView from '@/Components/WorkoutFeedbackView.vue';
import GeneralLayout from '@/Layouts/GeneralLayout.vue';
import { effortLabel } from '@/utils/effort';

const props = defineProps({
    workout: { type: Object, required: true },
    athletes: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
});

const completed = computed(() => props.athletes.filter((athlete) => athlete.completed)
    .sort((a, b) => Number(b.feedback !== null) - Number(a.feedback !== null)));
const missing = computed(() => props.athletes.filter((athlete) => !athlete.completed));
const card = 'overflow-hidden rounded-lg bg-white shadow-sm dark:border dark:border-zinc-800 dark:bg-zinc-950';
</script>

<template>
    <Head :title="`Valoraciones de ${workout.title}`" />
    <GeneralLayout>
        <div class="mx-auto max-w-4xl space-y-6">
            <div :class="card" class="p-4 sm:p-6">
                <Link :href="route('exercises.library')" class="text-sm font-medium text-blue-600 hover:underline dark:text-blue-400">← Entrenos</Link>
                <h1 class="mt-2 break-words text-xl font-semibold text-gray-900 dark:text-zinc-100">{{ workout.title }}</h1>
                <p class="text-sm text-gray-500 dark:text-zinc-400">{{ workout.workout_date_formatted }}</p>

                <dl class="mt-4 grid grid-cols-2 gap-3 sm:max-w-md">
                    <div class="rounded-lg border border-gray-200 p-3 dark:border-zinc-800">
                        <dt class="text-xs text-gray-500 dark:text-zinc-400">Realizado por</dt>
                        <dd class="text-2xl font-semibold text-gray-900 dark:text-zinc-100">{{ summary.completed }} <span class="text-sm font-normal text-gray-500 dark:text-zinc-400">de {{ summary.total }}</span></dd>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3 dark:border-zinc-800">
                        <dt class="text-xs text-gray-500 dark:text-zinc-400">Esfuerzo medio</dt>
                        <dd v-if="summary.average_effort" class="text-2xl font-semibold text-gray-900 dark:text-zinc-100">{{ String(summary.average_effort).replace('.', ',') }} <span class="text-sm font-normal text-gray-500 dark:text-zinc-400">{{ effortLabel(Math.round(summary.average_effort)) }}</span></dd>
                        <dd v-else class="mt-1 text-sm text-gray-500 dark:text-zinc-400">Sin valorar</dd>
                    </div>
                </dl>
            </div>

            <div :class="card">
                <h2 class="border-b border-gray-200 p-4 text-base font-semibold text-gray-900 sm:px-6 dark:border-zinc-800 dark:text-zinc-100">Valoraciones</h2>
                <p v-if="completed.length === 0" class="p-4 text-sm text-gray-500 sm:p-6 dark:text-zinc-400">Todavía nadie ha marcado este entreno como realizado.</p>
                <ul v-else class="divide-y divide-gray-100 dark:divide-zinc-800">
                    <li v-for="athlete in completed" :key="athlete.id" class="flex gap-3 p-4 sm:px-6">
                        <img v-if="athlete.avatar_url" :src="athlete.avatar_url" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                        <span v-else class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">{{ athlete.name.charAt(0).toUpperCase() }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-2 mt-1.5 text-sm font-semibold text-gray-900 dark:text-zinc-100">{{ athlete.name }}</p>
                            <WorkoutFeedbackView v-if="athlete.feedback" :feedback="athlete.feedback" />
                            <p v-else class="text-sm text-gray-500 dark:text-zinc-400">Realizado, sin valoración.</p>
                        </div>
                    </li>
                </ul>
            </div>

            <div v-if="missing.length" :class="card" class="p-4 sm:p-6">
                <h2 class="text-base font-semibold text-gray-900 dark:text-zinc-100">Sin completar ({{ missing.length }})</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-zinc-400">{{ missing.map((athlete) => athlete.name).join(', ') }}</p>
            </div>
        </div>
    </GeneralLayout>
</template>
