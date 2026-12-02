<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowLeft, LogIn } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { home } from '@/routes';
import { store } from '@/routes/login';

defineOptions({
    layout: {
        title: 'Login Petugas',
        description: 'Masuk untuk mengelola data buku tamu kantor.',
    },
});
</script>

<template>
    <Head title="Login Petugas" />

    <div class="rounded-xl border border-border/70 bg-card p-6 shadow-sm">
        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-4">
                <div class="grid gap-2">
                    <Label for="username">Username</Label>
                    <Input
                        id="username"
                        type="text"
                        name="username"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="username"
                        placeholder="Masukkan username"
                        :aria-invalid="!!errors.username"
                    />
                    <InputError :message="errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Kata sandi</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                    />
                    <InputError :message="errors.password" />
                </div>

                <Label
                    for="remember"
                    class="flex items-center gap-3 text-sm font-normal"
                >
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    Ingat saya
                </Label>
            </div>

            <Button
                type="submit"
                class="h-11 w-full gap-2"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                <LogIn v-else class="size-4" />
                Masuk
            </Button>
        </Form>
    </div>

    <div class="text-center">
        <TextLink
            :href="home()"
            class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
        >
            <ArrowLeft class="size-3.5" />
            Kembali ke formulir tamu
        </TextLink>
    </div>
</template>
