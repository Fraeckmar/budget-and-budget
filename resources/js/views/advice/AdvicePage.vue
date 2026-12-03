<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    summary: Object,
    rule_502020: Object,
    budget_adherence: Array,
    top_categories: Array,
    advice: Array,
});

function formatMoney(value) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2,
    }).format(value);
}

const ruleChart = computed(() => ({
    chart: {
        type: 'radialBar',
        height: 300,
    },
    plotOptions: {
        radialBar: {
            hollow: { size: '30%' },
            track: { background: '#e0e0e0' },
            dataLabels: {
                name: { fontSize: '14px' },
                value: { fontSize: '18px', formatter: (val) => `${val}%` },
            },
        },
    },
    labels: ['Needs', 'Wants', 'Savings'],
    colors: ['#1e88e5', '#fb8c00', '#43a047'],
    series: [
        Math.min(props.rule_502020.needs.percentage, 100),
        Math.min(props.rule_502020.wants.percentage, 100),
        Math.min(props.summary.savings_rate, 100),
    ],
}));

const adviceIcon = {
    success: 'mdi-check-circle',
    warning: 'mdi-alert',
    danger: 'mdi-alert-octagon',
};

const adviceColor = {
    success: 'success',
    warning: 'warning',
    danger: 'error',
};

function adherenceColor(status) {
    return {
        on_track: 'success',
        warning: 'warning',
        exceeded: 'error',
    }[status];
}

function adherenceLabel(status) {
    return {
        on_track: 'On Track',
        warning: 'Nearing Limit',
        exceeded: 'Exceeded',
    }[status];
}
</script>

<template>
    <BaseLayout>
        <!-- Summary -->
        <v-row>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Income ({{ summary.period_label }})</div>
                        <div class="text-h6 font-weight-bold text-success">{{ formatMoney(summary.income) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Expense ({{ summary.period_label }})</div>
                        <div class="text-h6 font-weight-bold text-error">{{ formatMoney(summary.expense) }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Net Savings</div>
                        <div class="text-h6 font-weight-bold" :class="summary.net >= 0 ? 'text-primary' : 'text-error'">
                            {{ formatMoney(summary.net) }}
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card>
                    <v-card-text>
                        <div class="text-caption text-medium-emphasis">Savings Rate</div>
                        <div class="text-h6 font-weight-bold" :class="summary.savings_rate >= 20 ? 'text-success' : 'text-warning'">
                            {{ summary.savings_rate }}%
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- 50/30/20 rule -->
        <v-row class="mt-2">
            <v-col cols="12" md="5">
                <v-card>
                    <v-card-title>50/30/20 Rule Check</v-card-title>
                    <v-card-text>
                        <apexchart type="radialBar" height="300" :options="ruleChart" :series="ruleChart.series" />
                        <div class="d-flex justify-space-between text-body-2 mt-2">
                            <span class="text-medium-emphasis">Needs (target 50%):</span>
                            <span class="font-weight-medium">{{ rule_502020.needs.percentage }}%</span>
                        </div>
                        <div class="d-flex justify-space-between text-body-2 mt-1">
                            <span class="text-medium-emphasis">Wants (target 30%):</span>
                            <span class="font-weight-medium">{{ rule_502020.wants.percentage }}%</span>
                        </div>
                        <div class="d-flex justify-space-between text-body-2 mt-1">
                            <span class="text-medium-emphasis">Savings (target 20%):</span>
                            <span class="font-weight-medium">{{ summary.savings_rate }}%</span>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" md="7">
                <v-card>
                    <v-card-title>Budget Adherence</v-card-title>
                    <v-card-text>
                        <div v-if="budget_adherence.length === 0" class="text-center pa-4">
                            <p class="text-body-2 text-medium-emphasis">No active budgets. Create budgets to track adherence.</p>
                            <v-btn color="primary" @click="router.visit('/budgets')">Go to Budgets</v-btn>
                        </div>
                        <div v-for="budget in budget_adherence" :key="budget.name" class="mb-4">
                            <div class="d-flex justify-space-between align-center mb-1">
                                <span class="font-weight-medium">{{ budget.name }}</span>
                                <v-chip size="small" :color="adherenceColor(budget.status)" variant="tonal">
                                    {{ adherenceLabel(budget.status) }}
                                </v-chip>
                            </div>
                            <v-progress-linear
                                :model-value="Math.min(budget.usage_percentage, 100)"
                                :color="adherenceColor(budget.status)"
                                height="8"
                                rounded
                            />
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Advice list -->
        <v-row class="mt-2">
            <v-col cols="12" md="7">
                <v-card>
                    <v-card-title>Personalized Advice</v-card-title>
                    <v-card-text>
                        <v-list v-if="advice.length">
                            <v-list-item v-for="(item, index) in advice" :key="index" class="mb-2">
                                <template #prepend>
                                    <v-icon :icon="adviceIcon[item.type]" :color="adviceColor[item.type]" size="32" class="mr-3" />
                                </template>
                                <v-list-item-title class="font-weight-medium">{{ item.title }}</v-list-item-title>
                                <v-list-item-subtitle>{{ item.message }}</v-list-item-subtitle>
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>
            </v-col>
            <v-col cols="12" md="5">
                <v-card>
                    <v-card-title>Top Spending Categories</v-card-title>
                    <v-card-text>
                        <v-list v-if="top_categories.length" density="compact">
                            <v-list-item v-for="(cat, index) in top_categories" :key="cat.name">
                                <template #prepend>
                                    <v-avatar color="primary" size="28" class="mr-3">
                                        <span class="text-white text-caption font-weight-bold">{{ index + 1 }}</span>
                                    </v-avatar>
                                </template>
                                <v-list-item-title>{{ cat.name }}</v-list-item-title>
                                <template #append>
                                    <span class="font-weight-medium">{{ formatMoney(cat.amount) }}</span>
                                </template>
                            </v-list-item>
                        </v-list>
                        <v-empty-state v-else icon="mdi-chart-pie" title="No data yet" text="Add expenses to see your top spending categories." />
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </BaseLayout>
</template>
