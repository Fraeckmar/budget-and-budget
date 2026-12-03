<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseLayout from '../layouts/BaseLayout.vue';

const props = defineProps({
    categories: Array,
});

const dialog = ref(false);
const tab = ref('expense');

const form = useForm({
    name: '',
    type: 'expense',
    color: '#1e88e5',
});

const expenseCategories = computed(() => props.categories.filter((c) => c.type === 'expense'));
const incomeCategories = computed(() => props.categories.filter((c) => c.type === 'income'));

const colorOptions = [
    '#e53935', '#d81b60', '#8e24aa', '#5e35b1', '#3949ab', '#1e88e5',
    '#039be5', '#00897b', '#43a047', '#7cb342', '#fb8c00', '#f4511e',
    '#6d4c41', '#546e7a',
];

function openCreate(type) {
    form.reset();
    form.clearErrors();
    form.type = type;
    dialog.value = true;
}

function submit() {
    form.post('/categories', {
        preserveScroll: true,
        onSuccess: () => {
            dialog.value = false;
        },
    });
}

function remove(category) {
    if (category.is_system) return;
    if (confirm(`Delete category "${category.name}"?`)) {
        useForm().delete(`/categories/${category.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <BaseLayout>
        <v-row class="mb-4">
            <v-col cols="12" class="d-flex justify-end">
                <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate(tab)">
                    Add Category
                </v-btn>
            </v-col>
        </v-row>

        <v-card>
            <v-tabs v-model="tab" color="primary">
                <v-tab value="expense">Expense Categories</v-tab>
                <v-tab value="income">Income Categories</v-tab>
            </v-tabs>

            <v-card-text>
                <v-row>
                    <v-col
                        v-for="category in tab === 'expense' ? expenseCategories : incomeCategories"
                        :key="category.id"
                        cols="12"
                        sm="6"
                        md="4"
                        lg="3"
                    >
                        <v-card variant="tonal" :color="category.color" class="d-flex align-center justify-space-between pa-3">
                            <div class="d-flex align-center">
                                <v-avatar :color="category.color" size="36" class="mr-3">
                                    <v-icon color="white" size="20">mdi-shape</v-icon>
                                </v-avatar>
                                <div>
                                    <div class="font-weight-medium">{{ category.name }}</div>
                                    <div class="text-caption text-medium-emphasis">
                                        {{ category.is_system ? 'System' : 'Custom' }}
                                    </div>
                                </div>
                            </div>
                            <v-btn
                                v-if="!category.is_system"
                                icon="mdi-delete"
                                size="small"
                                variant="text"
                                color="error"
                                @click="remove(category)"
                            />
                        </v-card>
                    </v-col>
                </v-row>
            </v-card-text>
        </v-card>

        <v-dialog v-model="dialog" max-width="420">
            <v-card>
                <v-card-title>Add Category</v-card-title>
                <v-card-text>
                    <v-form @submit.prevent="submit">
                        <v-text-field
                            v-model="form.name"
                            label="Category Name"
                            :error-messages="form.errors.name"
                            required
                        />

                        <v-radio-group v-model="form.type" inline>
                            <v-radio label="Expense" value="expense" color="error" />
                            <v-radio label="Income" value="income" color="success" />
                        </v-radio-group>

                        <label class="text-body-2 text-medium-emphasis">Color</label>
                        <div class="d-flex flex-wrap ga-2 mt-1">
                            <v-btn
                                v-for="color in colorOptions"
                                :key="color"
                                :color="color"
                                :class="form.color === color ? 'border-thick' : ''"
                                size="small"
                                variant="flat"
                                class="rounded-circle"
                                style="width: 32px; height: 32px; min-width: 32px; padding: 0"
                                @click="form.color = color"
                            />
                        </div>
                        <v-text-field
                            v-model="form.color"
                            label="Custom Color (hex)"
                            :error-messages="form.errors.color"
                            class="mt-3"
                        />
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialog = false">Cancel</v-btn>
                    <v-btn color="primary" :loading="form.processing" @click="submit">Add Category</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </BaseLayout>
</template>
