import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";
import nextTs from "eslint-config-next/typescript";
import prettier from "eslint-config-prettier/flat";
import unicorn from "eslint-plugin-unicorn";

const eslintConfig = defineConfig([
  ...nextVitals,
  ...nextTs,
  prettier,
  {
    plugins: { unicorn },
    rules: {
      // Nomes descritivos (Object Calisthenics 6, "não abrevie"): res -> response, e -> event, cn -> classNames. Ver CLAUDE.md.
      "unicorn/name-replacements": [
        "error",
        {
          checkFilenames: false,
          allowList: {
            // Contratos do React/Next.js: o nome vem do framework, não é escolha nossa.
            props: true,
            params: true,
            searchParams: true,
          },
        },
      ],
      // Letras soltas (m, i, v, p...) também não: o nome diz o que a variável guarda.
      "id-length": [
        "error",
        {
          min: 3,
          properties: "never",
          exceptions: ["_", "id", "ip", "to", "ok", "on", "of", "is", "as", "at", "by", "me", "up"],
        },
      ],
      "@typescript-eslint/no-unused-vars": [
        "error",
        { argsIgnorePattern: "^_", varsIgnorePattern: "^_" },
      ],
      "no-restricted-globals": [
        "error",
        {
          name: "localStorage",
          message: "Use src/lib/storage.ts (nunca guarde tokens no localStorage).",
        },
      ],
      "no-restricted-properties": [
        "error",
        {
          object: "window",
          property: "localStorage",
          message: "Use src/lib/storage.ts (nunca guarde tokens no localStorage).",
        },
        {
          object: "window",
          property: "sessionStorage",
          message: "Tokens vivem só em memória (ADR 0005).",
        },
      ],
    },
  },
  {
    files: ["**/*.test.{ts,tsx}", "vitest.setup.ts"],
    rules: { "no-restricted-properties": "off", "no-restricted-globals": "off" },
  },
  globalIgnores([".next/**", "out/**", "build/**", "coverage/**", "next-env.d.ts"]),
]);

export default eslintConfig;
