import { ButtonLink } from "@/components/ui/button-link";
import { Container } from "@/components/ui/container";

export default function NotFound() {
  return (
    <Container className="pt-40 pb-32 text-center">
      <p className="text-sm font-semibold text-primary">404</p>
      <h1 className="mt-2 text-4xl font-extrabold tracking-tight">Página não encontrada</h1>
      <p className="mt-4 text-muted">O endereço pode ter mudado ou não existir mais.</p>
      <ButtonLink href="/" className="mt-8">
        Voltar para o início
      </ButtonLink>
    </Container>
  );
}
