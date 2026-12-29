<script setup>
import { computed } from 'vue';
import { effortLabel } from '@/utils/effort';

// Valoración de un entreno: esfuerzo, tiempos por ejercicio y comentario.
const props = defineProps({ feedback: { type: Object, required: true } });

const times = computed(() => props.feedback.times
    .map((line) => ({ ...line, values: line.values.map((value, index) => ({ value, set: index + 1 })).filter((item) => item.value) })));
</script>

<template>
    <div class="space-y-3 text-sm">
        <div v-if="feedback.effort" class="flex items-center gap-3">
            <span class="font-semibold text-gray-900 dark:text-zinc-100">Esfuerzo {{ feedback.effort }}/10</span>
            <span class="flex gap-0.5" aria-hidden="true">
                <span v-for="n in 10" :key="n" class="h-3 w-1.5 rounded-sm" :class="n <= feedback.effort ? 'bg-blue-600 dark:bg-blue-500' : 'bg-blue-100 dark:bg-blue-900/40'"></span>
            </span>
            <span class="text-xs text-gray-500 dark:text-zinc-400">{{ effortLabel(feedback.effort) }}</span>
        </div>

        <div v-for="line in times" :key="line.position">
            <p class="text-xs font-medium text-gray-500 dark:text-zinc-400">{{ line.name }}</p>
            <ul class="mt-1 flex flex-wrap gap-1.5">
                <li v-for="item in line.values" :key="item.set" class="rounded-md bg-gray-100 px-2 py-1 text-xs tabular-nums text-gray-800 dark:bg-zinc-800 dark:text-zinc-200">
                    <span class="text-gray-500 dark:text-zinc-400">S{{ item.set }}</span> {{ item.value }}
                </li>
            </ul>
        </div>

        <p v-if="feedback.comment" class="whitespace-pre-line break-words text-gray-700 dark:text-zinc-300">«{{ feedback.comment }}»</p>
    </div>
</template>
