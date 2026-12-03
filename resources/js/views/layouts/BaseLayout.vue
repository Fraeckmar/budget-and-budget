<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useTheme } from 'vuetify';
import PeriodPicker from '../../components/PeriodPicker.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const drawer = ref(true);
const theme = useTheme();

const presetThemes = ['ocean', 'forest', 'violet', 'sunset'];
const hexColorPattern = /^#[0-9A-Fa-f]{6}$/;

watch(
    () => user.value?.color_theme,
    (colorTheme) => {
        if (!colorTheme) {
            return;
        }

        if (presetThemes.includes(colorTheme)) {
            theme.change(colorTheme);

            return;
        }

        if (hexColorPattern.test(colorTheme)) {
            theme.themes.value.custom.colors.primary = colorTheme;
            theme.change('custom');
        }
    },
    { immediate: true },
);

const navItems = [
    { title: 'Dashboard', to: '/dashboard', icon: 'mdi-view-dashboard' },
    { title: 'Transactions', to: '/transactions', icon: 'mdi-swap-horizontal' },
    { title: 'Budgets', to: '/budgets', icon: 'mdi-piggy-bank' },
    { title: 'Categories', to: '/categories', icon: 'mdi-shape' },
    { title: 'Forecast', to: '/forecast', icon: 'mdi-chart-timeline-variant' },
    { title: 'Advice', to: '/advice', icon: 'mdi-lightbulb-on' },
    { title: 'Profile', to: '/profile', icon: 'mdi-account-circle' },
];

function navigate(to) {
    router.visit(to);
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <v-app>
        <v-navigation-drawer v-model="drawer" app permanent>
            <v-list-item
                prepend-icon="mdi-wallet"
                title="EFBAS"
                subtitle="Plan Smart. Spend Wise."
                class="px-2 pt-3"
            />

            <v-divider class="mx-3 my-2" />

            <v-list nav density="comfortable">
                <v-list-item
                    v-for="item in navItems"
                    :key="item.to"
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :active="page.url.startsWith(item.to)"
                    @click="navigate(item.to)"
                />
            </v-list>

            <template #append>
                <v-divider class="mx-3 my-2" />
                <v-list nav density="comfortable">
                    <v-list-item
                        :prepend-avatar="`https://ui-avatars.com/api/?name=${encodeURIComponent(user?.name ?? 'U')}&background=1e88e5&color=fff`"
                        :title="user?.name"
                        :subtitle="user?.email"
                    />
                    <v-list-item prepend-icon="mdi-logout" title="Logout" @click="logout" />
                </v-list>
            </template>
        </v-navigation-drawer>

        <v-app-bar app color="primary" density="comfortable">
            <v-app-bar-nav-icon @click="drawer = !drawer" />
            <v-app-bar-title>{{ $page.props.title ?? 'EXPENSE FORECASTING AND BUDGET ALERT SYSTEM' }}</v-app-bar-title>
        </v-app-bar>

        <v-main>
            <v-container fluid class="pa-4">
                <div v-if="page.props.period" class="d-flex justify-end mb-4">
                    <PeriodPicker />
                </div>
                <v-alert
                    v-if="page.props.flash?.success"
                    type="success"
                    variant="tonal"
                    closable
                    class="mb-4"
                >
                    {{ page.props.flash.success }}
                </v-alert>
                <v-alert
                    v-if="page.props.flash?.error"
                    type="error"
                    variant="tonal"
                    closable
                    class="mb-4"
                >
                    {{ page.props.flash.error }}
                </v-alert>

                <slot />
            </v-container>
        </v-main>
    </v-app>
</template>
