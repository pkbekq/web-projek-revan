<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Building2,
    CheckCircle2,
    ClipboardList,
    Plus,
    Send,
    ShieldCheck,
    Trash2,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Toaster } from '@/components/ui/sonner';
import { nowForInput } from '@/lib/format';

type EmployeeOption = { id: number; name: string; position: string | null };
type PurposeOption = { value: string; label: string };

const props = defineProps<{
    employees: EmployeeOption[];
    purposes: PurposeOption[];
}>();

const form = useForm({
    name: '',
    institution: '',
    meeting_with: '',
    visit_at: nowForInput(),
    purpose: '',
    purpose_other: '',
    contact: '',
    message: '',
    participants: [] as string[],
});

const submitted = ref(false);

/** Total orang = tamu utama + peserta yang namanya sudah diisi. */
const totalPeople = computed(
    () => 1 + form.participants.filter((name) => name.trim() !== '').length,
);
const isOtherPurpose = computed(() => form.purpose === 'lainnya');

const fieldClass =
    'h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive';
const textareaClass =
    'min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive';

function addParticipant(): void {
    form.participants.push('');
}

function removeParticipant(index: number): void {
    form.participants.splice(index, 1);
}

function participantError(index: number): string | undefined {
    return (form.errors as Record<string, string | undefined>)[
        `participants.${index}`
    ];
}

function submit(): void {
    form.post('/kunjungan', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.visit_at = nowForInput();
            submitted.value = true;
        },
    });
}
</script>

