/**
 * Preços de lançamento (documento de produto, "Estratégia de preços", 12/12/2026).
 * Ainda em validação: mude aqui e o site inteiro acompanha. Não publique o pacote completo
 * enquanto ele não tiver preço definido.
 */

export type PriceTier = {
  name: string;
  monthlyPrice: number;
  allowance: string;
};

export type ProductPricing = {
  product: string;
  summary: string;
  tiers: PriceTier[];
  /** Texto exibido quando ainda não há preço (ex.: "Preço a definir"). */
  pendingPriceLabel?: string;
  note: string;
  highlighted: boolean;
};

export const pricing: ProductPricing[] = [
  {
    product: "Activate",
    summary: "Mesmas funcionalidades em todas as faixas; muda a franquia mensal de campanhas.",
    tiers: [
      { name: "Essencial", monthlyPrice: 99, allowance: "Franquia de entrada" },
      { name: "Crescimento", monthlyPrice: 199, allowance: "Franquia intermediária" },
      { name: "Escala", monthlyPrice: 399, allowance: "Franquia ampliada" },
    ],
    note: "Custo das mensagens do WhatsApp mostrado antes de cada envio. Sem envios ilimitados.",
    highlighted: true,
  },
  {
    product: "Intelligence",
    summary: "Faixas por franquia de análises, com as mesmas funcionalidades.",
    tiers: [],
    pendingPriceLabel: "Preço a definir",
    note: "Em breve. Avisaremos quem já tiver conta.",
    highlighted: false,
  },
  {
    product: "Club",
    summary: "Portal, feed, benefícios e eventos para os membros do clube da sua loja.",
    tiers: [{ name: "Lançamento", monthlyPrice: 99, allowance: "Preço de lançamento" }],
    note: "Em breve. O preço de lançamento pode mudar depois do piloto.",
    highlighted: false,
  },
];

export const pricingDisclaimer =
  "Preços de lançamento em reais, por mês, sujeitos a alteração. Créditos extras podem ser comprados quando a franquia acabar; ao esgotar o saldo, as operações pagas pausam até você recarregar ou mudar de faixa.";

const currencyFormatter = new Intl.NumberFormat("pt-BR", {
  style: "currency",
  currency: "BRL",
  maximumFractionDigits: 0,
});

export function formatMonthlyPrice(value: number) {
  return currencyFormatter.format(value);
}
