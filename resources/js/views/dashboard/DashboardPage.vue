<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    summary: Object,
    spending_by_category: Array,
    daily_trend: Array,
    budget_status: Array,
    recent_transactions: Array,
    granularity: String,
});

function formatMoney(value) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2,
    }).format(value);
}

const spendingChart = computed(() => ({
    chart: {
        type: 'donut',
        height: 320,
    },
    labels: props.spending_by_category.map((c) => c.category),
    colors: props.spending_by_category.map((c) => c.color),
    series: props.spending_by_category.map((c) => c.amount),
    legend: {
        position: 'bottom',
    },
    dataLabels: {
        enabled: true,
        formatter: (val) => `${val.toFixed(1)}%`,
    },
    tooltip: {
        y: {
            formatter: (val) => formatMoney(val),
        },
    },
}));

const trendChart = computed(() => ({
    chart: {
        type: 'bar',
        height: 320,
        stacked: true,
        toolbar: { show: false },
    },
    series: [
        {
            name: 'Income',
            data: props.daily_trend.map((d) => d.income),
        },
        {
            name: 'Expense',
            data: props.daily_trend.map((d) => d.expense),
        },
    ],
    xaxis: {
        categories: props.daily_trend.map((d) => d.label ?? d.date),
    },
    colors: ['#43a047', '#e53935'],
    legend: {
        position: 'top',
    },
    dataLabels: { enabled: false },
    tooltip: {
        y: {
            formatter: (val) => formatMoney(val),
        },
    },
}));

function progressColor(percentage) {
    if (percentage >= 100) return 'error';
    if (percentage >= 75) return 'warning';
    return 'success';
}

function progressTextColor(percentage) {
    if (percentage >= 100) return 'text-error';
    if (percentage >= 75) return 'text-warning';
    return 'text-success';
}
</script>

<template>
    <BaseLayout>
        <!-- Summary cards -->
        <v-row>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text class="d-flex align-center">
                        <v-avatar color="success" size="48" class="mr-3">
                            <v-icon color="white">mdi-arrow-down</v-icon>
                        </v-avatar>
                        <div>
                            <div class="text-caption text-medium-emphasis">Income ({{ summary.period_label }})</div>
                            <div class="text-h6 font-weight-bold text-success">{{ formatMoney(summary.period_income) }}</div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text class="d-flex align-center">
                        <v-avatar color="error" size="48" class="mr-3">
                            <v-icon color="white">mdi-arrow-up</v-icon>
                        </v-avatar>
                        <div>
                            <div class="text-caption text-medium-emphasis">Expense ({{ summary.period_label }})</div>
                            <div class="text-h6 font-weight-bold text-error">{{ formatMoney(summary.period_expense) }}</div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text class="d-flex align-center">
                        <v-avatar color="primary" size="48" class="mr-3">
                            <v-icon color="white">mdi-wallet</v-icon>
                        </v-avatar>
                        <div>
                            <div class="text-caption text-medium-emphasis">Net ({{ summary.period_label }})</div>
                            <div class="text-h6 font-weight-bold" :class="summary.period_net >= 0 ? 'text-primary' : 'text-error'">
                                {{ formatMoney(summary.period_net) }}
                            </div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text class="d-flex align-center">
                        <v-avatar color="secondary" size="48" class="mr-3">
                            <v-icon color="white">mdi-chart-line</v-icon>
                        </v-avatar>
                        <div>
                            <div class="text-caption text-medium-emphasis">Total Net</div>
                            <div class="text-h6 font-weight-bold" :class="summary.total_net >= 0 ? 'text-secondary' : 'text-error'">
                                {{ formatMoney(summary.total_net) }}
                            </div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Charts -->
        <v-row class="mt-2">
            <v-col cols="12" md="7">
                <v-card>
                    <v-card-title>Income vs Expense ({{ summary.period_label }})</v-card-title>
                    <v-card-text>
                        <apexchart
                            v-if="daily_trend.length"
                            type="bar"
                            height="320"
                            :options="trendChart"
                            :series="trendChart.series"
                        />
                        <v-empty-state v-else icon="mdi-chart-bar" title="No data yet" text="Add transactions to see your daily trend." />
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" md="5">
                <v-card>
                    <v-card-title>Spending by Category</v-card-title>
                    <v-card-text>
                        <apexchart
                            v-if="spending_by_category.length"
                            type="donut"
                            height="320"
                            :options="spendingChart"
                            :series="spendingChart.series"
                        />
                        <v-empty-state v-else icon="mdi-chart-donut" title="No data yet" text="Add expenses to see your spending patterns." />
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Budget status -->
        <v-row class="mt-2">
            <v-col cols="12" md="7">
                <v-card>
                    <v-card-title>Budget Status</v-card-title>
                    <v-card-text>
                        <div v-if="budget_status.length === 0" class="text-center pa-4">
                            <p class="text-body-2 text-medium-emphasis mb-3">No active budgets. Create one to track your spending limits.</p>
                            <v-btn color="primary" @click="router.visit('/budgets')">Go to Budgets</v-btn>
                        </div>
                        <div v-for="budget in budget_status" :key="budget.id" class="mb-4">
                            <div class="d-flex justify-space-between align-center mb-1">
                                <span class="font-weight-medium">{{ budget.name }}</span>
                                <span class="text-body-2" :class="progressTextColor(budget.usage_percentage)">
                                    {{ formatMoney(budget.spent) }} / {{ formatMoney(budget.allocated) }} ({{ budget.usage_percentage }}%)
                                </span>
                            </div>
                            <v-progress-linear
                                :model-value="Math.min(budget.usage_percentage, 100)"
                                :color="progressColor(budget.usage_percentage)"
                                height="10"
                                rounded
                            />
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" md="5">
                <v-card>
                    <v-card-title>Recent Transactions</v-card-title>
                    <v-card-text>
                        <v-list v-if="recent_transactions.length" density="compact">
                            <v-list-item
                                v-for="t in recent_transactions"
                                :key="t.id"
                                :prepend-avatar="`https://ui-avatars.com/api/?name=${encodeURIComponent(t.category?.name ?? '?')}&background=${(t.category?.color ?? '78909c').replace('#', '')}&color=fff`"
                                :title="t.description || t.category?.name || 'Transaction'"
                                :subtitle="`${t.transaction_date} · ${t.category?.name ?? 'Uncategorized'}`"
                            >
                                <template #append>
                                    <span :class="t.type === 'income' ? 'text-success' : 'text-error'" class="font-weight-medium">
                                        {{ t.type === 'income' ? '+' : '-' }}{{ formatMoney(t.amount) }}
                                    </span>
                                </template>
                            </v-list-item>
                        </v-list>
                        <v-empty-state v-else icon="mdi-receipt" title="No transactions yet" text="Add your first transaction to get started." />
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </BaseLayout>
</template>
