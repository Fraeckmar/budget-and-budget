<script setup>
import { computed } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    current: Object,
    projection: Object,
    comparison: Object,
    budget_projections: Array,
    projection_curve: Array,
});

function formatMoney(value) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2,
    }).format(value);
}

const forecastChart = computed(() => ({
    chart: {
        type: 'line',
        height: 340,
        toolbar: { show: false },
    },
    series: [
        {
            name: 'Cumulative Income',
            data: props.projection_curve.map((d) => d.income),
        },
        {
            name: 'Cumulative Expense',
            data: props.projection_curve.map((d) => d.expense),
        },
    ],
    xaxis: {
        categories: props.projection_curve.map((d) => d.date),
    },
    colors: ['#43a047', '#e53935', '#1e88e5'],
    stroke: {
        curve: 'smooth',
        width: 3,
    },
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

function changeColor(value) {
    if (value === null) return 'text-medium-emphasis';
    return value >= 0 ? 'text-success' : 'text-error';
}

function changeLabel(value) {
    if (value === null) return 'N/A';
    return `${value >= 0 ? '+' : ''}${value}%`;
}

const viewLabel = computed(() => {
    const view = props.current?.view;
    if (view === 'yearly') return 'Avg Yearly';
    if (view === 'weekly') return 'Avg Weekly';
    return 'Avg Monthly';
});
</script>

<template>
    <BaseLayout>
        <!-- Current stats -->
        <v-row>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">{{ viewLabel }} Income</div>
                        <div class="text-h6 font-weight-bold text-success">{{ formatMoney(current.avg_daily_income) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">{{ viewLabel }} Expense</div>
                        <div class="text-h6 font-weight-bold text-error">{{ formatMoney(current.avg_daily_expense) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Projected Income ({{ current.period_label }})</div>
                        <div class="text-h6 font-weight-bold text-success">{{ formatMoney(projection.projected_income) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Projected Expense ({{ current.period_label }})</div>
                        <div class="text-h6 font-weight-bold text-error">{{ formatMoney(projection.projected_expense) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Projection summary -->
        <v-row class="mt-2">
            <v-col cols="12" md="8">
                <v-card>
                    <v-card-title>Projected End-of-Period Balance</v-card-title>
                    <v-card-text>
                        <div class="d-flex align-center mb-4">
                            <v-icon icon="mdi-chart-line" size="40" :color="projection.projected_net >= 0 ? 'success' : 'error'" class="mr-3" />
                            <div>
                                <div class="text-h4 font-weight-bold" :class="projection.projected_net >= 0 ? 'text-success' : 'text-error'">
                                    {{ formatMoney(projection.projected_net) }}
                                </div>
                                <div class="text-caption text-medium-emphasis">
                                    Based on {{ current.days_elapsed }} day(s) of data, {{ current.days_remaining }} day(s) remaining
                                </div>
                            </div>
                        </div>

                        <v-alert
                            v-if="projection.projected_net < 0"
                            type="warning"
                            variant="tonal"
                            class="mb-3"
                        >
                            You're projected to overspend this {{ current.view }} by {{ formatMoney(Math.abs(projection.projected_net)) }}.
                            Consider reducing discretionary spending.
                        </v-alert>
                        <v-alert
                            v-else
                            type="success"
                            variant="tonal"
                            class="mb-3"
                        >
                            You're on track to save {{ formatMoney(projection.projected_net) }} this {{ current.view }}. Great job!
                        </v-alert>

                        <div class="d-flex justify-space-between text-body-2">
                            <span class="text-medium-emphasis">Projection based on {{ current.days_elapsed }} of {{ current.days_in_period }} days:</span>
                            <span class="font-weight-medium">{{ Math.round(projection.elapsed_fraction * 100) }}% of period elapsed</span>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" md="4">
                <v-card>
                    <v-card-title>vs Previous Period ({{ comparison.previous_label }})</v-card-title>
                    <v-card-text>
                        <div class="d-flex justify-space-between align-center mb-3">
                            <span class="text-body-2 text-medium-emphasis">Income</span>
                            <div class="text-right">
                                <div class="font-weight-medium">{{ formatMoney(comparison.previous_income) }} → {{ formatMoney(current.income) }}</div>
                                <div class="text-caption" :class="changeColor(comparison.income_change_percentage)">
                                    {{ changeLabel(comparison.income_change_percentage) }}
                                </div>
                            </div>
                        </div>
                        <v-divider class="mb-3" />
                        <div class="d-flex justify-space-between align-center">
                            <span class="text-body-2 text-medium-emphasis">Expense</span>
                            <div class="text-right">
                                <div class="font-weight-medium">{{ formatMoney(comparison.previous_expense) }} → {{ formatMoney(current.expense) }}</div>
                                <div class="text-caption" :class="changeColor(comparison.expense_change_percentage)">
                                    {{ changeLabel(comparison.expense_change_percentage) }}
                                </div>
                            </div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Forecast chart -->
        <v-row class="mt-2">
            <v-col cols="12">
                <v-card>
                    <v-card-title>Projection Curve — {{ current.period_label }}</v-card-title>
                    <v-card-text>
                        <apexchart
                            v-if="projection_curve.length"
                            type="line"
                            height="340"
                            :options="forecastChart"
                            :series="forecastChart.series"
                        />
                        <v-empty-state v-else icon="mdi-chart-line" title="No forecast available" text="Add transactions to generate a forecast." />
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Budget projections -->
        <v-row class="mt-2">
            <v-col cols="12">
                <v-card>
                    <v-card-title>Budget Projections</v-card-title>
                    <v-card-text>
                        <div v-if="budget_projections.length === 0" class="text-center pa-4">
                            <p class="text-body-2 text-medium-emphasis">No active budgets to project.</p>
                        </div>
                        <div v-for="budget in budget_projections" :key="budget.id" class="mb-4">
                            <div class="d-flex justify-space-between align-center mb-1">
                                <span class="font-weight-medium">{{ budget.name }}</span>
                                <v-chip
                                    size="small"
                                    :color="budget.at_risk ? 'error' : 'success'"
                                    variant="tonal"
                                >
                                    {{ budget.at_risk ? 'At Risk' : 'On Track' }}
                                </v-chip>
                            </div>
                            <div class="d-flex justify-space-between text-body-2 text-medium-emphasis mb-1">
                                <span>Spent: {{ formatMoney(budget.spent) }}</span>
                                <span>Projected: {{ formatMoney(budget.projected) }} ({{ budget.projected_percentage }}%)</span>
                            </div>
                            <v-progress-linear
                                :model-value="Math.min(budget.projected_percentage, 100)"
                                :color="budget.at_risk ? 'error' : 'success'"
                                height="8"
                                rounded
                            />
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </BaseLayout>
</template>
