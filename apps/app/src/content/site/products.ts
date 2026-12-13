/**
 * Os três produtos da VitrineIA (documento de produto no Notion, seção 2).
 * Texto em pt-BR, sem prometer resultado: "receita atribuída" não é "receita incremental".
 */

export type ProductSlug = "activate" | "intelligence" | "club";

export type ProductAvailability = "first-launch" | "coming-soon";

export type Product = {
  slug: ProductSlug;
  name: string;
  tagline: string;
  question: string;
  description: string;
  capabilities: string[];
  availability: ProductAvailability;
};

export const availabilityLabels: Record<ProductAvailability, string> = {
  "first-launch": "Primeiro lançamento",
  "coming-soon": "Em breve",
};

export const products: Product[] = [
  {
    slug: "activate",
    name: "Activate",
    tagline: "Ativar vendas",
    question: "Como vender mais para estes clientes agora?",
    description:
      "Encontra oportunidades de recompra na sua base e executa campanhas pelo WhatsApp oficial, dentro das regras que você aprovou.",
    capabilities: [
      "Oportunidades individuais e por segmento: inativos, compra única, janela de recompra",
      "Mensagens sugeridas pela IA, com ofertas que você autorizou",
      "Modo automático com regras confirmadas, ou aprovação campanha a campanha",
      "Entregas, respostas, pedidos atribuídos e custos em um só lugar",
    ],
    availability: "first-launch",
  },
  {
    slug: "intelligence",
    name: "Intelligence",
    tagline: "Entender o negócio",
    question: "O que está acontecendo na loja e por quê?",
    description:
      "Um analista com IA que acompanha a saúde comercial da loja, investiga mudanças e recomenda decisões. Não dispara campanhas.",
    capabilities: [
      "Faturamento, ticket médio, recorrência e produtos comparados por período",
      "Perguntas em linguagem natural, com respostas que mostram métricas e período",
      "Alertas de mudanças relevantes e relatório semanal",
      "Hipóteses com evidências, sem confundir correlação com causa",
    ],
    availability: "coming-soon",
  },
  {
    slug: "club",
    name: "Club",
    tagline: "Fidelizar clientes",
    question: "Como manter meus clientes por perto?",
    description:
      "O clube de relacionamento da sua loja: portal próprio com feed pesquisável, benefícios e eventos, e novidades avisadas pelo WhatsApp.",
    capabilities: [
      "Portal com a identidade da loja em suamarca.club.vitrineia.app",
      "Feed com novidades, dicas e lançamentos, público ou exclusivo para membros",
      "Cupons, brindes e eventos com regras e validade",
      "Adesão voluntária, com consentimento registrado",
    ],
    availability: "coming-soon",
  },
];

/** "Um exemplo, três produtos": a loja é fictícia e os números são ilustrativos. */
export const exampleStore = {
  name: "Bella Cosméticos",
  situations: [
    {
      product: "activate" as const,
      situation: "38 clientes estão há 90 dias sem comprar",
      outcome:
        "O Activate encontra quem pode receber mensagem, prepara a campanha e envia dentro das regras aprovadas.",
    },
    {
      product: "intelligence" as const,
      situation: "A receita caiu 20% no período",
      outcome:
        "O Intelligence investiga os indicadores e mostra quais categorias e clientes explicam a queda.",
    },
    {
      product: "club" as const,
      situation: "A loja quer motivar novas visitas e compras",
      outcome:
        "O Club publica novidades, benefícios e lives no portal da loja e avisa os membros pelo WhatsApp.",
    },
  ],
};

export function findProduct(slug: ProductSlug): Product {
  const product = products.find((candidate) => candidate.slug === slug);
  if (!product) {
    throw new Error(`Produto desconhecido: ${slug}`);
  }
  return product;
}
