<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    first_name: '',
    middle_name: '',
    last_name: '',
    age: null,
    sex: null,
    occupation: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <v-app>
        <v-main class="d-flex align-center justify-center pa-4" style="background: linear-gradient(135deg, #1e88e5 0%, #7c4dff 100%)">
            <v-card width="560" class="pa-6" elevation="8" rounded="xl">
                <div class="text-center mb-6">
                    <v-icon icon="mdi-wallet" size="56" color="primary" />
                    <h1 class="text-h5 font-weight-bold mt-2">Create Account</h1>
                    <p class="text-body-2 text-medium-emphasis">Start tracking your finances today</p>
                </div>

                <v-form @submit.prevent="submit">
                    <v-row>
                        <v-col cols="12" sm="4">
                            <v-text-field
                                v-model="form.first_name"
                                label="First Name"
                                :error-messages="form.errors.first_name"
                                required
                            />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-text-field
                                v-model="form.middle_name"
                                label="Middle Name"
                                :error-messages="form.errors.middle_name"
                            />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-text-field
                                v-model="form.last_name"
                                label="Last Name"
                                :error-messages="form.errors.last_name"
                                required
                            />
                        </v-col>
                    </v-row>

                    <v-row>
                        <v-col cols="12" sm="4">
                            <v-text-field
                                v-model.number="form.age"
                                label="Age"
                                type="number"
                                min="1"
                                max="120"
                                :error-messages="form.errors.age"
                            />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-select
                                v-model="form.sex"
                                label="Sex"
                                :items="[
                                    { title: 'Male', value: 'male' },
                                    { title: 'Female', value: 'female' },
                                ]"
                                :error-messages="form.errors.sex"
                            />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-text-field
                                v-model="form.occupation"
                                label="Occupation"
                                :error-messages="form.errors.occupation"
                            />
                        </v-col>
                    </v-row>

                    <v-text-field
                        v-model="form.email"
                        label="Email"
                        type="email"
                        prepend-inner-icon="mdi-email"
                        :error-messages="form.errors.email"
                        autocomplete="email"
                        required
                    />

                    <v-row>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.password"
                                label="Password"
                                :type="showPassword ? 'text' : 'password'"
                                prepend-inner-icon="mdi-lock"
                                :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
                                :error-messages="form.errors.password"
                                autocomplete="new-password"
                                required
                                @click:append-inner="showPassword = !showPassword"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.password_confirmation"
                                label="Confirm Password"
                                :type="showPassword ? 'text' : 'password'"
                                prepend-inner-icon="mdi-lock-check"
                                :error-messages="form.errors.password_confirmation"
                                autocomplete="new-password"
                                required
                            />
                        </v-col>
                    </v-row>

                    <v-btn
                        type="submit"
                        color="primary"
                        block
                        size="large"
                        :loading="form.processing"
                        class="mt-2"
                    >
                        Create Account
                    </v-btn>
                </v-form>

                <div class="text-center mt-4">
                    <span class="text-body-2 text-medium-emphasis">Already have an account?</span>
                    <Link href="/login" class="text-primary text-body-2 font-weight-medium text-decoration-none ml-1">
                        Sign In
                    </Link>
                </div>
            </v-card>
        </v-main>
    </v-app>
</template>
