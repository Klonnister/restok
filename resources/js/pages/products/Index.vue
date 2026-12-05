<script setup lang="ts">
import AppLayout from '@/layouts/app/AppLayout.vue'
import StatCard from '@/components/StatCard.vue'

defineOptions({ layout: AppLayout })

const stats = [
    { label: 'Productos',         value: 1 },
    { label: 'Existencias bajas', value: 0 },
    { label: 'Agotados',          value: 0 },
]

const products = [
    { name: 'Producto de ejemplo', category: 'Sin categoría', price: 0.00, stock: 0, status: 'Disponible' },
]

function statusColor(status: string) {
    if (status === 'Disponible') return 'success'
    if (status === 'Bajo')       return 'warning'
    if (status === 'Agotado')    return 'error'
    return 'neutral'
}
</script>

<template>
    <div class="p-8">
        <!-- Encabezado -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold rk-text-strong">Productos</h1>
                <p class="text-sm rk-text-muted mt-1">Catálogo, precios y existencias</p>
            </div>
            <UButton color="neutral" variant="solid" icon="i-lucide-plus" href="#">
                Nuevo producto
            </UButton>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <StatCard
                v-for="stat in stats"
                :key="stat.label"
                :label="stat.label"
                :value="stat.value"
            />
        </div>

        <!-- Buscador -->
        <div class="mb-4">
            <UInput
                placeholder="Buscar producto o categoría"
                icon="i-lucide-search"
                class="max-w-sm"
            />
        </div>

        <!-- Tabla -->
        <div class="rk-border-card rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b rk-border-muted">
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Producto</th>
                        <th class="text-left px-4 py-3 rk-text-muted font-normal">Categoría</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Precio</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Stock</th>
                        <th class="text-right px-4 py-3 rk-text-muted font-normal">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in products"
                        :key="product.name"
                        class="border-b rk-border-muted last:border-0"
                    >
                        <td class="px-4 py-3 rk-text-strong">{{ product.name }}</td>
                        <td class="px-4 py-3 rk-text-muted">{{ product.category }}</td>
                        <td class="px-4 py-3 text-right rk-text-strong">Q{{ product.price.toFixed(2) }}</td>
                        <td class="px-4 py-3 text-right rk-text-strong">{{ product.stock }}</td>
                        <td class="px-4 py-3 text-right">
                            <UBadge
                                :color="statusColor(product.status)"
                                variant="outline"
                                size="sm"
                            >
                                {{ product.status }}
                            </UBadge>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-xs rk-text-muted mt-3">Datos de ejemplo</p>
    </div>
</template>
