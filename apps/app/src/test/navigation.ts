import { vi } from "vitest";

/** Estado compartilhado do mock de `next/navigation` (ver `vi.mock` nos testes). */
export const navigation = {
  pathname: "/",
  searchParams: new URLSearchParams(),
  params: {} as Record<string, string>,
  router: {
    push: vi.fn(),
    replace: vi.fn(),
    back: vi.fn(),
    refresh: vi.fn(),
    prefetch: vi.fn(),
  },
  reset() {
    this.pathname = "/";
    this.searchParams = new URLSearchParams();
    this.params = {};
    Object.values(this.router).forEach((mockFunction) => mockFunction.mockReset());
  },
};

export const navigationMock = {
  usePathname: () => navigation.pathname,
  useSearchParams: () => navigation.searchParams,
  useParams: () => navigation.params,
  useRouter: () => navigation.router,
  redirect: vi.fn(),
  notFound: vi.fn(),
};
