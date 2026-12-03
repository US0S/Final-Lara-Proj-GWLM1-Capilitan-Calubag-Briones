import { createInertiaApp } from "@inertiajs/vue3";
<<<<<<< HEAD
import "../css/app.css";
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
import { initializeTheme } from "@/composables/useAppearance";
import AppLayout from "@/layouts/AppLayout.vue";
import AuthLayout from "@/layouts/AuthLayout.vue";
import SettingsLayout from "@/layouts/settings/Layout.vue";
import { initializeFlashToast } from "@/lib/flashToast";
<<<<<<< HEAD
import { ZiggyVue } from "../../vendor/tightenco/ziggy";
import type { DefineComponent } from "vue";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";
const pages = import.meta.glob<{ default: DefineComponent }>("./pages/**/*.vue");
=======

const appName = import.meta.env.VITE_APP_NAME || "Laravel";
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553

if (document.getElementById("app")) {
    void createInertiaApp({
        title: (title) => (title ? `${title} - ${appName}` : appName),
<<<<<<< HEAD
        resolve: async (name) => {
            const page = pages[`./pages/${name}.vue`];

            if (!page) {
                throw new Error(`Inertia page not found: ${name}`);
            }

            return (await page()).default;
        },
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
        layout: (name) => {
            switch (true) {
                case name === "Welcome":
                    return null;
<<<<<<< HEAD
                case name === "auth/TwoFactorChallenge":
                    return AuthLayout;
                case name.startsWith("auth/"):
                    return null;
=======
                case name.startsWith("auth/"):
                    return AuthLayout;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
                case name.startsWith("settings/"):
                case name.startsWith("teams/"):
                    return [AppLayout, SettingsLayout];
                default:
                    return AppLayout;
            }
        },
        withApp: (app) => {
<<<<<<< HEAD
            app.use(ZiggyVue);
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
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
