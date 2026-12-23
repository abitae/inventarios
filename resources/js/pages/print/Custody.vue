<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PrintToolbar from '@/components/PrintToolbar.vue';
import type { Asset, Responsible } from '@/types';

const props = defineProps<{
    type: 'entrega' | 'devolucion';
    date: string;
    responsible: Responsible;
    assets: Asset[];
}>();

const page = usePage();
const title = computed(() =>
    props.type === 'entrega'
        ? 'Acta de entrega de activos'
        : 'Acta de devolución de activos',
);
const signatures = computed(() =>
    props.type === 'entrega' ? ['Entrega', 'Recibe'] : ['Devuelve', 'Recibe'],
);
const responsibleSignature = computed(() => (props.type === 'entrega' ? 1 : 0));
</script>

<template>
    <Head :title="title" />

    <main
        class="mx-auto min-h-screen max-w-4xl bg-white p-8 text-sm text-black print:p-0"
    >
        <PrintToolbar />

        <header class="mb-6">
            <p class="text-xs">{{ page.props.name }}</p>
            <h1 class="text-xl font-semibold">{{ title }}</h1>
            <p>Fecha: {{ date }}</p>
        </header>

        <p class="mb-4">
            <template v-if="type === 'entrega'">
                {{ responsible.name }} recibe los siguientes activos y asume su
                custodia y buen uso.
            </template>
            <template v-else>
                {{ responsible.name }} devuelve los siguientes activos que tenía
                a su cargo.
            </template>
        </p>

        <dl class="mb-4 grid grid-cols-2 gap-x-6 gap-y-1">
            <div>
                <dt class="inline font-medium">Sucursal:</dt>
                <dd class="inline">
                    {{ ' ' }}{{ responsible.branch?.name ?? '—' }}
                </dd>
            </div>
            <div>
                <dt class="inline font-medium">Área:</dt>
                <dd class="inline">
                    {{ ' ' }}{{ responsible.area?.name ?? '—' }}
                </dd>
            </div>
        </dl>

        <table
            class="w-full border-collapse text-xs [&_td]:border [&_td]:border-black/40 [&_td]:p-1.5 [&_th]:border [&_th]:border-black/40 [&_th]:p-1.5 [&_th]:text-left"
        >
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Activo</th>
                    <th>Marca / modelo</th>
                    <th>Serie</th>
                    <th>Ubicación</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="asset in assets"
                    :key="asset.id"
                    class="break-inside-avoid"
                >
                    <td>{{ asset.code }}</td>
                    <td>{{ asset.name }}</td>
                    <td>
                        {{
                            [asset.brand, asset.model]
                                .filter(Boolean)
                                .join(' ') || '—'
                        }}
                    </td>
                    <td>{{ asset.serial_number ?? '—' }}</td>
                    <td>{{ asset.branch?.name }} / {{ asset.area?.name }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <section
            class="mt-24 grid break-inside-avoid grid-cols-2 gap-16 text-center"
        >
            <div
                v-for="(signature, position) in signatures"
                :key="signature"
                class="border-t border-black pt-2"
            >
                <p class="font-medium">{{ signature }}</p>
                <p>
                    {{
                        position === responsibleSignature
                            ? responsible.name
                            : 'Nombre y documento'
                    }}
                </p>
            </div>
        </section>
    </main>
</template>
