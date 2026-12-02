<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';
import { computed } from 'vue';

type Participant = { id: number; name: string };
type GuestRow = {
    id: number;
    name: string;
    institution: string;
    meeting_with: string;
    purpose_label: string;
    contact: string | null;
    message: string | null;
    total_people: number;
    visit_at_label: string;
    participants: Participant[];
};
type PurposeOption = { value: string; label: string };

const props = defineProps<{
    guests: GuestRow[];
    filters: { q: string; date: string; purpose: string; meeting_with: string };
    purposes: PurposeOption[];
    totalPeople: number;
    printedAt: string;
}>();

/** Ringkasan filter yang sedang aktif, ditampilkan di kop laporan. */
const filterSummary = computed(() => {
    const parts: string[] = [];

    if (props.filters.q) {
        parts.push(`Pencarian: "${props.filters.q}"`);
    }

    if (props.filters.date) {
        const [year, month, day] = props.filters.date.split('-');
        parts.push(`Tanggal: ${day}/${month}/${year}`);
    }

    if (props.filters.purpose) {
        const purpose = props.purposes.find(
            (item) => item.value === props.filters.purpose,
        );
        parts.push(`Tujuan: ${purpose?.label ?? props.filters.purpose}`);
    }

    if (props.filters.meeting_with) {
        parts.push(`Bertemu: ${props.filters.meeting_with}`);
    }

    return parts.length > 0 ? parts.join(' · ') : 'Semua data kunjungan';
});

function print(): void {
    window.print();
}
</script>

<template>
    <Head title="Cetak Laporan" />

    <div class="min-h-svh bg-white text-black">
        <!-- Aksi (tidak ikut tercetak) -->
        <div
            class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4 print:hidden"
        >
            <a
                href="/admin/tamu"
                class="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-sm hover:bg-gray-50"
            >
                <ArrowLeft class="size-4" />
                Kembali ke Data Tamu
            </a>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800"
                @click="print"
            >
                <Printer class="size-4" />
                Cetak Sekarang
            </button>
        </div>

        <main class="mx-auto max-w-6xl px-4 pb-10">
            <div class="border-b-2 border-gray-900 pb-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs tracking-wide text-gray-500 uppercase">
                            Buku Tamu Digital
                        </p>
                        <h1 class="mt-1 text-xl font-bold">
                            Laporan Data Kunjungan Tamu
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ filterSummary }}
                        </p>
                    </div>
                    <div class="text-right text-sm text-gray-600">
                        <p>Dicetak: {{ props.printedAt }}</p>
                        <p>
                            {{ props.guests.length }} kunjungan ·
                            {{ props.totalPeople }} orang
                        </p>
                    </div>
                </div>
            </div>

            <table class="mt-4 w-full table-fixed border-collapse text-xs">
                <thead>
                    <tr class="border-b border-gray-400 text-left">
                        <th class="w-8 py-2 pr-2 font-semibold">No</th>
                        <th class="w-24 py-2 pr-2 font-semibold">Waktu</th>
                        <th class="w-40 py-2 pr-2 font-semibold">Nama</th>
                        <th class="w-32 py-2 pr-2 font-semibold">Instansi</th>
                        <th class="w-28 py-2 pr-2 font-semibold">
                            Bertemu
                        </th>
                        <th class="w-14 py-2 pr-2 text-center font-semibold">
                            Jml
                        </th>
                        <th class="w-28 py-2 pr-2 font-semibold">Tujuan</th>
                        <th class="w-28 py-2 pr-2 font-semibold">Kontak</th>
                        <th class="w-36 py-2 font-semibold">Pesan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(guest, index) in props.guests"
                        :key="guest.id"
                        class="border-b border-gray-200 align-top"
                    >
                        <td class="py-2 pr-2">
                            {{ index + 1 }}
                        </td>
                        <td class="py-2 pr-2 whitespace-nowrap">
                            {{ guest.visit_at_label }}
                        </td>
                        <td class="py-2 pr-2 font-medium">
                            {{ guest.name }}
                            <span
                                v-if="guest.participants.length > 0"
                                class="mt-0.5 block text-[10px] font-normal text-gray-500"
                            >
                                Peserta:
                                {{
                                    guest.participants
                                        .map((person) => person.name)
                                        .join(', ')
                                }}
                            </span>
                        </td>
                        <td class="py-2 pr-2">{{ guest.institution }}</td>
                        <td class="py-2 pr-2">{{ guest.meeting_with }}</td>
                        <td class="py-2 pr-2 text-center">
                            {{ guest.total_people }}
                        </td>
                        <td class="py-2 pr-2">{{ guest.purpose_label }}</td>
                        <td class="py-2 pr-2 break-words">
                            {{ guest.contact || '—' }}
                        </td>
                        <td class="py-2 break-words">
                            {{ guest.message || '—' }}
                        </td>
                    </tr>

                    <tr v-if="props.guests.length === 0">
                        <td
                            colspan="9"
                            class="py-10 text-center text-sm text-gray-500"
                        >
                            Tidak ada data kunjungan untuk filter ini.
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-10 flex justify-end">
                <div class="w-56 text-center text-xs text-gray-700">
                    <p>Petugas,</p>
                    <div class="h-16"></div>
                    <p class="border-t border-gray-400 pt-1">
                        ( ............................ )
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>

<style>
@page {
    size: A4 landscape;
    margin: 12mm;
}

@media print {
    body {
        background: #fff;
    }
}
</style>
