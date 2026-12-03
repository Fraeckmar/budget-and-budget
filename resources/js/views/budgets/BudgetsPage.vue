<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    budgets: Array,
    expense_categories: Array,
    view: String,
});

const page = usePage();
const period = computed(() => page.props.period);

const dialog = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    category_id: null,
    period_type: 'monthly',
    amount: null,
    alert_threshold_percentage: 75,
    start_date: new Date().toISOString().slice(0, 10),
    end_date: null,
    is_active: true,
});

const periodTypes = [
    { title: 'Daily', value: 'daily' },
    { title: 'Weekly', value: 'weekly' },
    { title: 'Monthly', value: 'monthly' },
    { title: 'Yearly', value: 'yearly' },
];

const periodLabels = {
    daily: 'Daily',
    weekly: 'Weekly',
    monthly: 'Monthly',
    yearly: 'Yearly',
};

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.start_date = new Date().toISOString().slice(0, 10);
    dialog.value = true;
}

function openEdit(budget) {
    editing.value = budget;
    form.clearErrors();
    form.name = budget.name;
        form.category_id = budget.category_id;
    form.period_type = budget.period_type;
    form.amount = budget.amount;
    form.alert_threshold_percentage = budget.alert_threshold_percentage;
    form.start_date = budget.start_date;
    form.end_date = budget.end_date;
    form.is_active = budget.is_active;
    dialog.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/budgets/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                dialog.value = false;
            },
        });
    } else {
        form.post('/budgets', {
            preserveScroll: true,
            onSuccess: () => {
                dialog.value = false;
            },
        });
    }
}

function remove(budget) {
    if (confirm(`Delete budget "${budget.name}"?`)) {
        useForm().delete(`/budgets/${budget.id}`, { preserveScroll: true });
    }
}

function toggleActive(budget) {
    useForm({
        name: budget.name,
            category_id: budget.category_id,
        period_type: budget.period_type,
        amount: budget.amount,
        alert_threshold_percentage: budget.alert_threshold_percentage,
        start_date: budget.start_date,
        end_date: budget.end_date,
        is_active: !budget.is_active,
    }).put(`/budgets/${budget.id}`, { preserveScroll: true });
}

function formatMoney(value) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(value);
}

function progressColor(percentage) {
    if (percentage >= 100) return 'error';
    if (percentage >= 75) return 'warning';
    return 'success';
}
</script>

