<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const period = computed(() => page.props.period);
const sync = computed(() => page.props.period_sync ?? true);
const currentPage = computed(() => page.props.period_page ?? 'dashboard');

function toDateString(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function navigateView(view) {
    if (!period.value) return;
    updatePeriod(view, period.value);
}

function step(direction) {
    if (!period.value) return;
    const { view, year, month, week_start } = period.value;

    let nextYear = year;
    let nextMonth = month;
    let nextWeekStart = week_start;

    if (view === 'yearly') {
        nextYear += direction;
    } else if (view === 'monthly') {
        nextMonth += direction;
        if (nextMonth < 1) {
            nextMonth = 12;
            nextYear -= 1;
        } else if (nextMonth > 12) {
            nextMonth = 1;
            nextYear += 1;
        }
    } else {
        nextWeekStart = toDateString(
            new Date(new Date(`${week_start}T00:00:00`).getTime() + direction * 7 * 24 * 60 * 60 * 1000),
        );
    }

    updatePeriod(view, { year: nextYear, month: nextMonth, week_start: nextWeekStart });
}

function goToCurrent() {
    const now = new Date();
    updatePeriod(period.value.view, {
        year: now.getFullYear(),
        month: now.getMonth() + 1,
        week_start: toDateString(new Date(now.getFullYear(), now.getMonth(), now.getDate() - ((now.getDay() + 6) % 7))),
    });
}

function toggleSync() {
    if (!period.value) return;
    router.post('/period', {
        view: period.value.view,
        year: period.value.year,
        month: period.value.month,
        week_start: period.value.week_start,
        page: currentPage.value,
        sync: !sync.value,
    }, {
        preserveScroll: true,
        preserveState: true,
    });
}

function updatePeriod(view, sel) {
    router.post('/period', {
        view,
        year: sel.year ?? new Date().getFullYear(),
        month: sel.month ?? new Date().getMonth() + 1,
        week_start: sel.week_start,
        page: currentPage.value,
    }, {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <div v-if="period" class="period-picker d-flex align-center ga-2 flex-wrap">
        <v-btn-toggle
            v-model="period.view"
            density="compact"
            color="primary"
            variant="tonal"
            mandatory
            rounded="lg"
            class="period-toggle"
        >
            <v-btn value="yearly" @click="navigateView('yearly')">Yearly</v-btn>
            <v-btn value="monthly" @click="navigateView('monthly')">Monthly</v-btn>
            <v-btn value="weekly" @click="navigateView('weekly')">Weekly</v-btn>
        </v-btn-toggle>

        <div class="d-flex align-center period-nav">
            <v-btn icon="mdi-chevron-left" density="compact" variant="text" @click="step(-1)" />
            <span class="mx-1 text-body-2 font-weight-medium text-truncate period-label">
                {{ period.label }}
            </span>
            <v-btn icon="mdi-chevron-right" density="compact" variant="text" @click="step(1)" />
        </div>

        <v-btn density="compact" variant="tonal" rounded="lg" @click="goToCurrent">
            Today
        </v-btn>

        <v-tooltip :text="sync ? 'Period synced across all pages — click to edit this page only' : 'This page has its own period — click to sync all pages'">
            <template #activator="{ props: tooltipProps }">
                <v-btn
                    v-bind="tooltipProps"
                    :icon="sync ? 'mdi-link-variant' : 'mdi-link-variant-off'"
                    :color="sync ? 'primary' : 'grey'"
                    density="compact"
                    variant="tonal"
                    rounded="lg"
                    @click="toggleSync"
                />
            </template>
        </v-tooltip>
    </div>
</template>

<style scoped>
.period-picker {
    background: rgb(var(--v-theme-surface));
    border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    border-radius: 12px;
    padding: 4px 8px;
}

.period-toggle :deep(.v-btn) {
    font-size: 0.75rem;
    text-transform: none;
    letter-spacing: 0;
}

.period-label {
    min-width: 130px;
    text-align: center;
    color: rgb(var(--v-theme-on-surface));
}

.period-nav :deep(.v-btn) {
    color: rgb(var(--v-theme-on-surface));
}
</style>