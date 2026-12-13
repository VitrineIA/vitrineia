import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { privacyPolicy, termsOfUse } from "@/content/site/legal";
import { LegalPage } from "../legal-page";

describe("LegalPage", () => {
  it.each([termsOfUse, privacyPolicy])("renderiza $title com todas as seções", (document) => {
    render(<LegalPage document={document} />);

    expect(screen.getByRole("heading", { level: 1, name: document.title })).toBeInTheDocument();
    expect(screen.getAllByRole("heading", { level: 2 })).toHaveLength(document.sections.length);
    expect(screen.getByText(`Última atualização: ${document.lastUpdated}`)).toBeInTheDocument();
  });

  it("descreve os produtos da v2 nos termos, não os da v1", () => {
    render(<LegalPage document={termsOfUse} />);

    expect(screen.getByText(/^Activate:/)).toBeInTheDocument();
    expect(screen.queryByText(/stories/i)).not.toBeInTheDocument();
  });
});
