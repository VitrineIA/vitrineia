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
WORKDIR /var/www/app

# ---------------------------------------------------------------------------
# dev: o código é montado em /var/www/app (bind mount) e o node_modules fica
# num volume nomeado. Instala as dependências na subida se o volume estiver vazio.
# ---------------------------------------------------------------------------
FROM base AS dev
ENV NODE_ENV=development
EXPOSE 3000
CMD ["sh", "-c", "[ -d node_modules/.pnpm ] || pnpm install --frozen-lockfile; exec pnpm dev --hostname 0.0.0.0 --port 3000"]

# ---------------------------------------------------------------------------
# deps / build: imagem de produção (servidor standalone do Next.js)
# ---------------------------------------------------------------------------
FROM base AS deps
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN --mount=type=cache,id=pnpm,target=/pnpm/store pnpm install --frozen-lockfile

FROM base AS build
ARG NEXT_PUBLIC_API_URL=http://localhost:8000
ARG NEXT_PUBLIC_SITE_URL=http://localhost:3000
ENV NEXT_PUBLIC_API_URL=$NEXT_PUBLIC_API_URL \
    NEXT_PUBLIC_SITE_URL=$NEXT_PUBLIC_SITE_URL \
    NODE_ENV=production
COPY --from=deps /var/www/app/node_modules ./node_modules
COPY . .
RUN pnpm build

FROM node:22-alpine AS prod
ENV NODE_ENV=production \
    NEXT_TELEMETRY_DISABLED=1 \
    HOSTNAME=0.0.0.0 \
    PORT=3000
WORKDIR /var/www/app
RUN addgroup -S -g 1001 nodejs && adduser -S -u 1001 -G nodejs nextjs
COPY --from=build --chown=nextjs:nodejs /var/www/app/public ./public
COPY --from=build --chown=nextjs:nodejs /var/www/app/.next/standalone ./
COPY --from=build --chown=nextjs:nodejs /var/www/app/.next/static ./.next/static
USER nextjs
EXPOSE 3000
CMD ["node", "server.js"]
