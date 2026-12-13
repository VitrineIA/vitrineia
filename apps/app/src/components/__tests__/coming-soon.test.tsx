import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { ComingSoon } from "@/components/coming-soon";

describe("ComingSoon", () => {
  it("mostra o produto acima do título da tela", () => {
    render(<ComingSoon product="activate" title="Campanhas" description="Descrição" />);
    const heading = screen.getByRole("heading", { level: 1, name: "Campanhas" });
    expect(heading.previousElementSibling).toHaveTextContent("Activate");
    expect(screen.getByText("Em breve")).toBeInTheDocument();
  });

  it("não mostra produto quando a tela não pertence a um", () => {
    render(<ComingSoon title="Clientes" description="Descrição" />);
    expect(
      screen.getByRole("heading", { level: 1, name: "Clientes" }).previousElementSibling,
    ).toBeNull();
  });
});
