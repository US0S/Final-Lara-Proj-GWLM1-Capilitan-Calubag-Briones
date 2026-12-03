<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
<<<<<<< HEAD
=======
import AppLogoIcon from "@/components/AppLogoIcon.vue";
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
import { home } from "@/routes";

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
<<<<<<< HEAD
    <main class="auth-shell">
        <section class="auth-card">
            <Link :href="home()" class="auth-brand">
                <span class="auth-brand-mark" aria-hidden="true">BR</span>
                <span class="auth-brand-copy">
                    <span class="auth-brand-name">Barangay Records</span>
                    <span class="auth-brand-caption">Records &amp; Issuance System</span>
                </span>
            </Link>
            <header v-if="title || description" class="auth-heading">
                <h1>{{ title }}</h1>
                <p v-if="description">{{ description }}</p>
            </header>
            <div class="auth-form">
                <slot />
            </div>
        </section>
    </main>
</template>

<style scoped>
.auth-shell {
    display: grid;
    min-height: 100vh;
    place-items: center;
    padding: 24px;
    background: #FFFFFF;
    color: #04391A;
}

.auth-card {
    width: min(100%, 440px);
    padding: 32px;
    border: 1px solid #E5E7EB;
    border-radius: 12px;
    background: #FFFFFF;
}

.auth-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 28px;
    color: #04391A;
    text-decoration: none;
}

.auth-brand-mark {
    display: grid;
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    place-items: center;
    border-radius: 8px;
    background: #04391A;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
}

.auth-brand-copy {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.auth-brand-name {
    font-size: 16px;
    font-weight: 700;
}

.auth-brand-caption {
    color: #04391A;
    font-size: 12px;
}

.auth-heading {
    margin-bottom: 24px;
}

.auth-heading h1 {
    margin: 0;
    color: #04391A;
    font-size: 22px;
    font-weight: 700;
}

.auth-heading p {
    margin: 8px 0 0;
    color: #04391A;
    font-size: 14px;
    line-height: 1.5;
}

.auth-form :deep(form) {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.auth-form :deep(form > div) {
    margin-top: 0;
}

.auth-form :deep(label),
.auth-form :deep(label span) {
    color: #04391A;
}

.auth-form :deep(input:not([type="checkbox"])) {
    width: 100%;
    min-height: 44px;
    margin-top: 7px;
    padding: 10px 12px;
    border: 1px solid #E5E7EB;
    border-radius: 6px;
    background: #FFFFFF;
    color: #04391A;
    box-shadow: none;
}

.auth-form :deep(input[type="checkbox"]) {
    width: 16px;
    height: 16px;
    border: 1px solid #E5E7EB;
    background: #FFFFFF;
    accent-color: #04391A;
}

.auth-form :deep(input:focus-visible) {
    border-color: #075227;
    outline: 2px solid #075227;
    outline-offset: 2px;
}

.auth-form :deep(a) {
    color: #04391A;
}

.auth-form :deep(a:hover) {
    color: #075227;
}

.auth-form :deep(button) {
    min-height: 42px;
    padding: 10px 16px;
    border: 0;
    border-radius: 6px;
    background: #04391A;
    color: #FFFFFF;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.auth-form :deep(button:hover) {
    background: #075227;
}

.auth-form :deep(button:focus-visible),
.auth-brand:focus-visible {
    outline: 2px solid #075227;
    outline-offset: 3px;
}

.auth-form :deep([class*="text-red-"]),
.auth-form :deep([class*="text-green-"]) {
    color: #04391A;
}

@media (max-width: 480px) {
    .auth-card {
        padding: 24px;
    }
}
</style>
=======
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link :href="home()" class="flex flex-col items-center gap-2 font-medium">
                        <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                            <AppLogoIcon
                                class="size-9 fill-current text-[var(--foreground)] dark:text-white"
                            />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
