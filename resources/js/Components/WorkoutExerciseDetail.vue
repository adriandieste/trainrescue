<script setup>
import ExerciseVideo from '@/Components/ExerciseVideo.vue';

defineProps({
    exercise: { type: Object, required: true },
    number: { type: Number, required: true },
});
</script>

<template>
    <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <h4 class="mb-2 text-sm font-semibold text-gray-900 dark:text-zinc-100">{{ number }}. {{ exercise.name }}</h4>

        <div class="grid grid-cols-3 gap-2">
            <div class="rounded bg-blue-50 px-3 py-2 dark:bg-blue-500/10">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-300">Series</p>
                <p class="text-base font-semibold text-blue-900 dark:text-blue-300">{{ exercise.sets }}</p>
            </div>
            <div v-if="exercise.meters" class="rounded bg-purple-50 px-3 py-2 dark:bg-purple-500/10">
                <p class="text-xs font-medium text-purple-700 dark:text-purple-300">Metros</p>
                <p class="text-base font-semibold text-purple-900 dark:text-purple-300">{{ exercise.meters }}m</p>
            </div>
            <div v-if="exercise.rest_seconds" class="rounded bg-orange-50 px-3 py-2 dark:bg-orange-500/10">
                <p class="text-xs font-medium text-orange-700 dark:text-orange-300">Descanso</p>
                <p class="text-base font-semibold text-orange-900 dark:text-orange-300">{{ exercise.rest_seconds }}s</p>
            </div>
        </div>

        <p v-if="exercise.description" class="mt-3 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700 dark:text-zinc-300">{{ exercise.description }}</p>

        <div v-if="exercise.materials?.length" class="mt-3">
            <p class="text-xs font-medium text-gray-500 dark:text-zinc-400">Material</p>
            <ul class="mt-1 flex flex-wrap gap-1.5">
                <li v-for="(material, index) in exercise.materials" :key="index" class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-zinc-800 dark:text-zinc-300">{{ material }}</li>
            </ul>
        </div>

        <ExerciseVideo v-if="exercise.video_url" class="mt-3" :url="exercise.video_url" :title="exercise.name" />
    </div>
</template>
