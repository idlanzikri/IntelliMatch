<script setup lang="ts">
import PublicNavigation from '@/components/PublicNavigation.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface Demand {
    id: number;
    sector: string;
    location: string;
    demand: string;
    cluster: string;
    source: string;
    companies: { id: number; name: string }[];
}
const props = defineProps<{ demands: Demand[] }>();
const search = ref('');
const location = ref('');
const sector = ref('');
const demand = ref('');
const page = ref(1);
const selected = ref<Demand | null>(null);
const dialogOpen = ref(false);
const sectors = computed(() =>
    [...new Set(props.demands.map((row) => row.sector))].sort(),
);
const locations = computed(() =>
    [...new Set(props.demands.map((row) => row.location))].sort(),
);
const levels = computed(() =>
    [...new Set(props.demands.map((row) => row.demand))].sort(),
);
const filtered = computed(() =>
    props.demands.filter((row) => {
        const query = search.value.trim().toLowerCase();
        return (
            (!location.value || row.location === location.value) &&
            (!sector.value || row.sector === sector.value) &&
            (!demand.value || row.demand === demand.value) &&
            (!query ||
                [
                    row.sector,
                    row.location,
                    row.cluster,
                    ...row.companies.map((company) => company.name),
                ]
                    .join(' ')
                    .toLowerCase()
                    .includes(query))
        );
    }),
);
const summary = computed(() => [
    {
        label: 'Industry sectors',
        value: new Set(filtered.value.map((row) => row.sector)).size,
    },
    {
        label: 'Related companies',
        value: new Set(
            filtered.value.flatMap((row) =>
                row.companies.map((company) => company.id),
            ),
        ).size,
    },
    {
        label: 'Locations',
        value: new Set(filtered.value.map((row) => row.location)).size,
    },
    {
        label: 'High-demand records',
        value: `${filtered.value.filter((row) => row.demand === 'High').length} / ${filtered.value.length}`,
    },
]);
const totalPages = computed(() =>
    Math.max(1, Math.ceil(filtered.value.length / 10)),
);
const visible = computed(() =>
    filtered.value.slice((page.value - 1) * 10, page.value * 10),
);
watch([search, location, sector, demand], () => {
    page.value = 1;
});
function reset() {
    search.value = '';
    location.value = '';
    sector.value = '';
    demand.value = '';
    page.value = 1;
}
function details(row: Demand) {
    selected.value = row;
    dialogOpen.value = true;
}
function badge(level: string) {
    if (level === 'High')
        return 'border-emerald-200 bg-emerald-50 text-emerald-800';
    if (level === 'Medium')
        return 'border-amber-200 bg-amber-50 text-amber-800';
    return 'border-orange-200 bg-orange-50 text-orange-800';
}
</script>

