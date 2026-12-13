import { describe, expect, it } from "vitest";
import * as landing from "@/content/site/landing";
import * as legal from "@/content/site/legal";
import * as pricing from "@/content/site/pricing";
import * as products from "@/content/site/products";

const allCopy = JSON.stringify([landing, legal, pricing, products]);

/**
 * Regras de texto do CLAUDE.md da raiz: não prometer resultado financeiro e não chamar
 * receita atribuída de incremental. Falha se alguém colocar de volta as frases da v1.
 */
describe("textos do site", () => {
  it.each([
    /aumento médio/i,
    /\d+\s*%\s*(de|em)\s*(aumento|conversão)/i,
    /\d+k\+/i,
    /garantimos (aumento|resultado|vendas|faturamento)/i,
    /resultado garantido/i,
    /receita incremental garantida/i,
  ])("não contém promessa proibida %s", (forbidden) => {
    expect(allCopy).not.toMatch(forbidden);
  });

  it("deixa claro que receita atribuída não é a mesma coisa que receita causada", () => {
    expect(allCopy).toMatch(/Receita atribuída não é o mesmo/);
  });
});
