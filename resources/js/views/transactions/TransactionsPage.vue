<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    transactions: Object,
    categories: Array,
    filters: Object,
});

const dialog = ref(false);
const editing = ref(null);

const form = useForm({
    type: 'expense',
    amount: null,
    category_id: null,
    description: '',
    transaction_date: new Date().toISOString().slice(0, 10),
});

const expenseCategories = computed(() => props.categories.filter((c) => c.type === 'expense'));
const incomeCategories = computed(() => props.categories.filter((c) => c.type === 'income'));

const filteredCategories = computed(() =>
    form.type === 'income' ? incomeCategories.value : expenseCategories.value,
);

function formatDate(value) {
    if (!value) return '';
    return String(value).slice(0, 10);
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.transaction_date = new Date().toISOString().slice(0, 10);
    dialog.value = true;
}

function openEdit(transaction) {
    editing.value = transaction;
    form.clearErrors();
    form.type = transaction.type;
    form.amount = transaction.amount;
    form.category_id = transaction.category_id;
    form.description = transaction.description ?? '';
    form.transaction_date = transaction.transaction_date;
    dialog.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`/transactions/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                dialog.value = false;
            },
        });
    } else {
        form.post('/transactions', {
            preserveScroll: true,
            onSuccess: () => {
                dialog.value = false;
            },
        });
    }
}

function remove(transaction) {
    if (confirm(`Delete transaction "${transaction.description || transaction.category?.name}"?`)) {
        useForm().delete(`/transactions/${transaction.id}`, { preserveScroll: true });
    }
}

function formatMoney(value) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(value);
}
</script>

<template>
    <BaseLayout>
        <v-row class="mb-4">
            <v-col cols="12" sm="6" md="3">
                <v-text-field
                    v-model="filters.search"
                    label="Search"
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    hide-details
                    @keyup.enter="$inertia.get('/transactions', filters, { preserveState: true })"
                />
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-select
                    v-model="filters.type"
                    label="Type"
                    :items="[
                        { title: 'All Types', value: '' },
                        { title: 'Income', value: 'income' },
                        { title: 'Expense', value: 'expense' },
                    ]"
                    density="compact"
                    hide-details
                    @update:model-value="$inertia.get('/transactions', filters, { preserveState: true })"
                />
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-select
                    v-model="filters.category_id"
                    label="Category"
                    :items="[{ title: 'All Categories', value: '' }, ...categories.map((c) => ({ title: c.name, value: c.id }))]"
                    density="compact"
                    hide-details
                    @update:model-value="$inertia.get('/transactions', filters, { preserveState: true })"
                />
            </v-col>
            <v-col cols="12" sm="6" md="3" class="d-flex align-center justify-end">
                <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate">
                    Add Transaction
                </v-btn>
            </v-col>
        </v-row>

        <v-row class="mb-4">
            <v-col cols="12" sm="6" md="3">
                <v-text-field
                    v-model="filters.from"
                    label="From"
                    type="date"
                    density="compact"
                    hide-details
                    @update:model-value="$inertia.get('/transactions', filters, { preserveState: true })"
                />
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-text-field
                    v-model="filters.to"
                    label="To"
                    type="date"
                    density="compact"
                    hide-details
                    @update:model-value="$inertia.get('/transactions', filters, { preserveState: true })"
                />
            </v-col>
        </v-row>

        <v-card>
            <v-data-table
                :headers="[
                    { title: 'Date', key: 'transaction_date', sortable: true },
                    { title: 'Type', key: 'type', sortable: true },
                    { title: 'Category', key: 'category.name', sortable: false },
                    { title: 'Description', key: 'description', sortable: false },
                    { title: 'Amount', key: 'amount', sortable: true },
                    { title: 'Actions', key: 'actions', sortable: false },
                ]"
                :items="transactions.data"
                :items-per-page="15"
                :server-items-length="transactions.total"
                :loading="false"
            >
                <template #item.transaction_date="{ item }">
                    {{ formatDate(item.transaction_date) }}
                </template>
                <template #item.type="{ item }">
                    <v-chip :color="item.type === 'income' ? 'success' : 'error'" size="small">
                        {{ item.type }}
                    </v-chip>
                </template>
                <template #item.category.name="{ item }">
                    <v-chip size="small" variant="tonal" :color="item.category?.color">
                        {{ item.category?.name }}
                    </v-chip>
                </template>
                <template #item.amount="{ item }">
                    <span :class="item.type === 'income' ? 'text-success' : 'text-error'">
                        {{ item.type === 'income' ? '+' : '-' }}{{ formatMoney(item.amount) }}
                    </span>
                </template>
                <template #item.actions="{ item }">
                    <v-btn icon="mdi-pencil" size="small" variant="text" @click="openEdit(item)" />
                    <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="remove(item)" />
                </template>
            </v-data-table>

            <v-pagination
                v-if="transactions.last_page > 1"
                v-model="transactions.current_page"
                :length="transactions.last_page"
                class="pa-4"
                @update:model-value="$inertia.get('/transactions', { ...filters, page: $event }, { preserveState: true })"
            />
        </v-card>

        <v-dialog v-model="dialog" max-width="520">
            <v-card>
                <v-card-title>{{ editing ? 'Edit Transaction' : 'Add Transaction' }}</v-card-title>
                <v-card-text>
                    <v-form @submit.prevent="submit">
                        <v-radio-group v-model="form.type" inline class="mb-2">
                            <v-radio label="Expense" value="expense" color="error" />
                            <v-radio label="Income" value="income" color="success" />
                        </v-radio-group>

                        <v-text-field
                            v-model.number="form.amount"
                            label="Amount (₱)"
                            type="number"
                            step="0.01"
                            min="0.01"
                            prepend-inner-icon="mdi-currency-php"
                            :error-messages="form.errors.amount"
                            required
                        />

                        <v-select
                            v-model="form.category_id"
                            label="Category"
                            :items="filteredCategories.map((c) => ({ title: c.name, value: c.id }))"
                            :error-messages="form.errors.category_id"
                            required
                        />

                        <v-text-field
                            v-model="form.description"
                            label="Description"
                            :error-messages="form.errors.description"
                        />

                        <v-text-field
                            v-model="form.transaction_date"
                            label="Date"
                            type="date"
                            :error-messages="form.errors.transaction_date"
                            required
                        />
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialog = false">Cancel</v-btn>
                    <v-btn color="primary" :loading="form.processing" @click="submit">
                        {{ editing ? 'Save Changes' : 'Add Transaction' }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </BaseLayout>
</template>
