<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2, UserRoundCog } from '@lucide/vue';
import { computed, ref } from 'vue';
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

type EmployeeRow = {
    id: number;
    name: string;
    position: string | null;
    is_active: boolean;
    guests_count: number;
};

const props = defineProps<{ employees: EmployeeRow[] }>();

const search = ref('');
const visibleEmployees = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.employees;
    }

    return props.employees.filter(
        (employee) =>
            employee.name.toLowerCase().includes(term) ||
            (employee.position ?? '').toLowerCase().includes(term),
    );
});

/* Form tambah / ubah */
const dialogOpen = ref(false);
const editing = ref<EmployeeRow | null>(null);

const form = useForm({
    name: '',
    position: '',
    is_active: true,
});

const dialogTitle = computed(() =>
    editing.value ? 'Ubah Data Pegawai' : 'Tambah Pegawai',
);

function openCreate(): void {
    editing.value = null;
    form.clearErrors();
    form.name = '';
    form.position = '';
    form.is_active = true;
    dialogOpen.value = true;
}

function openEdit(employee: EmployeeRow): void {
    editing.value = employee;
    form.clearErrors();
    form.name = employee.name;
    form.position = employee.position ?? '';
    form.is_active = employee.is_active;
    dialogOpen.value = true;
}

function submit(): void {
    if (editing.value) {
        form.put(`/admin/pegawai/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
                editing.value = null;
            },
        });

        return;
    }

    form.post('/admin/pegawai', {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    });
}

/* Hapus */
const deleteOpen = ref(false);
const deleting = ref<EmployeeRow | null>(null);
const removing = ref(false);

function askDelete(employee: EmployeeRow): void {
    deleting.value = employee;
    deleteOpen.value = true;
}

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    removing.value = true;
    router.delete(`/admin/pegawai/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false;
            deleting.value = null;
        },
        onFinish: () => {
            removing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Daftar Pegawai" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Orang yang Dituju
                </h1>
                <p class="text-sm text-muted-foreground">
                    Daftar pegawai yang muncul sebagai saran pada formulir
                    tamu.
                </p>
            </div>
            <Button class="gap-2" @click="openCreate">
                <Plus class="size-4" />
                Tambah Pegawai
            </Button>
        </div>

        <div class="rounded-xl border border-border/70 bg-card shadow-sm">
            <div class="border-b border-border/70 p-4">
                <div class="relative max-w-sm">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        class="h-10 pl-9"
                        placeholder="Cari nama atau jabatan..."
                        aria-label="Cari pegawai"
                    />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead
                        class="border-b border-border/70 bg-muted/50 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Jabatan</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Dituju</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="employee in visibleEmployees"
                            :key="employee.id"
                            class="hover:bg-muted/40"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                    >
                                        {{ initials(employee.name) }}
                                    </span>
                                    <span class="font-medium">
                                        {{ employee.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ employee.position || '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        employee.is_active
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{
                                        employee.is_active
                                            ? 'Aktif'
                                            : 'Tidak aktif'
                                    }}
                                </span>
                            </td>
                            <td
                                class="px-4 py-3 text-center text-muted-foreground"
                            >
                                {{ employee.guests_count }} tamu
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label="Edit pegawai"
                                        @click="openEdit(employee)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        class="text-muted-foreground hover:text-destructive"
                                        aria-label="Hapus pegawai"
                                        @click="askDelete(employee)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="visibleEmployees.length === 0">
                            <td colspan="5" class="px-4 py-14 text-center">
                                <div
                                    class="mx-auto flex max-w-sm flex-col items-center gap-2 text-muted-foreground"
                                >
                                    <UserRoundCog class="size-8" />
                                    <p class="font-medium text-foreground">
                                        Belum ada pegawai
                                    </p>
                                    <p class="text-sm">
                                        Tambahkan pegawai agar tamu dapat
                                        memilih tujuan kunjungan dengan mudah.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="border-t border-border/70 px-4 py-3 text-sm text-muted-foreground"
            >
                {{ visibleEmployees.length }} pegawai ditampilkan
            </div>
        </div>
    </div>

    <!-- Dialog tambah / ubah -->
    <Dialog v-model:open="dialogOpen">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ dialogTitle }}</DialogTitle>
                <p class="text-sm text-muted-foreground">
                    Nama pegawai akan muncul sebagai saran pada formulir tamu.
                </p>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="employee-name">Nama pegawai</Label>
                    <Input
                        id="employee-name"
                        v-model="form.name"
                        class="h-10"
                        required
                        placeholder="Contoh: Budi Santoso"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="employee-position">Jabatan / bagian</Label>
                    <Input
                        id="employee-position"
                        v-model="form.position"
                        class="h-10"
                        placeholder="Contoh: Kepala Bagian Umum"
                    />
                    <InputError :message="form.errors.position" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 rounded border-input accent-primary"
                    />
                    Tampilkan sebagai pilihan di formulir tamu
                </label>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="dialogOpen = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Konfirmasi hapus -->
    <Dialog v-model:open="deleteOpen">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus pegawai?</DialogTitle>
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{
                        deleting?.name
                    }}</span>
                    akan dihapus dari daftar. Data tamu yang sudah tercatat
                    tetap tersimpan.
                </p>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    @click="
                        deleteOpen = false;
                        deleting = null;
                    "
                >
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    :disabled="removing"
                    @click="confirmDelete"
                >
                    {{ removing ? 'Menghapus...' : 'Ya, hapus' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>
