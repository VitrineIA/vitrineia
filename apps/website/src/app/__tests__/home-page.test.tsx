import { render, screen, within } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { navigation } from "@/content/landing";
import { products } from "@/content/products";
import HomePage from "../page";

describe("HomePage", () => {
  it("tem um único h1 com a promessa da v2", () => {
    render(<HomePage />);

    const headings = screen.getAllByRole("heading", { level: 1 });
    expect(headings).toHaveLength(1);
    expect(headings[0]).toHaveTextContent("Venda mais para quem já conhece você");
  });

  it("tem uma seção para cada âncora do menu", () => {
    const { container } = render(<HomePage />);

    for (const item of navigation) {
      expect(container.querySelector(item.href), item.href).not.toBeNull();
    }
  });

  it("leva o CTA principal ao cadastro do painel", () => {
    render(<HomePage />);

    const callsToAction = screen.getAllByRole("link", { name: /conecte sua loja/i });
    expect(callsToAction.length).toBeGreaterThan(0);
    for (const link of callsToAction) {
      expect(link).toHaveAttribute("href", "http://app.test/cadastro");
    }
  });

  it("apresenta os três produtos, com o Activate como primeiro lançamento", () => {
    render(<HomePage />);

    const productsSection = screen.getByRole("region", { name: /^três produtos/i });
    for (const product of products) {
      expect(
        within(productsSection).getByRole("heading", { level: 3, name: product.name }),
      ).toBeInTheDocument();
    }
    const activate = within(productsSection).getByRole("article", { name: "Activate" });
    expect(within(activate).getByText("Primeiro lançamento")).toBeInTheDocument();
    const club = within(productsSection).getByRole("article", { name: "Club" });
    expect(within(club).getByText("Em breve")).toBeInTheDocument();
  });

  it("mostra os preços do Activate e o Intelligence sem preço", () => {
    render(<HomePage />);

    const pricingSection = screen.getByRole("region", { name: /preços acessíveis/i });
    for (const price of ["R$ 99", "R$ 199", "R$ 399"]) {
      expect(within(pricingSection).getAllByText(price).length).toBeGreaterThan(0);
    }
    expect(within(pricingSection).getByText("Preço a definir")).toBeInTheDocument();
  });

  it("marca o exemplo como ilustrativo", () => {
    render(<HomePage />);

    expect(screen.getByText(/os números são ilustrativos/i)).toBeInTheDocument();
  });
});