<template>
    <Head title="Buku Tamu" />

    <div
        class="flex min-h-svh flex-col bg-gradient-to-b from-muted/70 via-background to-background"
    >
        <header
            class="border-b border-border/70 bg-background/80 backdrop-blur"
        >
            <div
                class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-4 py-4 sm:px-6"
            >
                <div class="flex items-center gap-3">
                    <img
                        src="/images/logo.png"
                        alt="Logo instansi"
                        class="size-10 rounded-xl object-contain"
                    />
                    <div class="leading-tight">
                        <p class="text-base font-semibold tracking-tight">
                            Buku Tamu Digital
                        </p>
                        <p class="text-xs text-muted-foreground sm:text-sm">
                            Layanan kunjungan kantor
                        </p>
                    </div>
                </div>
                <a
                    href="/login"
                    class="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    Login petugas
                </a>
            </div>
        </header>

        <main
            class="mx-auto w-full max-w-3xl flex-1 px-4 py-8 sm:px-6 sm:py-10"
        >
            <div class="mb-6 space-y-2">
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    Formulir Kunjungan
                </h1>
                <p class="max-w-xl text-sm text-muted-foreground sm:text-base">
                    Isi data di bawah ini sebelum menemui pegawai yang dituju.
                    Pengisian hanya membutuhkan waktu kurang dari satu menit.
                </p>
            </div>

            <div
                v-if="submitted"
                class="mb-6 flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 sm:flex-row sm:items-center dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100"
                role="status"
            >
                <CheckCircle2 class="size-5 shrink-0" />
                <div class="flex-1 text-sm">
                    <p class="font-medium">Data kunjungan berhasil disimpan.</p>
                    <p class="text-emerald-800/80 dark:text-emerald-200/80">
                        Terima kasih. Formulir sudah dikosongkan, silakan isi
                        lagi bila ada tamu berikutnya.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="bg-transparent"
                    @click="submitted = false"
                >
                    Tutup
                </Button>
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- 1. Identitas tamu -->
                <section
                    class="rounded-xl border border-border/70 bg-card p-5 shadow-sm sm:p-6"
                >
                    <div class="mb-4 flex items-start gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-semibold text-primary"
                        >
                            1
                        </span>
                        <div>
                            <h2 class="font-semibold">Data Tamu</h2>
                            <p class="text-sm text-muted-foreground">
                                Informasi utama tentang Anda.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="name">
                                Nama lengkap
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                name="name"
                                class="h-11"
                                required
                                autocomplete="name"
                                placeholder="Contoh: Rizky Maulana"
                                :aria-invalid="!!form.errors.name"
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="institution">
                                Asal instansi / perusahaan
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="institution"
                                v-model="form.institution"
                                name="institution"
                                class="h-11"
                                required
                                autocomplete="organization"
                                placeholder="Contoh: PT Nusantara Jaya"
                                :aria-invalid="!!form.errors.institution"
                            />
                            <InputError :message="form.errors.institution" />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="meeting_with">
                                Bertemu dengan siapa
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="meeting_with"
                                v-model="form.meeting_with"
                                name="meeting_with"
                                list="employee-options"
                                class="h-11"
                                required
                                placeholder="Ketik nama atau pilih dari daftar pegawai"
                                :aria-invalid="!!form.errors.meeting_with"
                            />
                            <datalist id="employee-options">
                                <option
                                    v-for="employee in props.employees"
                                    :key="employee.id"
                                    :value="employee.name"
                                >
                                    {{ employee.position ?? '' }}
                                </option>
                            </datalist>
                            <p class="text-xs text-muted-foreground">
                                Mulai mengetik nama untuk melihat saran pegawai.
                            </p>
                            <InputError :message="form.errors.meeting_with" />
                        </div>
                    </div>
                </section>

                <!-- 2. Peserta / rombongan -->
                <section
                    class="rounded-xl border border-border/70 bg-card p-5 shadow-sm sm:p-6"
                >
                    <div class="mb-4 flex items-start gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-semibold text-primary"
                        >
                            2
                        </span>
                        <div class="flex-1">
                            <h2 class="font-semibold">Peserta / Rombongan</h2>
                            <p class="text-sm text-muted-foreground">
                                Tambahkan nama anggota yang ikut berkunjung.
                            </p>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary"
                        >
                            <Users class="size-3.5" />
                            Total {{ totalPeople }} orang
                        </span>
                    </div>

                    <div v-if="form.participants.length > 0" class="space-y-3">
                        <div
                            v-for="(participant, index) in form.participants"
                            :key="index"
                            class="grid gap-1.5"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-5 shrink-0 text-sm text-muted-foreground tabular-nums"
                                >
                                    {{ index + 1 }}.
                                </span>
                                <Input
                                    v-model="form.participants[index]"
                                    :name="`participants[${index}]`"
                                    class="h-10"
                                    placeholder="Nama peserta"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="shrink-0 text-muted-foreground hover:text-destructive"
                                    aria-label="Hapus peserta"
                                    @click="removeParticipant(index)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                            <InputError
                                :message="participantError(index)"
                                class="ml-7"
                            />
                        </div>
                    </div>

                    <p v-else class="mb-3 text-sm text-muted-foreground">
                        Belum ada peserta. Kunjungan tanpa rombongan tidak perlu
                        menambah peserta.
                    </p>

                    <Button
                        type="button"
                        variant="outline"
                        class="mt-1 h-10 w-full border-dashed sm:w-auto"
                        @click="addParticipant"
                    >
                        <Plus class="size-4" />
                        Tambah peserta
                    </Button>
                </section>

                <!-- 3. Detail kunjungan -->
                <section
                    class="rounded-xl border border-border/70 bg-card p-5 shadow-sm sm:p-6"
                >
                    <div class="mb-4 flex items-start gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-semibold text-primary"
                        >
                            3
                        </span>
                        <div>
                            <h2 class="font-semibold">Detail Kunjungan</h2>
                            <p class="text-sm text-muted-foreground">
                                Waktu, tujuan, dan keperluan kunjungan.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="visit_at">
                                Tanggal &amp; jam kunjungan
                                <span class="text-destructive">*</span>
                            </Label>
                            <input
                                id="visit_at"
                                v-model="form.visit_at"
                                type="datetime-local"
                                name="visit_at"
                                class="h-11"
                                :class="fieldClass"
                                required
                                :aria-invalid="!!form.errors.visit_at"
                            />
                            <InputError :message="form.errors.visit_at" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="purpose">
                                Tujuan kunjungan
                                <span class="text-destructive">*</span>
                            </Label>
                            <select
                                id="purpose"
                                v-model="form.purpose"
                                name="purpose"
                                class="h-11"
                                :class="fieldClass"
                                required
                                :aria-invalid="!!form.errors.purpose"
                            >
                                <option value="" disabled>
                                    Pilih tujuan kunjungan
                                </option>
                                <option
                                    v-for="purpose in props.purposes"
                                    :key="purpose.value"
                                    :value="purpose.value"
                                >
                                    {{ purpose.label }}
                                </option>
                            </select>
                            <InputError :message="form.errors.purpose" />
                        </div>

                        <div
                            v-if="isOtherPurpose"
                            class="grid gap-2 sm:col-span-2"
                        >
                            <Label for="purpose_other">
                                Sebutkan tujuan lainnya
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="purpose_other"
                                v-model="form.purpose_other"
                                name="purpose_other"
                                class="h-11"
                                required
                                placeholder="Contoh: Wawancara penelitian"
                                :aria-invalid="!!form.errors.purpose_other"
                            />
                            <InputError :message="form.errors.purpose_other" />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="contact">
                                Nomor HP / email
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    (opsional)
                                </span>
                            </Label>
                            <Input
                                id="contact"
                                v-model="form.contact"
                                name="contact"
                                class="h-11"
                                placeholder="Contoh: 0812-3456-7890 atau nama@email.com"
                                :aria-invalid="!!form.errors.contact"
                            />
                            <InputError :message="form.errors.contact" />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="message">
                                Pesan / catatan
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    (opsional)
                                </span>
                            </Label>
                            <textarea
                                id="message"
                                v-model="form.message"
                                name="message"
                                rows="3"
                                class="min-h-24"
                                :class="textareaClass"
                                placeholder="Tambahkan keterangan singkat bila diperlukan."
                            />
                            <InputError :message="form.errors.message" />
                        </div>
                    </div>
                </section>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <Button
                        type="submit"
                        size="lg"
                        class="h-12 w-full gap-2 text-base sm:w-auto sm:px-8"
                        :disabled="form.processing"
                    >
                        <Send v-if="!form.processing" class="size-4" />
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Kirim Data Kunjungan'
                        }}
                    </Button>
                    <p
                        class="flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <ShieldCheck class="size-3.5" />
                        Data hanya digunakan untuk keperluan kunjungan.
                    </p>
                </div>
            </form>
        </main>

        <footer class="border-t border-border/70 py-5">
            <div
                class="mx-auto flex w-full max-w-3xl flex-col items-center gap-1 px-4 text-center text-xs text-muted-foreground sm:flex-row sm:justify-between sm:text-left"
            >
                <span>© {{ new Date().getFullYear() }} Buku Tamu Digital</span>
                <span class="inline-flex items-center gap-1.5">
                    <Building2 class="size-3.5" />
                    Layanan kunjungan kantor
                </span>
            </div>
        </footer>

        <Toaster position="top-right" />
    </div>
</template>
