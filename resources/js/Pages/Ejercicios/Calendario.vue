<script setup>
import GeneralLayout from '@/Layouts/GeneralLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    calendarEvents: {
        type: Array,
        default: () => [],
    },
    hasClub: {
        type: Boolean,
        default: false,
    },
    clubMembers: {
        type: Array,
        default: () => [],
    },
    groups: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});

const calendarEvents = ref([...(props.calendarEvents ?? [])]);
const calendarView = ref('month');
const calendarCursor = ref(new Date());
const calendarDateFilter = ref('');
const calendarAthleteFilter = ref('all');
const calendarGroupFilter = ref('all');

const draggedEvent = ref(null);
const dragOverDate = ref(null);
const toastMessage = ref('');
const toastType = ref('success');
const showToast = ref(false);
const rescheduleInProgress = ref(false);

const weekdayLabels = ['Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab', 'Dom'];

function formatDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function parseDateKey(dateKey) {
    const [year, month, day] = String(dateKey).split('-').map(Number);
    return new Date(year, (month || 1) - 1, day || 1);
}

function startOfWeek(date) {
    const base = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const day = base.getDay();
    const diffToMonday = day === 0 ? -6 : 1 - day;
    base.setDate(base.getDate() + diffToMonday);
    return base;
}

function sameMemberSet(a, b) {
    const left = [...new Set((a ?? []).map(Number))].sort((x, y) => x - y);
    const right = [...new Set((b ?? []).map(Number))].sort((x, y) => x - y);
    if (left.length !== right.length) {
        return false;
    }
    return left.every((value, index) => value === right[index]);
}

const filteredCalendarEvents = computed(() => {
    const athleteId = calendarAthleteFilter.value === 'all' ? null : Number(calendarAthleteFilter.value);
    const group = calendarGroupFilter.value === 'all'
        ? null
        : props.groups.find((item) => Number(item.id) === Number(calendarGroupFilter.value));

    return calendarEvents.value.filter((event) => {
        if (!event.workout_date) {
            return false;
        }

        if (calendarDateFilter.value && event.workout_date !== calendarDateFilter.value) {
            return false;
        }

        if (athleteId) {
            if (event.target_scope === 'club') {
                // Entrenamiento de club aplica a todos los miembros
            } else if (event.target_scope === 'grupo') {
                if (!event.assigned_user_ids?.includes(athleteId)) {
                    return false;
                }
            } else {
                return false;
            }
        }

        if (group) {
            if (event.target_scope !== 'grupo') {
                return false;
            }

            if (!sameMemberSet(event.assigned_user_ids, group.user_ids)) {
                return false;
            }
        }

        return true;
    });
});

const eventsByDate = computed(() => {
    const map = new Map();
    for (const event of filteredCalendarEvents.value) {
        if (!map.has(event.workout_date)) {
            map.set(event.workout_date, []);
        }
        map.get(event.workout_date).push(event);
    }
    return map;
});

const calendarDays = computed(() => {
    if (calendarView.value === 'week') {
        const start = startOfWeek(calendarCursor.value);
        return Array.from({ length: 7 }, (_, index) => {
            const day = new Date(start);
            day.setDate(start.getDate() + index);
            return {
                key: formatDateKey(day),
                day,
                inCurrentMonth: true,
                events: eventsByDate.value.get(formatDateKey(day)) ?? [],
            };
        });
    }

    const year = calendarCursor.value.getFullYear();
    const month = calendarCursor.value.getMonth();
    const monthStart = new Date(year, month, 1);
    const monthEnd = new Date(year, month + 1, 0);
    const gridStart = startOfWeek(monthStart);
    const totalDays = Math.ceil((monthEnd.getDate() + (monthStart.getDay() === 0 ? 6 : monthStart.getDay() - 1)) / 7) * 7;

    return Array.from({ length: totalDays }, (_, index) => {
        const day = new Date(gridStart);
        day.setDate(gridStart.getDate() + index);
        return {
            key: formatDateKey(day),
            day,
            inCurrentMonth: day.getMonth() === month,
            events: eventsByDate.value.get(formatDateKey(day)) ?? [],
        };
    });
});