<template>
    <BaseLayout>
        <v-row class="mb-4">
            <v-col cols="12" class="d-flex justify-end align-center ga-2">
                <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate">
                    Add Budget
                </v-btn>
            </v-col>
        </v-row>

        <v-row v-if="budgets.length === 0">
            <v-col cols="12">
                <v-card class="text-center pa-8">
                    <v-icon icon="mdi-piggy-bank" size="64" color="grey-lighten-1" />
                    <h3 class="text-h6 mt-4">No budgets yet</h3>
                    <p class="text-body-2 text-medium-emphasis">Create your first budget to start tracking your spending.</p>
                    <v-btn color="primary" class="mt-2" @click="openCreate">Create Budget</v-btn>
                </v-card>
            </v-col>
        </v-row>

        <v-row v-else>
            <v-col v-for="budget in budgets" :key="budget.id" cols="12" md="6" lg="4">
                <v-card :class="budget.is_active ? '' : 'opacity-50'">
                    <v-card-title class="d-flex align-center justify-space-between">
                        <span>{{ budget.name }}</span>
                        <v-chip size="small" :color="budget.is_active ? 'success' : 'grey'">
                            {{ budget.is_active ? 'Active' : 'Inactive' }}
                        </v-chip>
                    </v-card-title>
                    <v-card-text>
                        <div class="d-flex justify-space-between align-center mb-2">
                            <span class="text-body-2 text-medium-emphasis">{{ periodLabels[budget.period_type] }} Budget</span>
                            <span class="text-h6 font-weight-bold">{{ formatMoney(budget.amount) }}</span>
                        </div>
                        <div class="text-caption text-medium-emphasis mb-2">
                                                    {{ budget.category?.name ?? 'Uncategorized' }}
                                                </div>
                                                <div class="text-caption text-medium-emphasis mb-2">
                            Allocated for {{ period?.label }}: <strong>{{ formatMoney(budget.allocated) }}</strong>
                        </div>

                        <div class="d-flex justify-space-between align-center mb-1">
                            <span class="text-body-2">Spent: {{ formatMoney(budget.spent) }}</span>
                            <span class="text-body-2 font-weight-medium" :class="progressColor(budget.usage_percentage) === 'error' ? 'text-error' : progressColor(budget.usage_percentage) === 'warning' ? 'text-warning' : 'text-success'">
                                {{ budget.usage_percentage }}%
                            </span>
                        </div>
                        <v-progress-linear
                            :model-value="Math.min(budget.usage_percentage, 100)"
                            :color="progressColor(budget.usage_percentage)"
                            height="8"
                            rounded
                        />

                        <div class="d-flex justify-space-between mt-3 text-caption text-medium-emphasis">
                            <span>{{ budget.period_start }} → {{ budget.period_end }}</span>
                            <span>Alert at {{ budget.alert_threshold_percentage }}%</span>
                        </div>
                    </v-card-text>
                    <v-card-actions>
                        <v-btn size="small" variant="text" prepend-icon="mdi-pencil" @click="openEdit(budget)">
                            Edit
                        </v-btn>
                        <v-btn size="small" variant="text" prepend-icon="mdi-power" @click="toggleActive(budget)">
                            {{ budget.is_active ? 'Deactivate' : 'Activate' }}
                        </v-btn>
                        <v-spacer />
                        <v-btn size="small" variant="text" color="error" prepend-icon="mdi-delete" @click="remove(budget)">
                            Delete
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-col>
        </v-row>

        <v-dialog v-model="dialog" max-width="520">
            <v-card>
                <v-card-title>{{ editing ? 'Edit Budget' : 'Add Budget' }}</v-card-title>
                <v-card-text>
                    <v-form @submit.prevent="submit">
                        <v-text-field
                            v-model="form.name"
                            label="Budget Name"
                            :error-messages="form.errors.name"
                            required
                        />

                        <v-select
                                                    v-model="form.category_id"
                                                    label="Category"
                                                    :items="expense_categories.map((c) => ({ title: c.name, value: c.id }))"
                                                    item-title="title"
                                                    item-value="value"
                                                    :error-messages="form.errors.category_id"
                                                    required
                                                />

                                                                        <v-select
                            v-model="form.period_type"
                            label="Budget Period"
                            :items="periodTypes"
                            :error-messages="form.errors.period_type"
                            required
                        />

                        <v-text-field
                            v-model.number="form.amount"
                            label="Budget Amount (₱)"
                            type="number"
                            step="0.01"
                            min="0.01"
                            prepend-inner-icon="mdi-currency-php"
                            :error-messages="form.errors.amount"
                            required
                        />

                        <v-slider
                            v-model="form.alert_threshold_percentage"
                            label="Alert Threshold"
                            min="1"
                            max="100"
                            step="1"
                            thumb-label="always"
                            :error-messages="form.errors.alert_threshold_percentage"
                        />

                        <v-row>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.start_date"
                                    label="Start Date"
                                    type="date"
                                    :error-messages="form.errors.start_date"
                                    required
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.end_date"
                                    label="End Date (optional)"
                                    type="date"
                                    :error-messages="form.errors.end_date"
                                />
                            </v-col>
                        </v-row>

                        <v-switch v-model="form.is_active" label="Active" color="success" />
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialog = false">Cancel</v-btn>
                    <v-btn color="primary" :loading="form.processing" @click="submit">
                        {{ editing ? 'Save Changes' : 'Create Budget' }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </BaseLayout>
</template>
