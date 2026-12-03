<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <v-app>
        <v-main class="d-flex align-center justify-center" style="background: linear-gradient(135deg, #1e88e5 0%, #7c4dff 100%)">
            <v-card width="420" class="pa-6" elevation="8" rounded="xl">
                <div class="text-center mb-6">
                    <v-icon icon="mdi-wallet" size="56" color="primary" />
                    <h1 class="text-h5 font-weight-bold mt-2">EFBAS</h1>
                    <p class="text-body-2 text-medium-emphasis">Plan Smart. Spend Wise.</p>
                    <p class="text-body-2 text-medium-emphasis">Sign in to your account</p>
                </div>

                <v-form @submit.prevent="submit">
                    <v-text-field
                        v-model="form.email"
                        label="Email"
                        type="email"
                        prepend-inner-icon="mdi-email"
                        :error-messages="form.errors.email"
                        autocomplete="email"
                        required
                    />

                    <v-text-field
                        v-model="form.password"
                        label="Password"
                        :type="showPassword ? 'text' : 'password'"
                        prepend-inner-icon="mdi-lock"
                        :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
                        :error-messages="form.errors.password"
                        autocomplete="current-password"
                        required
                        @click:append-inner="showPassword = !showPassword"
                    />

                    <v-checkbox v-model="form.remember" label="Remember me" density="compact" />

                    <v-btn
                        type="submit"
                        color="primary"
                        block
                        size="large"
                        :loading="form.processing"
                        class="mt-2"
                    >
                        Sign In
                    </v-btn>
                </v-form>

                <div class="text-center mt-4">
                    <span class="text-body-2 text-medium-emphasis">Don't have an account?</span>
                    <Link href="/register" class="text-primary text-body-2 font-weight-medium text-decoration-none ml-1">
                        Register
                    </Link>
                </div>
            </v-card>
        </v-main>
    </v-app>
</template>
