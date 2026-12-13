/** Textos da landing que não são produto nem preço. */

export const navigation = [
  { label: "Produtos", href: "#produtos" },
  { label: "Como funciona", href: "#como-funciona" },
  { label: "Segurança", href: "#seguranca" },
  { label: "Planos", href: "#planos" },
  { label: "Dúvidas", href: "#duvidas" },
] as const;

export const hero = {
  badge: "Inteligência comercial para e-commerce",
  title: "Venda mais para quem",
  titleHighlight: "já conhece você",
  subtitle:
    "Descubra oportunidades na sua base, crie campanhas inteligentes e transforme relacionamento em novas vendas.",
  primaryCallToAction: "Conecte sua loja",
  secondaryCallToAction: "Conheça os produtos",
  notes: ["Começa pela Nuvemshop", "WhatsApp oficial", "Você aprova as regras"],
};

export const problem = {
  eyebrow: "O problema",
  title: "Você paga para conquistar o cliente.",
  titleHighlight: "E depois?",
  paragraphs: [
    "A maioria das lojas investe em mídia para trazer cada comprador e depois não volta a falar com ele. A base de clientes, que já confiou na sua marca, fica parada.",
    "A VitrineIA transforma os dados de clientes e pedidos que você já tem em três capacidades: ativar vendas, entender o negócio e fidelizar clientes.",
  ],
  points: [
    { title: "Pouca recompra", description: "Clientes compram uma vez e somem." },
    { title: "Comunicação genérica", description: "A mesma mensagem para todo mundo." },
    {
      title: "Pouca visibilidade",
      description: "Difícil saber quem está pronto para comprar de novo.",
    },
  ],
};

export const journey = [
  { title: "Crie sua conta", description: "Cadastro com e-mail ou Google, em poucos minutos." },
  {
    title: "Conecte sua loja",
    description: "Importamos clientes, pedidos e catálogo da Nuvemshop.",
  },
  {
    title: "Escolha o produto",
    description: "Comece pelo Activate e some os outros quando quiser.",
  },
  {
    title: "Converse com o agente",
    description:
      "Ele pergunta seus objetivos, limites de desconto, orçamento, horários e exclusões.",
  },
  {
    title: "Confirme as regras",
    description: "Você revisa um resumo da política. Sem confirmação, nada é enviado.",
  },
  {
    title: "Ative e acompanhe",
    description: "Pause, mude as regras ou passe para o modo manual a qualquer momento.",
  },
];

export const control = {
  eyebrow: "Controle e segurança",
  title: "A IA propõe.",
  titleHighlight: "Você autoriza.",
  subtitle:
    "As regras que protegem seus clientes não ficam a critério da IA: são verificadas pelo sistema antes de cada envio.",
  guardrails: [
    {
      title: "Consentimento e opt-out",
      description: "Só recebe mensagem quem pode receber. Quem sai, não volta a ser contatado.",
    },
    {
      title: "Frequência e horários",
      description: "Limite de contatos por cliente e janelas de envio que você define.",
    },
    {
      title: "Orçamento visível",
      description: "Custo estimado antes do envio e pausa automática quando o saldo acaba.",
    },
    {
      title: "Ofertas reais",
      description: "A IA não inventa descontos, estoque nem fatos. Só usa o que você autorizou.",
    },
    {
      title: "Sem mensagem duplicada",
      description: "A mesma oportunidade não gera contato repetido.",
    },
    { title: "Trilha de auditoria", description: "Cada decisão e cada envio ficam registrados." },
  ],
  modes: [
    {
      name: "Automático",
      description:
        "Padrão. Depois que você confirma as regras, campanhas dentro da política saem sozinhas.",
    },
    {
      name: "Manual",
      description: "Você aprova cada campanha antes do envio.",
    },
  ],
};

export const frequentlyAskedQuestions = [
  {
    question: "Com quais plataformas a VitrineIA funciona?",
    answer:
      "Começamos pela Nuvemshop. Outras plataformas, como a Shopify, entram depois que validarmos os dados e eventos de cada uma.",
  },
  {
    question: "A VitrineIA envia mensagens sem a minha autorização?",
    answer:
      "Não. No modo automático, só saem campanhas dentro das regras que você confirmou. No modo manual, você aprova cada campanha. Casos fora da política ficam bloqueados ou aguardam sua decisão.",
  },
  {
    question: "Quanto custam as mensagens do WhatsApp?",
    answer:
      "O WhatsApp oficial cobra pelas mensagens de campanha, e o custo estimado aparece antes de cada envio. Não prometemos envios ilimitados: você define o orçamento e as operações pausam quando ele acaba.",
  },
  {
    question: "Vocês garantem aumento de vendas?",
    answer:
      "Não. Mostramos pedidos e receita atribuídos às campanhas, com a regra de atribuição explicada. Receita atribuída não é o mesmo que receita adicional causada pela campanha, e deixamos essa diferença clara.",
  },
  {
    question: "Preciso contratar os três produtos?",
    answer:
      "Não. Activate, Intelligence e Club podem ser contratados separadamente. O Activate é o primeiro a ser lançado.",
  },
  {
    question: "Como meus dados e os dos meus clientes são tratados?",
    answer:
      "Seguimos a LGPD: cada loja tem seus dados isolados, o consentimento e o opt-out dos clientes são respeitados e não vendemos dados. Os detalhes estão na Política de Privacidade.",
  },
];

export const finalCallToAction = {
  title: "Pronto para vender de novo para quem já comprou?",
  subtitle: "Conecte sua loja e veja as oportunidades que já estão na sua base.",
  button: "Conecte sua loja",
};

export const footer = {
  tagline:
    "Inteligência, relacionamento e execução para transformar a base de clientes em novas vendas.",
};