<template>
    <Head title="Industry demand" />
    <div class="min-h-screen bg-[#fafcfd] text-[#102d49]">
        <PublicNavigation />
        <main class="mx-auto max-w-7xl px-6 py-12 lg:px-10">
            <p
                class="text-xs font-bold tracking-widest text-teal-700 uppercase"
            >
                Johor industry insights
            </p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight">
                Industry Demand Overview
            </h1>
            <p class="mt-4 max-w-3xl leading-7 text-slate-600">
                Explore industry sectors, local clusters, and related companies
                across Johor to understand where demand is concentrated.
            </p>
            <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-500">
                Demand ratings come from the supplied industry dataset. Related
                companies are listed for reference; these records do not
                represent confirmed job vacancies.
            </p>

            <section
                aria-label="Demand summary"
                class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4"
            >
                <div
                    v-for="card in summary"
                    :key="card.label"
                    class="rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <p class="text-sm text-slate-500">{{ card.label }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight">
                        {{ card.value }}
                    </p>
                </div>
            </section>
            <section
                aria-label="Filter industry demand"
                class="mt-8 rounded-2xl border border-slate-200 bg-white p-5"
            >
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="demand-search" class="text-sm font-semibold"
                            >Search</label
                        >
                        <input
                            id="demand-search"
                            v-model="search"
                            type="search"
                            placeholder="Sector, cluster, or company"
                            class="mt-2 w-full rounded-lg border border-slate-300 p-3 focus:outline-teal-600"
                        />
                    </div>
                    <div>
                        <label
                            for="demand-location"
                            class="text-sm font-semibold"
                            >Location</label
                        >
                        <select
                            id="demand-location"
                            v-model="location"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white p-3 focus:outline-teal-600"
                        >
                            <option value="">All locations</option>
                            <option
                                v-for="item in locations"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label for="demand-sector" class="text-sm font-semibold"
                            >Industry sector</label
                        >
                        <select
                            id="demand-sector"
                            v-model="sector"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white p-3 focus:outline-teal-600"
                        >
                            <option value="">All sectors</option>
                            <option
                                v-for="item in sectors"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label for="demand-level" class="text-sm font-semibold"
                            >Demand level</label
                        >
                        <select
                            id="demand-level"
                            v-model="demand"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white p-3 focus:outline-teal-600"
                        >
                            <option value="">All demand levels</option>
                            <option
                                v-for="item in levels"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <p role="status" class="text-sm text-slate-500">
                        {{ filtered.length }} demand records · Summary reflects
                        current filters
                    </p>
                    <button
                        v-if="search || location || sector || demand"
                        class="shrink-0 text-sm font-semibold text-teal-700 underline"
                        @click="reset"
                    >
                        Clear filters
                    </button>
                </div>
            </section>

            <div
                class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">
                            Industry demand by sector and location
                        </caption>
                        <thead
                            class="border-b border-slate-200 bg-slate-50 text-slate-600"
                        >
                            <tr>
                                <th scope="col" class="px-5 py-4">
                                    Industry sector
                                </th>
                                <th scope="col" class="px-5 py-4">Location</th>
                                <th scope="col" class="px-5 py-4">Demand</th>
                                <th scope="col" class="px-5 py-4 text-center">
                                    Companies
                                </th>
                                <th scope="col" class="px-5 py-4">
                                    <span class="sr-only">Details</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="row in visible"
                                :key="row.id"
                                class="hover:bg-slate-50"
                            >
                                <th
                                    scope="row"
                                    class="min-w-56 px-5 py-5 font-medium"
                                >
                                    {{ row.sector }}
                                </th>
                                <td
                                    class="px-5 py-5 whitespace-nowrap text-slate-600"
                                >
                                    {{ row.location }}
                                </td>
                                <td class="px-5 py-5">
                                    <span
                                        :class="badge(row.demand)"
                                        class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold whitespace-nowrap"
                                        >{{ row.demand }}</span
                                    >
                                </td>
                                <td class="px-5 py-5 text-center">
                                    {{ row.companies.length }}
                                </td>
                                <td class="px-5 py-5">
                                    <button
                                        :aria-label="`View ${row.sector} in ${row.location}, record ${row.id}`"
                                        class="font-semibold whitespace-nowrap text-teal-700 underline underline-offset-4"
                                        @click="details(row)"
                                    >
                                        View details
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!visible.length">
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <p class="font-semibold">
                                        No matching demand records
                                    </p>
                                    <p class="mt-2 text-slate-500">
                                        Try another search or clear the filters.
                                    </p>
                                    <button
                                        class="mt-4 font-semibold text-teal-700 underline"
                                        @click="reset"
                                    >
                                        Clear filters
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    v-if="filtered.length"
                    class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 text-sm"
                >
                    <p>Page {{ page }} of {{ totalPages }}</p>
                    <div class="flex gap-3">
                        <button
                            :disabled="page === 1"
                            class="rounded-lg border border-slate-300 px-4 py-2 disabled:opacity-40"
                            @click="page--"
                        >
                            Previous</button
                        ><button
                            :disabled="page === totalPages"
                            class="rounded-lg border border-slate-300 px-4 py-2 disabled:opacity-40"
                            @click="page++"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
            <p class="mt-5 text-xs text-slate-500">
                Source: Industry Demand Data_v2.xlsx. Demand levels are
                qualitative ratings; vacancy counts and a reporting period were
                not supplied.
            </p>
        </main>
        <Dialog v-model:open="dialogOpen">
            <DialogContent
                v-if="selected"
                class="max-h-[85vh] overflow-y-auto rounded-2xl border-slate-200 bg-white text-[#102d49] shadow-xl sm:max-w-xl"
            >
                <DialogHeader class="border-b border-slate-200 pr-6 pb-5">
                    <DialogTitle class="text-xl leading-7 text-[#102d49]">{{
                        selected.sector
                    }}</DialogTitle>
                    <DialogDescription class="text-slate-500"
                        >{{ selected.location }}, Johor</DialogDescription
                    >
                </DialogHeader>
                <div class="space-y-6">
                    <span
                        :class="badge(selected.demand)"
                        class="inline-flex rounded-full border px-3 py-1 text-sm font-semibold"
                        >{{ selected.demand }} demand</span
                    >
                    <section>
                        <h2 class="font-semibold">Industry cluster</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            {{ selected.cluster }}
                        </p>
                    </section>
                    <section>
                        <h2 class="font-semibold">
                            Related companies ({{ selected.companies.length }})
                        </h2>
                        <ul
                            class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200"
                        >
                            <li
                                v-for="company in selected.companies"
                                :key="company.id"
                                class="px-4 py-3 text-sm"
                            >
                                {{ company.name }}
                            </li>
                        </ul>
                    </section>
                    <p class="text-xs leading-5 text-slate-500">
                        Source: {{ selected.source }}. Company inclusion does
                        not confirm current hiring or a registered employer
                        account.
                    </p>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
