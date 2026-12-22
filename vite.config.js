import tailwindcss from "@tailwindcss/vite";
import vue from "@vitejs/plugin-vue";
import { resolve } from "node:path";
import { defineConfig } from "vite";

export default defineConfig({
    plugins: [vue(), tailwindcss()],

    define: {
        "process.env.NODE_ENV": JSON.stringify("production"),
    },

    build: {
        outDir: resolve(import.meta.dirname, "dist"),
        emptyOutDir: true,
        target: "es2022",
        minify: true,
        lib: {
            entry: resolve(import.meta.dirname, "resources/js/tool.js"),
            name: "tool",
            formats: ["umd"],
            fileName: () => "js/tool.js",
            cssFileName: "css/tool",
        },
        rollupOptions: {
            external: ["vue", "Nova", "LaravelNova"],
            output: {
                globals: {
                    vue: "Vue",
                    nova: "Nova",
                    "laravel-nova": "LaravelNova",
                },
            },
        },
    },
});
