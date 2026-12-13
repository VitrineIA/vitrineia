import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Imagem Docker de produção usa o servidor standalone (ver Dockerfile, alvo `prod`).
  output: "standalone",
  reactStrictMode: true,
  poweredByHeader: false,
  // Logos e ícones são PNGs pequenos e estáticos; dispensa o otimizador (sharp).
  images: { unoptimized: true },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
