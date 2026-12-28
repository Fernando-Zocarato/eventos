import { rmSync } from "node:fs";
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
// A demonstração é só estática: arquivos do servidor PHP não vão para dist/.
const onlyStaticFiles = {
    name: "only-static-files",
    closeBundle() {
        for (const file of ["index.php", ".htaccess", "build", "hot", "storage", "favicon.ico"])
            rmSync(`dist/${file}`, { recursive: true, force: true });
    },
};
export default defineConfig(({ mode }) => ({
    plugins:
        mode === "demo"
            ? [vue(), onlyStaticFiles]
            : [
                  laravel({ input: ["resources/js/app.ts"], refresh: true }),
                  vue(),
              ],
    define: {
        "import.meta.env.VITE_DEMO_MODE": JSON.stringify(
            mode === "demo" ? "true" : "false",
        ),
    },
    server: { host: "0.0.0.0", allowedHosts: ["terminal.local"] },
    build:
        mode === "demo"
            ? { outDir: "dist", target: "es2020" }
            : { target: "es2020" },
}));
