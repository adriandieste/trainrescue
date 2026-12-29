<script setup>
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import MarksChart from '@/Components/MarksChart.vue';
import Modal from '@/Components/Modal.vue';
import { formatCentiseconds } from '@/utils/chrono';
import { formatDate } from '@/utils/dates';

const props = defineProps({
    show: { type: Boolean, default: false },
    test: { type: Object, default: null },
    userId: { type: Number, default: null },
    athleteName: { type: String, default: '' },
    canEdit: { type: Boolean, default: false },
});
const emit = defineEmits(['close', 'changed']);

const records = ref([]);
const loading = ref(false);
const error = ref('');
const confirmingId = ref(null);
const deletingId = ref(null);

watch(() => props.show, async (show) => {
    if (!show) return;
    records.value = [];
    error.value = '';
    confirmingId.value = null;
    loading.value = true;
    try {
        const { data } = await axios.get(route('users.personal-bests.history', [props.userId, props.test.id]));
        records.value = data.records;
    } catch {
        error.value = 'No se pudo cargar el historial. Inténtalo de nuevo.';
    } finally {
        loading.value = false;
    }
});

const newestFirst = computed(() => [...records.value].reverse());
const best = computed(() => (records.value.length ? Math.min(...records.value.map((record) => record.time_centiseconds)) : null));
const improvement = computed(() => (records.value.length > 1 ? records.value[0].time_centiseconds - best.value : 0));

async function remove(record) {
    deletingId.value = record.id;
    error.value = '';
    try {
        const { data } = await axios.delete(route('profile.personal-best-records.destroy', record.id));
        records.value = records.value.filter((item) => item.id !== record.id);
        emit('changed', data);
    } catch {
        error.value = 'No se pudo eliminar el tiempo.';
    } finally {
        deletingId.value = null;
        confirmingId.value = null;
    }
}
</script>

<template>
    <Modal :show="show" max-width="xl" @close="emit('close')">
        <div class="p-4 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">{{ test?.name }}</h2>
                    <p class="text-sm text-gray-500 dark:text-zinc-400">{{ athleteName ? `Progreso de ${athleteName}` : 'Tu progreso' }}</p>
                </div>
                <button type="button" class="-mr-1 -mt-1 rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:text-zinc-400 dark:hover:bg-zinc-800" aria-label="Cerrar" @click="emit('close')">✕</button>
            </div>

            <p v-if="error" role="alert" class="mt-4 text-sm font-medium text-red-600 dark:text-red-400">{{ error }}</p>
            <p v-if="loading" class="py-12 text-center text-sm text-gray-500 dark:text-zinc-400">Cargando...</p>
            <p v-else-if="records.length === 0 && !error" class="py-12 text-center text-sm text-gray-500 dark:text-zinc-400">Todavía no hay tiempos en esta prueba.</p>

            <template v-else-if="records.length">
                <p class="mt-4 text-sm text-gray-700 dark:text-zinc-300">
                    <template v-if="improvement > 0">{{ athleteName ? 'Ha' : 'Has' }} bajado <strong>{{ formatCentiseconds(improvement) }}{{ improvement < 6000 ? ' s' : '' }}</strong> desde el primer tiempo.</template>
                    <template v-else-if="records.length === 1">Con otro tiempo más se verá la evolución.</template>
                    <template v-else>El primer tiempo sigue siendo el mejor.</template>
                    <span class="text-gray-500 dark:text-zinc-400"> En la gráfica, más abajo es más rápido.</span>
                </p>

                <MarksChart class="mt-2" :records="records" :title="test?.name ?? ''" />

                <ul class="mt-4 max-h-64 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 dark:divide-zinc-800 dark:border-zinc-800">
                    <li v-for="record in newestFirst" :key="record.id" class="flex min-h-12 items-center justify-between gap-3 px-3 py-2 text-sm">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="tabular-nums text-gray-500 dark:text-zinc-400">{{ formatDate(record.recorded_at) }}</span>
                            <span class="font-semibold tabular-nums text-gray-900 dark:text-zinc-100">{{ record.time }}</span>
                            <span v-if="record.time_centiseconds === best" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Mejor marca</span>
                        </div>
                        <div v-if="canEdit" class="flex shrink-0 gap-1">
                            <template v-if="confirmingId === record.id">
                                <button type="button" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-gray-600 dark:text-zinc-300" @click="confirmingId = null">Cancelar</button>
                                <button type="button" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-60" :disabled="deletingId === record.id" @click="remove(record)">Eliminar</button>
                            </template>
                            <button v-else type="button" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-gray-500 hover:text-red-600 dark:text-zinc-400 dark:hover:text-red-400" :aria-label="`Eliminar el tiempo ${record.time}`" @click="confirmingId = record.id">Eliminar</button>
                        </div>
                    </li>
                </ul>
            </template>
        </div>
    </Modal>
</template>
