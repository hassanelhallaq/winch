<script setup>
import { onMounted, reactive, ref, computed } from 'vue';

const orders = ref([]);
const loading = ref(false);
const loadError = ref(null);

// Per-order state (loading flag, last assignment result, error) keyed by id.
const rowState = reactive({});

const apiBase = '/api';
const http = window.axios;

async function fetchActiveOrders() {
    loading.value = true;
    loadError.value = null;
    try {
        const { data } = await http.get(`${apiBase}/orders/active`);
        orders.value = data.data ?? [];
    } catch (err) {
        loadError.value = err?.response?.data?.message ?? err.message ?? 'Failed to load orders.';
    } finally {
        loading.value = false;
    }
}

function ensureRow(id) {
    if (!rowState[id]) {
        rowState[id] = { busy: false, result: null, error: null };
    }
    return rowState[id];
}

async function assign(orderId) {
    const row = ensureRow(orderId);
    row.busy = true;
    row.error = null;
    row.result = null;

    try {
        const { data } = await http.post(`${apiBase}/orders/${orderId}/assign`);
        row.result = data;
        // Remove the assigned order from the board — it is no longer pending.
        orders.value = orders.value.filter((o) => o.id !== orderId);
    } catch (err) {
        row.error =
            err?.response?.data?.message ?? err.message ?? 'Assignment failed.';
    } finally {
        row.busy = false;
    }
}

const hasOrders = computed(() => orders.value.length > 0);

const recentAssignments = computed(() =>
    Object.entries(rowState)
        .filter(([, s]) => s.result)
        .map(([id, s]) => ({ id: Number(id), ...s.result }))
        .reverse()
        .slice(0, 5)
);

onMounted(fetchActiveOrders);
</script>

<template>
    <div class="board">
        <header class="board__header">
            <div>
                <h1>Dispatcher Board</h1>
                <p class="muted">Active orders waiting for a driver.</p>
            </div>
            <button class="btn btn--ghost" :disabled="loading" @click="fetchActiveOrders">
                {{ loading ? 'Refreshing…' : 'Refresh' }}
            </button>
        </header>

        <p v-if="loadError" class="alert alert--error">{{ loadError }}</p>

        <section v-if="loading && !hasOrders" class="empty">Loading orders…</section>

        <section v-else-if="!hasOrders" class="empty">
            No pending orders right now. Nicely done.
        </section>

        <table v-else class="orders">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Pickup</th>
                    <th>Dropoff</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="order in orders" :key="order.id">
                    <td>{{ order.id }}</td>
                    <td>
                        <div>{{ order.customer_name }}</div>
                        <div class="muted small">{{ order.customer_phone }}</div>
                    </td>
                    <td class="mono">
                        {{ order.pickup.lat.toFixed(4) }},
                        {{ order.pickup.lng.toFixed(4) }}
                    </td>
                    <td class="mono">
                        {{ order.dropoff.lat.toFixed(4) }},
                        {{ order.dropoff.lng.toFixed(4) }}
                    </td>
                    <td class="muted small">{{ order.created_at }}</td>
                    <td>
                        <button
                            class="btn btn--primary"
                            :disabled="rowState[order.id]?.busy"
                            @click="assign(order.id)"
                        >
                            {{ rowState[order.id]?.busy ? 'Assigning…' : 'Assign' }}
                        </button>
                        <div v-if="rowState[order.id]?.error" class="alert alert--error small">
                            {{ rowState[order.id].error }}
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <section v-if="recentAssignments.length" class="recent">
            <h2>Recent assignments</h2>
            <ul>
                <li v-for="entry in recentAssignments" :key="entry.id">
                    Order <strong>#{{ entry.order_id }}</strong> →
                    driver <strong>{{ entry.driver.name }}</strong>
                    ({{ entry.distance_km }} km, {{ entry.assigned_at }})
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.board {
    max-width: 1100px;
    margin: 0 auto;
    padding: 2rem 1.5rem;
    font-family: 'Instrument Sans', system-ui, sans-serif;
    color: #1b1b18;
}
.board__header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 1rem;
    margin-bottom: 1.5rem;
}
h1 {
    font-size: 1.75rem;
    font-weight: 600;
    margin: 0 0 0.25rem;
}
.muted { color: #706f6c; }
.small { font-size: 0.85rem; }
.mono { font-family: ui-monospace, SFMono-Regular, monospace; font-size: 0.85rem; }

.orders {
    width: 100%;
    border-collapse: collapse;
    background: #fdfdfc;
    border: 1px solid #e3e3e0;
    border-radius: 8px;
    overflow: hidden;
}
.orders th,
.orders td {
    text-align: left;
    padding: 0.65rem 0.85rem;
    border-bottom: 1px solid #efefec;
    vertical-align: top;
}
.orders th {
    background: #f6f6f3;
    font-weight: 500;
    font-size: 0.85rem;
    color: #4a4a46;
}
.orders tr:last-child td { border-bottom: none; }

.empty {
    text-align: center;
    padding: 3rem 1rem;
    border: 1px dashed #d8d8d4;
    border-radius: 8px;
    color: #706f6c;
}

.btn {
    border: 1px solid transparent;
    border-radius: 6px;
    padding: 0.45rem 0.9rem;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s;
}
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
.btn--primary {
    background: #1b1b18;
    color: #fdfdfc;
    border-color: #1b1b18;
}
.btn--primary:hover:not(:disabled) { background: #000; }
.btn--ghost {
    background: transparent;
    border-color: #19140035;
    color: #1b1b18;
}
.btn--ghost:hover:not(:disabled) { border-color: #1b1b18; }

.alert {
    margin-top: 0.35rem;
    padding: 0.35rem 0.6rem;
    border-radius: 4px;
    font-size: 0.85rem;
}
.alert--error {
    background: #fff2f2;
    color: #b1170a;
    border: 1px solid #f5d6d2;
}

.recent {
    margin-top: 2rem;
    padding: 1rem 1.2rem;
    background: #f6f6f3;
    border-radius: 8px;
}
.recent h2 {
    font-size: 1rem;
    font-weight: 600;
    margin: 0 0 0.5rem;
}
.recent ul { margin: 0; padding-left: 1.25rem; }
.recent li { margin-bottom: 0.25rem; font-size: 0.9rem; }
</style>
