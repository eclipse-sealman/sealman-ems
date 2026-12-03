import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";
import symfonyPlugin from "vite-plugin-symfony";

// https://vite.dev/config/
export default defineConfig({
    base: "/app/",
    plugins: [react(), symfonyPlugin()],
    server: {
        cors: true,
    },
    resolve: {
        alias: {
            "~app": import.meta.dirname + "/src/js",
            "~translations": import.meta.dirname + "/src/translations",
            "~assets": import.meta.dirname + "/src/assets",
            "~images": import.meta.dirname + "/src/assets/images",
        },
    },
    build: {
        outDir: "../public/app",
        emptyOutDir: true,
        rolldownOptions: {
            input: {
                app: "./src/js/index.tsx",
            },
        },
    },
});
