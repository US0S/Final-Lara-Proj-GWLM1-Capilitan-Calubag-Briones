<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { home } from "@/routes";

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="auth-shell">
        <section class="auth-card">
            <Link :href="home()" class="auth-brand">
                <img
                    class="auth-brand-seal"
                    src="/images/barangay-bahaghari-logo.png"
                    alt="Barangay Bahaghari official seal"
                />
                <span class="auth-brand-copy">
                    <span class="auth-brand-name">Barangay Bahaghari</span>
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
    background: #ffffff;
    color: #04391a;
}

.auth-card {
    width: min(100%, 440px);
    padding: 32px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    background: #ffffff;
}

.auth-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 28px;
    color: #04391a;
    text-decoration: none;
}

.auth-brand-seal {
    display: block;
    width: 100px;
    height: 100px;
    flex: 0 0 100px;
    padding: 2px;
    border: 2px solid #d6a64f;
    border-radius: 50%;
    background: #ffffff;
    object-fit: cover;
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
    color: #04391a;
    font-size: 12px;
}

.auth-heading {
    margin-bottom: 24px;
}

.auth-heading h1 {
    margin: 0;
    color: #04391a;
    font-size: 22px;
    font-weight: 700;
}

.auth-heading p {
    margin: 8px 0 0;
    color: #04391a;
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
    color: #04391a;
}

.auth-form :deep(input:not([type="checkbox"])) {
    width: 100%;
    min-height: 44px;
    margin-top: 7px;
    padding: 10px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    background: #ffffff;
    color: #04391a;
    box-shadow: none;
}

.auth-form :deep(input[type="checkbox"]) {
    width: 16px;
    height: 16px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    accent-color: #04391a;
}

.auth-form :deep(input[type="checkbox"].remember-checkbox) {
    width: 18px;
    height: 18px;
    border-color: #9ca3af;
    appearance: auto;
    accent-color: #04391a;
    cursor: pointer;
}

.auth-form :deep(input[type="checkbox"].remember-checkbox:focus-visible) {
    outline: 2px solid #d6a64f;
    outline-offset: 2px;
}

.auth-form :deep(input:focus-visible) {
    border-color: #075227;
    outline: 2px solid #075227;
    outline-offset: 2px;
}

.auth-form :deep(a) {
    color: #04391a;
}

.auth-form :deep(a:hover) {
    color: #075227;
}

.auth-form :deep(button) {
    min-height: 42px;
    padding: 10px 16px;
    border: 0;
    border-radius: 6px;
    background: #04391a;
    color: #ffffff;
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
    color: #04391a;
}

@media (max-width: 480px) {
    .auth-card {
        padding: 24px;
    }
}
</style>
