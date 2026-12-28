<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const confirmationInput = ref(null);

// Las cuentas creadas con Google no tienen contraseña conocida: confirman con su correo.
const user = computed(() => usePage().props.auth.user);
const hasPassword = computed(() => user.value?.has_password !== false);

const form = useForm({
    password: '',
    email: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => confirmationInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => confirmationInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-zinc-100">
                Eliminar cuenta
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-zinc-300">
                Cuando elimines tu cuenta, todos tus datos y recursos se borrarán de forma permanente.
                Antes de continuar, descarga cualquier información que quieras conservar.
            </p>
        </header>

        <DangerButton @click="confirmUserDeletion">Eliminar cuenta</DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-4 sm:p-6">
                <h2
                    class="text-lg font-medium text-gray-900 dark:text-zinc-100"
                >
                    ¿Seguro que deseas eliminar tu cuenta?
                </h2>

                <p class="mt-1 text-sm text-gray-600 dark:text-zinc-300">
                    Esta acción es irreversible.
                    <template v-if="hasPassword">Introduce tu contraseña para confirmar la eliminación permanente.</template>
                    <template v-else>Escribe tu correo, <strong class="break-all">{{ user.email }}</strong>, para confirmar la eliminación permanente.</template>
                </p>

                <div v-if="hasPassword" class="mt-6">
                    <InputLabel
                        for="password"
                        value="Contraseña"
                        class="sr-only"
                    />

                    <TextInput
                        id="password"
                        ref="confirmationInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-3/4"
                        placeholder="Contraseña"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div v-else class="mt-6">
                    <InputLabel
                        for="delete_account_email"
                        value="Correo electrónico"
                        class="sr-only"
                    />

                    <TextInput
                        id="delete_account_email"
                        ref="confirmationInput"
                        v-model="form.email"
                        type="email"
                        autocomplete="off"
                        class="mt-1 block w-3/4"
                        placeholder="Correo electrónico"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.email" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="closeModal">
                        Cancelar
                    </SecondaryButton>

                    <DangerButton
                        class="ms-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Eliminar cuenta
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