const calendarTitle = computed(() => {
    if (calendarView.value === 'week') {
        const start = calendarDays.value[0]?.day;
        const end = calendarDays.value[6]?.day;
        if (!start || !end) {
            return 'Semana';
        }
        return `${start.toLocaleDateString('es-ES', { day: '2-digit', month: 'short' })} - ${end.toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' })}`;
    }

    return calendarCursor.value.toLocaleDateString('es-ES', { month: 'long', year: 'numeric' });
});

function shiftCalendar(step) {
    const next = new Date(calendarCursor.value);
    if (calendarView.value === 'week') {
        next.setDate(next.getDate() + (step * 7));
    } else {
        next.setMonth(next.getMonth() + step);
    }
    calendarCursor.value = next;
}

function goToToday() {
    const today = new Date();
    calendarCursor.value = new Date(today.getFullYear(), today.getMonth(), today.getDate());
}

function openCalendarEvent(event) {
    if (!event?.can_edit) {
        return;
    }

    router.get(route('exercises.library'), { edit_workout_id: Number(event.id) }, {
        preserveScroll: false,
    });
}

function onDragStart(event, workoutEvent) {
    draggedEvent.value = {
        id: workoutEvent.id,
        originalDate: workoutEvent.workout_date,
        title: workoutEvent.title,
    };
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(workoutEvent.id));
}

function onDragEnd() {
    draggedEvent.value = null;
    dragOverDate.value = null;
}

function onDragOver(event, dateKey) {
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
    dragOverDate.value = dateKey;
}

function onDragLeave() {
    dragOverDate.value = null;
}

async function onDrop(event, targetDateKey) {
    event.preventDefault();
    dragOverDate.value = null;

    if (!draggedEvent.value) {
        return;
    }

    const { id: workoutId, originalDate, title } = draggedEvent.value;

    if (targetDateKey === originalDate) {
        draggedEvent.value = null;
        return;
    }

    const eventIndex = calendarEvents.value.findIndex((e) => e.id === workoutId);
    if (eventIndex === -1) {
        draggedEvent.value = null;
        return;
    }

    const oldEvent = { ...calendarEvents.value[eventIndex] };
    calendarEvents.value[eventIndex].workout_date = targetDateKey;

    draggedEvent.value = null;
    rescheduleInProgress.value = true;

    try {
        const response = await axios.patch(route('workouts.reschedule', workoutId), {
            workout_date: targetDateKey,
        });

        showToastMessage(`✓ ${title} reprogramado al ${formatDateForDisplay(targetDateKey)}`, 'success');
    } catch (error) {
        calendarEvents.value[eventIndex] = oldEvent;
        showToastMessage(`✗ Error al reprogramar: ${error.response?.data?.message || 'Intenta de nuevo'}`, 'error');
    } finally {
        rescheduleInProgress.value = false;
    }
}

function showToastMessage(message, type = 'success') {
    toastMessage.value = message;
    toastType.value = type;
    showToast.value = true;

    setTimeout(() => {
        showToast.value = false;
    }, 4000);
}

// Móvil: día seleccionado en el calendario y sus entrenos (en pantallas
// pequeñas las celdas solo muestran puntos y el detalle va debajo).
const selectedDayKey = ref(formatDateKey(new Date()));
const selectedDayEvents = computed(() => eventsByDate.value.get(selectedDayKey.value) ?? []);

function selectDay(dateKey) {
    selectedDayKey.value = dateKey;
}

function scopeLabel(scope) {
    if (scope === 'club') return 'Todo el club';
    if (scope === 'grupo') return 'Grupo';
    return 'Personal';
}

function formatDateForDisplay(dateKey) {
    const [year, month, day] = String(dateKey).split('-');
    return `${day}/${month}/${year}`;
}

watch(calendarDateFilter, (dateKey) => {
    if (!dateKey) {
        return;
    }

    calendarCursor.value = parseDateKey(dateKey);
});
</script>

