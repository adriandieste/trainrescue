<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import { completeChrono, isValidChrono, normalizeChronoInput } from '@/utils/chrono';
import { effortLabel } from '@/utils/effort';

// Marca un entreno como realizado y recoge la valoración. Se abre al recibir un entreno.
const props = defineProps({ workout: { type: Object, default: null } });
const emit = defineEmits(['close']);

const form = useForm({ effort: null, times: [], comment: '' });
const current = ref(null); // se conserva durante la animación de cierre
const openExercises = ref([]);
const timeError = ref('');

const isEditing = computed(() => current.value?.is_completed === true);

watch(() => props.workout, (workout) => {
    if (!workout) return;
    current.value = workout;
    timeError.value = '';
    form.clearErrors();

    const feedback = workout.feedback;
    const saved = [...(feedback?.times ?? [])];
    form.effort = feedback?.effort ?? null;
    form.comment = feedback?.comment ?? '';
    form.times = workout.exercises.map((exercise, position) => {
        // Si el entrenador ha reordenado el entreno, los tiempos siguen a su ejercicio.
        let index = saved.findIndex((line) => line.position === position && line.name === exercise.name);
        if (index < 0) index = saved.findIndex((line) => line.name === exercise.name);
        const values = index < 0 ? [] : saved.splice(index, 1)[0].values;
        return { position, values: Array.from({ length: Math.min(100, Math.max(exercise.sets, values.length)) }, (_, set) => values[set] ?? '') };
    });
    openExercises.value = form.times.filter((line) => line.values.some(Boolean)).map((line) => line.position);
}, { immediate: true });

function toggle(position) {
    openExercises.value = openExercises.value.includes(position)
        ? openExercises.value.filter((item) => item !== position)
        : [...openExercises.value, position];
}

function submit() {
    const invalid = form.times.find((line) => line.values.some((value) => value && !isValidChrono(completeChrono(value))));
    if (invalid) {
        timeError.value = `Revisa los tiempos de «${current.value.exercises[invalid.position].name}»: los segundos no pueden pasar de 59.`;
        return;
    }
    timeError.value = '';

    form.transform((data) => ({
        ...data,
        comment: data.comment.trim() || null,
        times: data.times
            .map((line) => ({ ...line, values: line.values.map((value) => completeChrono(value) || null) }))
            .filter((line) => line.values.some(Boolean)),
    })).patch(route('workouts.complete', current.value.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Modal :show="workout !== null" max-width="lg" @close="emit('close')">
        <form v-if="current" class="space-y-6 p-4 sm:p-6" @submit.prevent="submit">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">{{ isEditing ? 'Tu valoración' : '¿Qué tal ha ido?' }}</h2>
                <p class="text-sm text-gray-500 dark:text-zinc-400">{{ current.title }} · Todo es opcional y lo verán los entrenadores de tu club.</p>
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-gray-800 dark:text-zinc-200">
                    Esfuerzo <span v-if="form.effort" class="font-normal text-gray-500 dark:text-zinc-400">· {{ effortLabel(form.effort) }}</span>
                </legend>
                <div class="mt-2 grid grid-cols-5 gap-1.5 sm:grid-cols-10">
                    <button
                        v-for="n in 10"
                        :key="n"
                        type="button"
                        class="h-11 rounded-lg border text-sm font-semibold transition"
                        :class="form.effort === n
                            ? 'border-blue-600 bg-blue-600 text-white'
                            : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                        :aria-pressed="form.effort === n"
                        :aria-label="`Esfuerzo ${n} de 10, ${effortLabel(n)}`"
                        @click="form.effort = form.effort === n ? null : n"
                    >
                        {{ n }}
                    </button>
                </div>
                <p v-if="form.errors.effort" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ form.errors.effort }}</p>
            </fieldset>

            <div v-if="current.exercises.length">
                <p class="text-sm font-semibold text-gray-800 dark:text-zinc-200">Tiempos</p>
                <div class="mt-2 divide-y divide-gray-100 rounded-lg border border-gray-200 dark:divide-zinc-800 dark:border-zinc-800">
                    <div v-for="(exercise, position) in current.exercises" :key="position" class="p-3">
                        <button type="button" class="flex w-full items-center justify-between gap-3 text-left" :aria-expanded="openExercises.includes(position)" @click="toggle(position)">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900 dark:text-zinc-100">{{ exercise.name }}</span>
                                <span class="block text-xs text-gray-500 dark:text-zinc-400">{{ exercise.load_label }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-blue-600 dark:text-blue-400">{{ openExercises.includes(position) ? 'Ocultar' : 'Añadir tiempos' }}</span>
                        </button>
                        <div v-if="openExercises.includes(position)" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <label v-for="(_, set) in form.times[position].values" :key="set" class="text-xs text-gray-500 dark:text-zinc-400">
                                Serie {{ set + 1 }}
                                <input
                                    :value="form.times[position].values[set]"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="00:00.00"
                                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base tabular-nums text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-300 sm:text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                    @input="form.times[position].values[set] = normalizeChronoInput($event.target.value); $event.target.value = form.times[position].values[set]"
                                    @blur="form.times[position].values[set] = completeChrono(form.times[position].values[set])"
                                >
                            </label>
                        </div>
                    </div>
                </div>
                <p v-if="timeError" role="alert" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ timeError }}</p>
            </div>

            <label class="block text-sm font-semibold text-gray-800 dark:text-zinc-200">
                Comentario
                <textarea
                    v-model="form.comment"
                    rows="3"
                    maxlength="1000"
                    placeholder="Sensaciones, molestias, lo que quieras contarle a tu entrenador..."
                    class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base font-normal text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-300 sm:text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                ></textarea>
                <span v-if="form.errors.comment" class="text-xs font-normal text-red-600 dark:text-red-400">{{ form.errors.comment }}</span>
            </label>

            <div class="flex justify-end gap-2">
                <button type="button" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800" @click="emit('close')">Cancelar</button>
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60" :disabled="form.processing">
                    {{ form.processing ? 'Guardando...' : isEditing ? 'Guardar valoración' : 'Marcar realizado' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
