<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ClipboardList, ExternalLink, LogOut, UserRoundCog } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';

const page = usePage();

const user = computed(
    () => (page.props.auth as { user?: { name?: string } } | undefined)?.user,
);
const currentPath = computed(
    () => new URL(page.url, 'http://localhost').pathname,
);

const navItems = [
    { title: 'Data Tamu', href: '/admin/tamu', icon: ClipboardList },
    { title: 'Pegawai', href: '/admin/pegawai', icon: UserRoundCog },
];

function isActive(href: string): boolean {
    return currentPath.value.startsWith(href);
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-svh bg-muted/40 text-foreground">
        <header
            class="sticky top-0 z-30 border-b border-border/70 bg-background/95 backdrop-blur"
        >
            <div
                class="mx-auto flex w-full max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3 sm:px-6"
            >
                <Link href="/admin/tamu" class="flex items-center gap-2.5">
                    <img
                        src="/images/logo.png"
                        alt="Logo instansi"
                        class="size-10 rounded-xl object-contain"
                    />

                    <span class="leading-tight">
                        <span class="block text-sm font-semibold">
                            Buku Tamu Digital
                        </span>
                        <span class="block text-xs text-muted-foreground">
                            Panel Petugas
                        </span>
                    </span>
                </Link>

                <nav
                    class="-order-last flex w-full items-center gap-1 overflow-x-auto sm:order-none sm:w-auto"
                    aria-label="Navigasi admin"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors"
                        :class="
                            isActive(item.href)
                                ? 'bg-primary/10 text-primary'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                    >
                        <component :is="item.icon" class="size-4" />
                        {{ item.title }}
                    </Link>
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    <a
                        href="/"
                        target="_blank"
                        rel="noopener"
                        class="hidden items-center gap-1.5 rounded-md px-3 py-2 text-sm text-muted-foreground transition-colors hover:bg-muted hover:text-foreground md:inline-flex"
                    >
                        <ExternalLink class="size-4" />
                        Form publik
                    </a>
                    <span
                        class="hidden max-w-40 truncate text-sm text-muted-foreground lg:block"
                    >
                        {{ user?.name }}
                    </span>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        @click="logout"
                    >
                        <LogOut class="size-4" />
                        Keluar
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8">
            <slot />
        </main>

        <Toaster position="top-right" />
    </div>
</template>
