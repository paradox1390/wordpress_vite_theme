import { glob } from "glob";
import { resolve } from "path";
import { defineConfig } from "vite";

export default defineConfig({
  base: "./",
  plugins: [
    {
      handleHotUpdate({ file, server }) {
        if (file.endsWith(".php")) {
          server.ws.send({ type: "full-reload", path: "*" });
        }
      },
    },
  ],
  css: {
    devSourcemap: true,
  },
  build: {
    manifest: true,
    outDir: resolve(__dirname, "assets/dist/"),
    assetsInlineLimit: 0,
    rollupOptions: {
      input: {
        // Change the key to the full path so that it matches the DEV mode
        "assets/src/js/main.js": resolve(__dirname, "assets/src/js/main.js"),

        // Dynamic SCSS search
        ...(() => {
          const entries = {};
          const files = glob.sync("assets/src/scss/[!_]*.scss", {
            cwd: __dirname,
          });
          for (const file of files) {
            // Make the key universal (replace \ with / for Windows)
            const key = file.replace(/\\/g, "/");
            entries[key] = resolve(__dirname, file);
          }
          return entries;
        })(),
      },
      output: {
        // We keep the folder structure in dist
        entryFileNames: "js/[name]-[hash].js",
        chunkFileNames: "js/[name]-[hash].js",
        assetFileNames: (assetInfo) => {
          const name = assetInfo.name || "";
          if (name.endsWith(".css")) return "css/[name]-[hash].[ext]";
          if (/\.(woff2?|ttf|eot)$/.test(name))
            return "fonts/[name]-[hash].[ext]";
          if (/\.(png|jpe?g|gif|svg|webp)$/.test(name))
            return "img/[name]-[hash].[ext]";
          return "assets/[name]-[hash].[ext]";
        },
      },
    },
  },
  server: {
    cors: true,
    strictPort: true,
    port: 5173,
  },
});
