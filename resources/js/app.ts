import { createInertiaApp } from "@inertiajs/vue3";
import "../css/app.css";
import { initializeTheme } from "@/composables/useAppearance";
import AppLayout from "@/layouts/AppLayout.vue";
import AuthLayout from "@/layouts/AuthLayout.vue";
import SettingsLayout from "@/layouts/settings/Layout.vue";
import { initializeFlashToast } from "@/lib/flashToast";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";
import type { DefineComponent } from "vue";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";
const pages = import.meta.glob<{ default: DefineComponent }>("./pages/**/*.vue");

if (document.getElementById("app")) {
    void createInertiaApp({
        title: (title) => (title ? `${title} - ${appName}` : appName),
        resolve: async (name) => {
            const page = pages[`./pages/${name}.vue`];

            if (!page) {
                throw new Error(`Inertia page not found: ${name}`);
            }

            return (await page()).default;
        },
        layout: (name) => {
            switch (true) {
                case name === "Welcome":
                    return null;
                case name === "auth/TwoFactorChallenge":
                    return AuthLayout;
                case name.startsWith("auth/"):
                    return null;
                case name.startsWith("settings/"):
                case name.startsWith("teams/"):
                    return [AppLayout, SettingsLayout];
                default:
                    return AppLayout;
            }
        },
        withApp: (app) => {
            app.use(ZiggyVue);
            app.directive("focus", {
                mounted: (el: HTMLElement, shouldFocus) => {
                    if (shouldFocus.value !== false) {
                        el.focus();
                    }
                },
            });
        },
        progress: {
            color: "#4B5563",
        },
    });

    initializeTheme();
    initializeFlashToast();
}
