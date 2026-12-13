import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { SiteHeader } from "../site-header";

describe("SiteHeader", () => {
  it("abre e fecha o menu mobile", async () => {
    const user = userEvent.setup();
    render(<SiteHeader />);

    const toggle = screen.getByRole("button", { name: "Abrir menu" });
    expect(toggle).toHaveAttribute("aria-expanded", "false");

    await user.click(toggle);
    expect(screen.getByRole("button", { name: "Fechar menu" })).toHaveAttribute(
      "aria-expanded",
      "true",
    );
    expect(screen.getByRole("navigation", { name: "Menu" })).toBeInTheDocument();

    await user.keyboard("{Escape}");
    expect(screen.queryByRole("navigation", { name: "Menu" })).not.toBeInTheDocument();
  });

  it("fecha o menu mobile ao escolher um link", async () => {
    const user = userEvent.setup();
    render(<SiteHeader />);

    await user.click(screen.getByRole("button", { name: "Abrir menu" }));
    const mobileMenu = screen.getByRole("navigation", { name: "Menu" });
    await user.click(mobileMenu.querySelector('a[href="/#planos"]')!);

    expect(screen.queryByRole("navigation", { name: "Menu" })).not.toBeInTheDocument();
  });

  it("usa âncoras a partir da home e links do painel", () => {
    render(<SiteHeader />);

    const mainNavigation = screen.getByRole("navigation", { name: "Principal" });
    expect(mainNavigation.querySelector('a[href="/#produtos"]')).not.toBeNull();
    expect(screen.getByRole("link", { name: "Entrar" })).toHaveAttribute(
      "href",
      "http://app.test/login",
    );
    expect(screen.getByRole("link", { name: "Criar conta" })).toHaveAttribute(
      "href",
      "http://app.test/cadastro",
    );
  });
});
