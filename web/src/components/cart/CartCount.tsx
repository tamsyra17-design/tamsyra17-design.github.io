'use client';

import { useTranslations } from 'next-intl';
import { useCartStore } from '@/stores/cart';
import { useCartHydrated } from '@/stores/useCartHydrated';

/** Live item count for the header cart link, read from the Zustand cart. */
export default function CartCount() {
  const t = useTranslations('cart');
  const hydrated = useCartHydrated();
  const count = useCartStore((state) =>
    state.items.reduce((sum, line) => sum + line.qty, 0),
  );
  const shown = hydrated ? count : 0;

  return (
    <>
      <span
        data-testid="cart-count"
        aria-hidden="true"
        className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-gold px-1.5 text-[0.7rem] font-bold tabular-nums text-white ring-2 ring-background"
      >
        {shown}
      </span>
      <span className="sr-only">{t('countLabel', { count: shown })}</span>
    </>
  );
}
