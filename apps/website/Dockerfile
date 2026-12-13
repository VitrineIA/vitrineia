# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# base: Node 22 + pnpm via corepack
# ---------------------------------------------------------------------------
FROM node:22-alpine AS base
ENV PNPM_HOME=/pnpm \
    PATH=/pnpm:$PATH \
    NEXT_TELEMETRY_DISABLED=1 \
    COREPACK_ENABLE_DOWNLOAD_PROMPT=0
RUN apk add --no-cache libc6-compat && corepack enable
WORKDIR /var/www/website

# ---------------------------------------------------------------------------
# dev: o código é montado em /var/www/website (bind mount) e o node_modules fica
# num volume nomeado. Instala as dependências na subida se o volume estiver vazio.
# ---------------------------------------------------------------------------
FROM base AS dev
ENV NODE_ENV=development
EXPOSE 3000
CMD ["sh", "-c", "[ -d node_modules/.pnpm ] || pnpm install --frozen-lockfile; exec pnpm exec next dev --hostname 0.0.0.0 --port 3000"]

# ---------------------------------------------------------------------------
# deps / build: imagem de produção (servidor standalone do Next.js)
# ---------------------------------------------------------------------------
FROM base AS deps
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN --mount=type=cache,id=pnpm,target=/pnpm/store pnpm install --frozen-lockfile

FROM base AS build
ARG NEXT_PUBLIC_APP_URL=http://localhost:3000
ARG NEXT_PUBLIC_SITE_URL=http://localhost:3002
ENV NEXT_PUBLIC_APP_URL=$NEXT_PUBLIC_APP_URL \
    NEXT_PUBLIC_SITE_URL=$NEXT_PUBLIC_SITE_URL \
    NODE_ENV=production
COPY --from=deps /var/www/website/node_modules ./node_modules
COPY . .
RUN pnpm build

FROM node:22-alpine AS prod
ENV NODE_ENV=production \
    NEXT_TELEMETRY_DISABLED=1 \
    HOSTNAME=0.0.0.0 \
    PORT=3000
WORKDIR /var/www/website
RUN addgroup -S -g 1001 nodejs && adduser -S -u 1001 -G nodejs nextjs
COPY --from=build --chown=nextjs:nodejs /var/www/website/public ./public
COPY --from=build --chown=nextjs:nodejs /var/www/website/.next/standalone ./
COPY --from=build --chown=nextjs:nodejs /var/www/website/.next/static ./.next/static
USER nextjs
EXPOSE 3000
CMD ["node", "server.js"]
