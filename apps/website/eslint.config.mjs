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
      // Nomes descritivos (Object Calisthenics 6, "não abrevie"). Mesma regra do painel; ver CLAUDE.md da raiz.
      "unicorn/name-replacements": [
        "error",
        { checkFilenames: false, allowList: { props: true, params: true, searchParams: true } },
      ],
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
    },
  },
  globalIgnores([".next/**", "out/**", "build/**", "coverage/**", "next-env.d.ts"]),
]);

export default eslintConfig;