<template>
    <Head title="Calendario" />

    <GeneralLayout>
        <div class="space-y-6">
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

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:border dark:border-zinc-800 dark:bg-zinc-950">
                <div class="border-b border-gray-200 p-4 sm:p-6 dark:border-zinc-800">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">Calendario de entrenamientos</h2>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                @click="shiftCalendar(-1)"
                            >
                                Anterior
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                @click="goToToday"
                            >
                                Hoy
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                @click="shiftCalendar(1)"
                            >
                                Siguiente
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <p class="text-sm font-semibold capitalize text-gray-800 dark:text-zinc-200">{{ calendarTitle }}</p>

                        <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
                            <select
                                v-model="calendarView"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:focus:ring-blue-500/40"
                            >
                                <option value="month">Vista mensual</option>
                                <option value="week">Vista semanal</option>
                            </select>

                            <input
                                v-model="calendarDateFilter"
                                type="date"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:focus:ring-blue-500/40"
                            >

                            <select
                                v-model="calendarAthleteFilter"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:focus:ring-blue-500/40"
                                :disabled="!hasClub"
                            >
                                <option value="all">Todos los atletas</option>
                                <option v-for="member in clubMembers" :key="`filter-athlete-${member.id}`" :value="String(member.id)">
                                    {{ member.name }}
                                </option>
                            </select>

                            <select
                                v-model="calendarGroupFilter"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:focus:ring-blue-500/40"
                                :disabled="!hasClub"
                            >
                                <option value="all">Todos los grupos</option>
                                <option v-for="group in groups" :key="`filter-group-${group.id}`" :value="String(group.id)">
                                    {{ group.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase tracking-wide text-gray-500 sm:gap-2 sm:text-xs dark:text-zinc-400">
                        <div v-for="label in weekdayLabels" :key="label" class="rounded bg-gray-50 py-1.5 sm:py-2 dark:bg-zinc-900">{{ label }}</div>
                    </div>

                    <div class="mt-1 grid grid-cols-7 gap-1 sm:mt-2 sm:gap-2">
                        <div
                            v-for="day in calendarDays"
                            :key="day.key"
                            class="flex min-h-[3.25rem] cursor-pointer flex-col items-center rounded-lg border p-1 transition sm:block sm:min-h-28 sm:cursor-default sm:p-2"
                            :class="[
                                selectedDayKey === day.key ? 'ring-2 ring-blue-300 sm:ring-0 dark:ring-blue-500' : '',
                                day.inCurrentMonth ? 'border-gray-200 bg-white dark:border-zinc-700 dark:bg-zinc-900' : 'border-gray-100 bg-gray-50/60 text-gray-400 dark:border-zinc-800 dark:bg-zinc-900/50 dark:text-zinc-400',
                                dragOverDate === day.key ? 'border-blue-400 bg-blue-50 ring-2 ring-blue-300 dark:bg-blue-900/20 dark:ring-blue-500/50' : '',
                            ]"
                            @dragover="onDragOver($event, day.key)"
                            @dragleave="onDragLeave"
                            @drop="onDrop($event, day.key)"
                            @click="selectDay(day.key)"
                        >
                            <div class="flex items-center justify-between sm:mb-1">
                                <span class="text-xs font-semibold dark:text-zinc-100">{{ day.day.getDate() }}</span>
                                <span v-if="day.events.length" class="hidden rounded-full sm:inline bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ day.events.length }}
                                </span>
                            </div>

                            <!-- Móvil: un punto de color por entreno -->
                            <div v-if="day.events.length" class="mt-1.5 flex flex-wrap justify-center gap-0.5 sm:hidden">
                                <span
                                    v-for="event in day.events.slice(0, 3)"
                                    :key="`calendar-dot-${event.id}`"
                                    class="h-1.5 w-1.5 rounded-full"
                                    :class="event.target_scope === 'club' ? 'bg-emerald-500' : event.target_scope === 'grupo' ? 'bg-purple-500' : 'bg-slate-400'"
                                ></span>
                            </div>

                            <div class="hidden space-y-1 sm:block">
                                <button
                                    v-for="event in day.events.slice(0, 3)"
                                    :key="`calendar-event-${event.id}`"
                                    type="button"
                                    draggable="true"
                                    class="block w-full truncate rounded-md px-2 py-1 text-left text-[11px] font-medium transition"
                                    :class="[
                                        draggedEvent?.id === event.id ? 'opacity-50 shadow-lg ring-2 ring-blue-300' : '',
                                        event.target_scope === 'club'
                                            ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200 cursor-grab active:cursor-grabbing dark:bg-emerald-900/30 dark:text-emerald-400 dark:hover:bg-emerald-900/40'
                                            : event.target_scope === 'grupo'
                                                ? 'bg-purple-100 text-purple-700 hover:bg-purple-200 cursor-grab active:cursor-grabbing dark:bg-purple-900/30 dark:text-purple-400 dark:hover:bg-purple-900/40'
                                                : 'bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-grab active:cursor-grabbing dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700'
                                    ]"
                                    @dragstart="onDragStart($event, event)"
                                    @dragend="onDragEnd"
                                    @click="openCalendarEvent(event)"
                                >
                                    {{ event.title }}
                                </button>
                                <p v-if="day.events.length > 3" class="px-1 text-[10px] font-medium text-gray-500 dark:text-zinc-400">
                                    +{{ day.events.length - 3 }} mas
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Móvil: detalle del día seleccionado -->
                    <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:hidden dark:border-zinc-800 dark:bg-zinc-900">
                        <h3 class="mb-2 text-sm font-semibold text-gray-900 dark:text-white">Entrenos del {{ formatDateForDisplay(selectedDayKey) }}</h3>
                        <p v-if="selectedDayEvents.length === 0" class="text-sm text-gray-500 dark:text-zinc-400">No hay entrenamientos este día.</p>
                        <div v-else class="space-y-2">
                            <button
                                v-for="event in selectedDayEvents"
                                :key="`selected-day-event-${event.id}`"
                                type="button"
                                class="flex w-full items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white p-3 text-left dark:border-zinc-700 dark:bg-zinc-800"
                                @click="openCalendarEvent(event)"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ event.title }}</p>
                                    <span
                                        class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="event.target_scope === 'club'
                                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400'
                                            : event.target_scope === 'grupo'
                                                ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400'
                                                : 'bg-slate-100 text-slate-700 dark:bg-zinc-700 dark:text-zinc-300'"
                                    >
                                        {{ scopeLabel(event.target_scope) }}
                                    </span>
                                </div>
                                <span v-if="event.can_edit" class="shrink-0 text-xs font-semibold text-blue-600 dark:text-blue-400">Editar</span>
                            </button>
                        </div>
                        <p class="mt-3 text-[11px] text-gray-500 dark:text-zinc-400">Para mover un entreno a otro día, ábrelo y cambia la fecha.</p>
                    </div>

                    <p v-if="filteredCalendarEvents.length === 0" class="mt-4 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3 text-sm text-gray-600 dark:border-zinc-700 dark:bg-zinc-900/40 dark:text-zinc-400">
                        No hay entrenamientos que coincidan con los filtros seleccionados.
                    </p>
                </div>
            </div>
            <transition name="toast">
                <div v-if="showToast" class="fixed bottom-24 left-4 right-4 z-50 rounded-lg shadow-lg sm:left-auto sm:max-w-sm md:bottom-4" :class="[
                    toastType === 'success'
                        ? 'border border-green-200 bg-green-50 text-green-800 dark:border-green-900/30 dark:bg-green-900/20 dark:text-green-400'
                        : 'border border-red-200 bg-red-50 text-red-800 dark:border-red-900/30 dark:bg-red-900/20 dark:text-red-400'
                ]">
                    <div class="flex items-center gap-3 p-4">
                        <span v-if="toastType === 'success'" class="text-green-600 dark:text-green-400">✓</span>
                        <span v-else class="text-red-600 dark:text-red-400">✕</span>
                        <p class="text-sm font-medium">{{ toastMessage }}</p>
                    </div>
                </div>
            </transition>
        </div>
    </GeneralLayout>
</template>

