<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Download,
    Eye,
    Inbox,
    Pencil,
    Plus,
    Printer,
    RotateCcw,
    Search,
    Trash2,
    Users,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { initials } from '@/lib/format';

type Participant = { id: number; name: string };
type GuestRow = {
    id: number;
    name: string;
    institution: string;
    meeting_with: string;
    purpose: string;
    purpose_label: string;
    purpose_other: string | null;
    contact: string | null;
    message: string | null;
    total_people: number;
    visit_at_input: string;
    visit_at_label: string;
    participants: Participant[];
};
type PaginatorLink = { url: string | null; label: string; active: boolean };
type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginatorLink[];
};
type PurposeOption = { value: string; label: string };

const props = defineProps<{
    guests: Paginated<GuestRow>;
    filters: { q: string; date: string; purpose: string; meeting_with: string };
    purposes: PurposeOption[];
    employees: string[];
    stats: { today: number; week: number; month: number };
}>();

/* ------------------------------------------------------------------ */
/* Filter & pencarian                                                  */
/* ------------------------------------------------------------------ */

const filters = reactive({ ...props.filters });

watch(
    () => props.filters,
    (value) => Object.assign(filters, value),
    { deep: true },
);

function applyFilters(): void {
    router.get(
        '/admin/tamu',
        { ...filters },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilters(): void {
    filters.q = '';
    filters.date = '';
    filters.purpose = '';
    filters.meeting_with = '';
    applyFilters();
}

const filterQuery = computed(() => {
    const params = new URLSearchParams();

    Object.entries(filters).forEach(([key, value]) => {
        if (value) {
            params.set(key, value);
        }
    });

    return params.toString();
});

const exportUrl = computed(
    () =>
        `/admin/tamu/export${filterQuery.value ? `?${filterQuery.value}` : ''}`,
);
const printUrl = computed(
    () =>
        `/admin/tamu/cetak${filterQuery.value ? `?${filterQuery.value}` : ''}`,
);

const pageLinks = computed(() =>
    props.guests.links.filter((link) => /^\d+$/.test(link.label)),
);

/* ------------------------------------------------------------------ */
/* Detail tamu                                                         */
/* ------------------------------------------------------------------ */

const detailOpen = ref(false);
const detailGuest = ref<GuestRow | null>(null);

function openDetail(guest: GuestRow): void {
    detailGuest.value = guest;
    detailOpen.value = true;
}

/* ------------------------------------------------------------------ */
/* Edit tamu                                                           */
/* ------------------------------------------------------------------ */

const editOpen = ref(false);
const editingGuest = ref<GuestRow | null>(null);

const editForm = useForm({
    name: '',
    institution: '',
    meeting_with: '',
    visit_at: '',
    purpose: '',
    purpose_other: '',
    contact: '',
    message: '',
    participants: [] as string[],
});

const editTotalPeople = computed(
    () => 1 + editForm.participants.filter((name) => name.trim() !== '').length,
);
const editIsOtherPurpose = computed(() => editForm.purpose === 'lainnya');

function openEdit(guest: GuestRow): void {
    detailOpen.value = false;
    editingGuest.value = guest;
    editForm.clearErrors();
    editForm.name = guest.name;
    editForm.institution = guest.institution;
    editForm.meeting_with = guest.meeting_with;
    editForm.visit_at = guest.visit_at_input;
    editForm.purpose = guest.purpose;
    editForm.purpose_other = guest.purpose_other ?? '';
    editForm.contact = guest.contact ?? '';
    editForm.message = guest.message ?? '';
    editForm.participants = guest.participants.map((item) => item.name);
    editOpen.value = true;
}

function addEditParticipant(): void {
    editForm.participants.push('');
}

function removeEditParticipant(index: number): void {
    editForm.participants.splice(index, 1);
}

function submitEdit(): void {
    if (!editingGuest.value) {
        return;
    }

    editForm.put(`/admin/tamu/${editingGuest.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
            editingGuest.value = null;
        },
    });
}

/* ------------------------------------------------------------------ */
/* Hapus tamu                                                          */
/* ------------------------------------------------------------------ */

const deleteOpen = ref(false);
const deletingGuest = ref<GuestRow | null>(null);
const deleting = ref(false);

function askDelete(guest: GuestRow): void {
    detailOpen.value = false;
    deletingGuest.value = guest;
    deleteOpen.value = true;
}

function confirmDelete(): void {
    if (!deletingGuest.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/admin/tamu/${deletingGuest.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false;
            deletingGuest.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

/* Kelas form yang dipakai ulang di dialog edit. */
const fieldClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive';
const textareaClass =
    'min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive';
</script>

<template>
    <Head title="Data Tamu" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Data Tamu</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola catatan kunjungan tamu kantor.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" class="gap-2">
                    <a :href="exportUrl">
                        <Download class="size-4" />
                        Ekspor CSV
                    </a>
                </Button>
                <Button as-child variant="outline" class="gap-2">
                    <a :href="printUrl" target="_blank" rel="noopener">
                        <Printer class="size-4" />
                        Cetak Laporan
                    </a>
                </Button>
            </div>
        </div>

        <!-- Ringkasan statistik -->
        <div class="grid gap-4 sm:grid-cols-3">
            <div
                class="rounded-xl border border-border/70 bg-card p-4 shadow-sm"
            >
                <p class="text-sm text-muted-foreground">Tamu hari ini</p>
                <p class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ props.stats.today }}
                </p>
            </div>
            <div
                class="rounded-xl border border-border/70 bg-card p-4 shadow-sm"
            >
                <p class="text-sm text-muted-foreground">Tamu minggu ini</p>
                <p class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ props.stats.week }}
                </p>
            </div>
            <div
                class="rounded-xl border border-border/70 bg-card p-4 shadow-sm"
            >
                <p class="text-sm text-muted-foreground">Tamu bulan ini</p>
                <p class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ props.stats.month }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-border/70 bg-card shadow-sm">
            <!-- Toolbar pencarian & filter -->
            <form
                class="grid gap-3 border-b border-border/70 p-4 lg:grid-cols-12"
                @submit.prevent="applyFilters"
            >
                <div class="relative lg:col-span-4">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="filters.q"
                        class="h-10 pl-9"
                        placeholder="Cari nama, instansi, atau tujuan..."
                        aria-label="Cari tamu"
                    />
                </div>

                <div class="lg:col-span-2">
                    <input
                        v-model="filters.date"
                        type="date"
                        :class="fieldClass"
                        aria-label="Filter tanggal"
                    />
                </div>

                <div class="lg:col-span-2">
                    <select
                        v-model="filters.purpose"
                        :class="fieldClass"
                        aria-label="Filter tujuan"
                    >
                        <option value="">Semua tujuan</option>
                        <option
                            v-for="purpose in props.purposes"
                            :key="purpose.value"
                            :value="purpose.value"
                        >
                            {{ purpose.label }}
                        </option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <select
                        v-model="filters.meeting_with"
                        :class="fieldClass"
                        aria-label="Filter orang yang dituju"
                    >
                        <option value="">Semua tujuan orang</option>
                        <option
                            v-for="employee in props.employees"
                            :key="employee"
                            :value="employee"
                        >
                            {{ employee }}
                        </option>
                    </select>
                </div>

                <div class="flex gap-2 lg:col-span-2">
                    <Button type="submit" class="h-10 flex-1 gap-2">
                        <Search class="size-4" />
                        Cari
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        class="size-10 shrink-0"
                        aria-label="Reset filter"
                        title="Reset filter"
                        @click="resetFilters"
                    >
                        <RotateCcw class="size-4" />
                    </Button>
                </div>
            </form>

            <!-- Tabel tamu (bisa di-scroll horizontal di layar kecil) -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-sm">
                    <thead
                        class="border-b border-border/70 bg-muted/50 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Instansi</th>
                            <th class="px-4 py-3">Bertemu</th>
                            <th class="px-4 py-3 text-center">Jumlah orang</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Tujuan</th>
                            <th class="px-4 py-3">Pesan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="guest in props.guests.data"
                            :key="guest.id"
                            class="cursor-pointer transition-colors hover:bg-muted/40"
                            @click="openDetail(guest)"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                    >
                                        {{ initials(guest.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">
                                            {{ guest.name }}
                                        </p>
                                        <p
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{
                                                guest.contact || 'Tanpa kontak'
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="line-clamp-2 max-w-[180px]">
                                    {{ guest.institution }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ guest.meeting_with }}</td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                                >
                                    <Users class="size-3" />
                                    {{ guest.total_people }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ guest.visit_at_label }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full border border-border/70 bg-background px-2 py-0.5 text-xs whitespace-nowrap"
                                >
                                    {{ guest.purpose_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="line-clamp-2 max-w-[200px] text-muted-foreground"
                                    :title="guest.message ?? ''"
                                >
                                    {{ guest.message || '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center justify-end gap-1"
                                    @click.stop
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label="Lihat detail"
                                        @click="openDetail(guest)"
                                    >
                                        <Eye class="size-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label="Edit data"
                                        @click="openEdit(guest)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        class="text-muted-foreground hover:text-destructive"
                                        aria-label="Hapus data"
                                        @click="askDelete(guest)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="props.guests.data.length === 0">
                            <td colspan="8" class="px-4 py-14 text-center">
                                <div
                                    class="mx-auto flex max-w-sm flex-col items-center gap-2 text-muted-foreground"
                                >
                                    <Inbox class="size-8" />
                                    <p class="font-medium text-foreground">
                                        Belum ada data tamu
                                    </p>
                                    <p class="text-sm">
                                        Data akan muncul setelah tamu mengisi
                                        formulir, atau ubah filter pencarian.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                class="flex flex-col gap-3 border-t border-border/70 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-muted-foreground">
                    <template v-if="props.guests.total > 0">
                        Menampilkan {{ props.guests.from }}–{{
                            props.guests.to
                        }}
                        dari {{ props.guests.total }} tamu
                    </template>
                    <template v-else> Tidak ada data </template>
                </p>

                <div class="flex items-center gap-1">
                    <Link
                        v-if="props.guests.prev_page_url"
                        :href="props.guests.prev_page_url"
                        class="rounded-md border border-border/70 px-3 py-1.5 text-sm hover:bg-muted"
                        preserve-scroll
                    >
                        Sebelumnya
                    </Link>
                    <span
                        v-else
                        class="cursor-not-allowed rounded-md border border-border/40 px-3 py-1.5 text-sm text-muted-foreground/50"
                    >
                        Sebelumnya
                    </span>

                    <Link
                        v-for="link in pageLinks"
                        :key="link.label"
                        :href="link.url ?? '#'"
                        class="min-w-9 rounded-md border px-2.5 py-1.5 text-center text-sm"
                        :class="
                            link.active
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border/70 hover:bg-muted'
                        "
                        preserve-scroll
                    >
                        {{ link.label }}
                    </Link>

                    <Link
                        v-if="props.guests.next_page_url"
                        :href="props.guests.next_page_url"
                        class="rounded-md border border-border/70 px-3 py-1.5 text-sm hover:bg-muted"
                        preserve-scroll
                    >
                        Berikutnya
                    </Link>
                    <span
                        v-else
                        class="cursor-not-allowed rounded-md border border-border/40 px-3 py-1.5 text-sm text-muted-foreground/50"
                    >
                        Berikutnya
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Dialog detail tamu -->
    <Dialog v-model:open="detailOpen">
        <DialogScrollContent class="max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ detailGuest?.name }}</DialogTitle>
                <p class="text-sm text-muted-foreground">
                    {{ detailGuest?.institution }}
                </p>
            </DialogHeader>

            <div v-if="detailGuest" class="space-y-5 text-sm">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Bertemu dengan
                        </dt>
                        <dd class="mt-0.5 font-medium">
                            {{ detailGuest.meeting_with }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Tanggal kunjungan
                        </dt>
                        <dd
                            class="mt-0.5 flex items-center gap-1.5 font-medium"
                        >
                            <CalendarDays
                                class="size-3.5 text-muted-foreground"
                            />
                            {{ detailGuest.visit_at_label }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Tujuan</dt>
                        <dd class="mt-0.5 font-medium">
                            {{ detailGuest.purpose_label }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Nomor HP / email
                        </dt>
                        <dd class="mt-0.5 font-medium">
                            {{ detailGuest.contact || '—' }}
                        </dd>
                    </div>
                </dl>

                <div>
                    <p class="text-xs text-muted-foreground">
                        Peserta / rombongan
                        <span class="font-medium text-foreground">
                            (total {{ detailGuest.total_people }} orang)
                        </span>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span
                            v-for="participant in detailGuest.participants"
                            :key="participant.id"
                            class="rounded-full bg-muted px-2.5 py-1 text-xs"
                        >
                            {{ participant.name }}
                        </span>
                        <span
                            v-if="detailGuest.participants.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            Tidak ada peserta tambahan.
                        </span>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-muted-foreground">Pesan / catatan</p>
                    <p
                        class="mt-1 rounded-lg border border-border/70 bg-muted/40 p-3 whitespace-pre-line"
                    >
                        {{ detailGuest.message || '—' }}
                    </p>
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    class="gap-2 text-destructive hover:text-destructive"
                    @click="detailGuest && askDelete(detailGuest)"
                >
                    <Trash2 class="size-4" />
                    Hapus
                </Button>
                <Button
                    class="gap-2"
                    @click="detailGuest && openEdit(detailGuest)"
                >
                    <Pencil class="size-4" />
                    Edit Data
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Dialog edit tamu -->
    <Dialog v-model:open="editOpen">
        <DialogScrollContent class="max-w-2xl">
            <DialogHeader>
                <DialogTitle>Edit Data Tamu</DialogTitle>
                <p class="text-sm text-muted-foreground">
                    Perbarui data kunjungan {{ editingGuest?.name }}.
                </p>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submitEdit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="edit-name">Nama lengkap</Label>
                        <Input
                            id="edit-name"
                            v-model="editForm.name"
                            class="h-10"
                            required
                        />
                        <InputError :message="editForm.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-institution">Asal instansi</Label>
                        <Input
                            id="edit-institution"
                            v-model="editForm.institution"
                            class="h-10"
                            required
                        />
                        <InputError :message="editForm.errors.institution" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-meeting">Bertemu dengan</Label>
                        <Input
                            id="edit-meeting"
                            v-model="editForm.meeting_with"
                            class="h-10"
                            required
                        />
                        <InputError :message="editForm.errors.meeting_with" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-visit">Tanggal &amp; jam</Label>
                        <input
                            id="edit-visit"
                            v-model="editForm.visit_at"
                            type="datetime-local"
                            :class="fieldClass"
                            required
                        />
                        <InputError :message="editForm.errors.visit_at" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-purpose">Tujuan kunjungan</Label>
                        <select
                            id="edit-purpose"
                            v-model="editForm.purpose"
                            :class="fieldClass"
                            required
                        >
                            <option value="" disabled>Pilih tujuan</option>
                            <option
                                v-for="purpose in props.purposes"
                                :key="purpose.value"
                                :value="purpose.value"
                            >
                                {{ purpose.label }}
                            </option>
                        </select>
                        <InputError :message="editForm.errors.purpose" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-contact">Nomor HP / email</Label>
                        <Input
                            id="edit-contact"
                            v-model="editForm.contact"
                            class="h-10"
                        />
                        <InputError :message="editForm.errors.contact" />
                    </div>
                    <div
                        v-if="editIsOtherPurpose"
                        class="grid gap-2 sm:col-span-2"
                    >
                        <Label for="edit-purpose-other">
                            Keterangan tujuan lainnya
                        </Label>
                        <Input
                            id="edit-purpose-other"
                            v-model="editForm.purpose_other"
                            class="h-10"
                            required
                        />
                        <InputError :message="editForm.errors.purpose_other" />
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label>Peserta / rombongan</Label>
                        <span
                            class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <Users class="size-3.5" />
                            Total {{ editTotalPeople }} orang
                        </span>
                    </div>
                    <div
                        v-for="(participant, index) in editForm.participants"
                        :key="index"
                        class="flex items-center gap-2"
                    >
                        <Input
                            v-model="editForm.participants[index]"
                            class="h-9"
                            placeholder="Nama peserta"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            class="shrink-0 text-muted-foreground hover:text-destructive"
                            aria-label="Hapus peserta"
                            @click="removeEditParticipant(index)"
                        >
                            <X class="size-4" />
                        </Button>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="gap-1.5 border-dashed"
                        @click="addEditParticipant"
                    >
                        <Plus class="size-4" />
                        Tambah peserta
                    </Button>
                </div>

                <div class="grid gap-2">
                    <Label for="edit-message">Pesan / catatan</Label>
                    <textarea
                        id="edit-message"
                        v-model="editForm.message"
                        rows="3"
                        :class="textareaClass"
                    />
                    <InputError :message="editForm.errors.message" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editOpen = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="editForm.processing">
                        {{ editForm.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Konfirmasi hapus -->
    <Dialog v-model:open="deleteOpen">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus data tamu?</DialogTitle>
                <p class="text-sm text-muted-foreground">
                    Data kunjungan
                    <span class="font-medium text-foreground">{{
                        deletingGuest?.name
                    }}</span>
                    beserta daftar pesertanya akan dihapus permanen. Tindakan
                    ini tidak dapat dibatalkan.
                </p>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    @click="
                        deleteOpen = false;
                        deletingGuest = null;
                    "
                >
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    :disabled="deleting"
                    @click="confirmDelete"
                >
                    {{ deleting ? 'Menghapus...' : 'Ya, hapus' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>
