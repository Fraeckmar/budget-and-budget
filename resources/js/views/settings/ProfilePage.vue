<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const profileForm = useForm({
    first_name: user.value?.first_name ?? '',
    middle_name: user.value?.middle_name ?? '',
    last_name: user.value?.last_name ?? '',
    age: user.value?.age ?? null,
    sex: user.value?.sex ?? null,
    occupation: user.value?.occupation ?? '',
    email: user.value?.email ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const themeForm = useForm({
    color_theme: user.value?.color_theme ?? '#1e88e5',
});

const presetColors = [
    { title: 'Ocean Blue', value: '#1e88e5' },
    { title: 'Forest Green', value: '#2e7d32' },
    { title: 'Violet', value: '#6a1b9a' },
    { title: 'Sunset Orange', value: '#ef6c00' },
];

const showPassword = ref(false);

function submitProfile() {
    profileForm.put('/profile', {
        preserveScroll: true,
    });
}

function submitPassword() {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}

function submitTheme() {
    themeForm.put('/profile/theme', {
        preserveScroll: true,
    });
}
</script>

<template>
    <BaseLayout>
        <v-row>
            <v-col cols="12" md="6">
                <v-card>
                    <v-card-title>Profile Information</v-card-title>
                    <v-card-text>
                        <v-form @submit.prevent="submitProfile">
                            <v-row>
                                <v-col cols="12" sm="4">
                                    <v-text-field
                                        v-model="profileForm.first_name"
                                        label="First Name"
                                        :error-messages="profileForm.errors.first_name"
                                        required
                                    />
                                </v-col>
                                <v-col cols="12" sm="4">
                                    <v-text-field
                                        v-model="profileForm.middle_name"
                                        label="Middle Name"
                                        :error-messages="profileForm.errors.middle_name"
                                    />
                                </v-col>
                                <v-col cols="12" sm="4">
                                    <v-text-field
                                        v-model="profileForm.last_name"
                                        label="Last Name"
                                        :error-messages="profileForm.errors.last_name"
                                        required
                                    />
                                </v-col>
                            </v-row>

                            <v-row>
                                <v-col cols="12" sm="4">
                                    <v-text-field
                                        v-model.number="profileForm.age"
                                        label="Age"
                                        type="number"
                                        min="1"
                                        max="120"
                                        :error-messages="profileForm.errors.age"
                                    />
                                </v-col>
                                <v-col cols="12" sm="4">
                                    <v-select
                                        v-model="profileForm.sex"
                                        label="Sex"
                                        :items="[
                                            { title: 'Male', value: 'male' },
                                            { title: 'Female', value: 'female' },
                                        ]"
                                        :error-messages="profileForm.errors.sex"
                                    />
                                </v-col>
                                <v-col cols="12" sm="4">
                                    <v-text-field
                                        v-model="profileForm.occupation"
                                        label="Occupation"
                                        :error-messages="profileForm.errors.occupation"
                                    />
                                </v-col>
                            </v-row>

                            <v-text-field
                                v-model="profileForm.email"
                                label="Email"
                                type="email"
                                prepend-inner-icon="mdi-email"
                                :error-messages="profileForm.errors.email"
                                required
                            />

                            <v-btn
                                type="submit"
                                color="primary"
                                :loading="profileForm.processing"
                            >
                                Save Profile
                            </v-btn>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" md="6">
                <v-card>
                    <v-card-title>Change Password</v-card-title>
                    <v-card-text>
                        <v-form @submit.prevent="submitPassword">
                            <v-text-field
                                v-model="passwordForm.current_password"
                                label="Current Password"
                                :type="showPassword ? 'text' : 'password'"
                                prepend-inner-icon="mdi-lock"
                                :error-messages="passwordForm.errors.current_password"
                                autocomplete="current-password"
                                required
                            />

                            <v-text-field
                                v-model="passwordForm.password"
                                label="New Password"
                                :type="showPassword ? 'text' : 'password'"
                                prepend-inner-icon="mdi-lock-plus"
                                :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
                                :error-messages="passwordForm.errors.password"
                                autocomplete="new-password"
                                required
                                @click:append-inner="showPassword = !showPassword"
                            />

                            <v-text-field
                                v-model="passwordForm.password_confirmation"
                                label="Confirm New Password"
                                :type="showPassword ? 'text' : 'password'"
                                prepend-inner-icon="mdi-lock-check"
                                :error-messages="passwordForm.errors.password_confirmation"
                                autocomplete="new-password"
                                required
                            />

                            <v-btn
                                type="submit"
                                color="primary"
                                :loading="passwordForm.processing"
                            >
                                Update Password
                            </v-btn>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12">
                <v-card>
                    <v-card-title>Color Theme</v-card-title>
                    <v-card-text>
                        <v-form @submit.prevent="submitTheme">
                            <div class="d-flex align-center mb-4">
                                <div
                                    class="theme-preview mr-4"
                                    :style="{ backgroundColor: themeForm.color_theme }"
                                />
                                <div>
                                    <div class="text-subtitle-1 font-weight-medium">
                                        {{ themeForm.color_theme }}
                                    </div>
                                    <div class="text-caption text-medium-emphasis">
                                        Pick a color to personalize your app theme.
                                    </div>
                                </div>
                            </div>

                            <v-color-picker
                                v-model="themeForm.color_theme"
                                mode="hex"
                                hide-inputs
                                show-swatches
                                :swatches="presetColors.map((preset) => [preset.value])"
                                class="mb-4"
                            />

                            <div class="d-flex flex-wrap align-center mb-4">
                                <span class="text-subtitle-2 mr-3">Quick presets:</span>
                                <v-btn
                                    v-for="preset in presetColors"
                                    :key="preset.value"
                                    :color="preset.value"
                                    :title="preset.title"
                                    size="small"
                                    variant="flat"
                                    class="mr-2"
                                    @click="themeForm.color_theme = preset.value"
                                >
                                    <v-icon>mdi-circle</v-icon>
                                </v-btn>
                            </div>

                            <div v-if="themeForm.errors.color_theme" class="text-error text-caption mb-2">
                                {{ themeForm.errors.color_theme }}
                            </div>
                            <div>
                                <v-btn
                                    type="submit"
                                    color="primary"
                                    :loading="themeForm.processing"
                                >
                                    Save Theme
                                </v-btn>
                            </div>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </BaseLayout>
</template>

<style scoped>
.theme-preview {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    border: 2px solid rgba(0, 0, 0, 0.12);
    flex-shrink: 0;
}
</style>
