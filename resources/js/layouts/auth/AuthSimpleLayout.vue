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
        <div class="auth-content">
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

            <p class="auth-footer">Secure access for authorized barangay personnel</p>
        </div>
    </main>
</template>

<style scoped>
.auth-shell {
    display: flex;
    min-height: 100svh;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: radial-gradient(ellipse at 15% 0%, rgb(16 185 129 / 8%), transparent 38%), #f5f7f6;
    color: #0f172a;
}

.auth-content {
    display: flex;
    width: min(100%, 480px);
    flex-direction: column;
    align-items: center;
    gap: 24px;
}

.auth-card {
    width: 100%;
    padding: clamp(32px, 5vw, 44px);
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #ffffff;
    box-shadow: 0 20px 50px rgb(15 23 42 / 7%);
}

.auth-brand {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    margin-bottom: 32px;
    color: #0f172a;
    text-decoration: none;
}

.auth-brand:focus-visible {
    border-radius: 8px;
    outline: 3px solid rgb(4 120 87 / 24%);
    outline-offset: 5px;
}

.auth-brand-seal {
    display: block;
    width: min(38vw, 152px);
    height: auto;
    aspect-ratio: 1;
    flex: 0 0 auto;
    padding: 2px;
    border: 1px solid #d6a64f;
    border-radius: 50%;
    background: #ffffff;
    object-fit: contain;
}

.auth-brand-copy {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
    text-align: center;
}

.auth-brand-name {
    font-size: 17px;
    font-weight: 700;
}

.auth-brand-caption {
    color: #64748b;
    font-size: 13px;
}

.auth-heading {
    margin-bottom: 28px;
}

.auth-heading h1 {
    margin: 0;
    color: #0f172a;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.025em;
}

.auth-heading p {
    margin: 10px 0 0;
    color: #64748b;
    font-size: 15px;
    line-height: 1.65;
}

.auth-form :deep(form) {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.auth-form :deep(form > div) {
    margin-top: 0;
}

.auth-form :deep(label),
.auth-form :deep(label span) {
    color: #334155;
    font-size: 14px;
    font-weight: 500;
}

.auth-form :deep(input:not([type="checkbox"])) {
    width: 100%;
    min-height: 50px;
    margin-top: 8px;
    padding: 12px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 2px rgb(15 23 42 / 4%);
}

.auth-form :deep(input[type="checkbox"]) {
    width: 16px;
    height: 16px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    accent-color: #047857;
}

.auth-form :deep(input[type="checkbox"].remember-checkbox) {
    width: 18px;
    height: 18px;
    border-color: #94a3b8;
    appearance: auto;
    accent-color: #047857;
    cursor: pointer;
}

.auth-form :deep(input[type="checkbox"].remember-checkbox:focus-visible) {
    outline: 2px solid #047857;
    outline-offset: 2px;
}

.auth-form :deep(input:focus-visible) {
    border-color: #047857;
    outline: 3px solid rgb(4 120 87 / 18%);
    outline-offset: 1px;
}

.auth-form :deep(a) {
    color: #047857;
}

.auth-form :deep(a:hover) {
    color: #065f46;
}

.auth-form :deep(button) {
    min-height: 48px;
    padding: 12px 20px;
    border: 0;
    border-radius: 10px;
    background: #047857;
    color: #ffffff;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    transition:
        background-color 150ms ease,
        transform 150ms ease;
    cursor: pointer;
}

.auth-form :deep(button:hover) {
    background: #065f46;
}

.auth-form :deep(button:active) {
    transform: translateY(1px);
}

.auth-form :deep(button:focus-visible) {
    outline: 3px solid rgb(4 120 87 / 24%);
    outline-offset: 3px;
}

.auth-form :deep([class*="text-red-"]) {
    color: #b91c1c;
}

.auth-form :deep([class*="text-green-"]) {
    color: #047857;
}

@media (max-width: 480px) {
    .auth-shell {
        padding: 28px 16px;
    }

    .auth-content {
        gap: 20px;
    }

    .auth-card {
        padding: 26px 22px;
    }

    .auth-brand-seal {
        width: min(38vw, 128px);
    }
}

.auth-footer {
    margin: 0;
    color: #64748b;
    font-size: 13px;
    text-align: center;
}
</style>
