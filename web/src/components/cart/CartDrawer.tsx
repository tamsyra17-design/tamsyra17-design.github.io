'use client';

import { useLocale, useTranslations } from 'next-intl';
import { useEffect, useRef } from 'react';
import Money from '@/components/product/Money';
import { Link, usePathname } from '@/i18n/navigation';
import type { Locale } from '@/i18n/routing';
import { MAX_QTY, useCartStore } from '@/stores/cart';
import { useCartDrawer } from '@/stores/cartDrawer';
import { useCartHydrated } from '@/stores/useCartHydrated';
import { lineName } from './CartLine';

const stepButton =
  'grid size-8 place-items-center text-base font-semibold transition-colors hover:bg-brand-sand disabled:cursor-not-allowed disabled:opacity-40';

/** Slide-out cart from the end side; opens when a product is added or from the header. */
export default function CartDrawer() {
  const t = useTranslations('cart');
  const locale = useLocale() as Locale;
  const pathname = usePathname();
  const hydrated = useCartHydrated();
  const open = useCartDrawer((state) => state.open);
  const setOpen = useCartDrawer((state) => state.setOpen);
  const items = useCartStore((state) => state.items);
  const setQty = useCartStore((state) => state.setQty);
  const removeItem = useCartStore((state) => state.removeItem);
  const closeRef = useRef<HTMLButtonElement>(null);

  const lines = hydrated ? items : [];
  const count = lines.reduce((sum, line) => sum + line.qty, 0);
  const subtotal = lines.reduce((sum, line) => sum + line.priceBaisa * line.qty, 0);

  // Close on navigation (e.g. "View cart", "Checkout" or a product link).
  useEffect(() => {
    setOpen(false);
  }, [pathname, setOpen]);

  useEffect(() => {
    if (!open) return;
    closeRef.current?.focus();
    const onKey = (event: KeyboardEvent) => event.key === 'Escape' && setOpen(false);
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKey);
    return () => {
      document.body.style.overflow = overflow;
      window.removeEventListener('keydown', onKey);
    };
  }, [open, setOpen]);

  return (
    <div aria-hidden={!open} inert={!open} className={`fixed inset-0 z-[60] ${open ? '' : 'pointer-events-none'}`}>
      <div
        onClick={() => setOpen(false)}
        className={`absolute inset-0 bg-brand-ink/45 backdrop-blur-[2px] transition-opacity duration-300 ${open ? 'opacity-100' : 'opacity-0'}`}
      />

      <aside
        role="dialog"
        aria-modal="true"
        aria-labelledby="cart-drawer-title"
        data-testid="cart-drawer"
        className={`absolute inset-y-0 end-0 flex w-full max-w-[400px] flex-col bg-background shadow-2xl transition-transform duration-300 ease-[cubic-bezier(.22,1,.36,1)] ${
          open ? 'translate-x-0' : 'ltr:translate-x-full rtl:-translate-x-full'
        }`}
      >
        <header className="flex items-center justify-between gap-3 border-b border-brand-border px-5 py-4">
          <h2 id="cart-drawer-title" className="flex items-center gap-2 text-2xl font-bold text-brand-green dark:text-white">
            {t('title')}
            <span className="grid h-6 min-w-6 place-items-center rounded-full bg-brand-gold px-1.5 font-sans text-xs font-bold text-white">
              {count}
            </span>
          </h2>
          <button
            ref={closeRef}
            type="button"
            onClick={() => setOpen(false)}
            aria-label={t('close')}
            className="grid size-10 place-items-center rounded-full border border-brand-border bg-white/80 text-xl text-brand-ink transition-colors hover:border-brand-gold dark:bg-white/10 dark:text-white"
          >
            ×
          </button>
        </header>

        {lines.length === 0 ? (
          <div className="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
            <p className="text-brand-muted">{t('empty')}</p>
            <button
              type="button"
              onClick={() => setOpen(false)}
              className="rounded-full border-2 border-brand-green px-6 py-2 font-semibold text-brand-green hover:bg-brand-green hover:text-white"
            >
              {t('continueShopping')}
            </button>
          </div>
        ) : (
          <>
            <ul className="flex-1 divide-y divide-brand-border overflow-y-auto px-5">
              {lines.map((item) => {
                const name = lineName(item, locale);
                return (
                  <li key={`${item.productId}-${item.variantId}`} data-testid="drawer-line" className="flex gap-3 py-4">
                    <div className="brand-gradient grid size-20 shrink-0 place-items-center overflow-hidden rounded-xl text-2xl font-extrabold text-white/40">
                      {item.image ? (
                        // eslint-disable-next-line @next/next/no-img-element -- API-hosted image, origin is deploy-specific
                        <img src={item.image} alt="" className="h-full w-full object-cover" />
                      ) : (
                        name.charAt(0)
                      )}
                    </div>
                    <div className="flex min-w-0 flex-1 flex-col gap-2">
                      <div className="flex items-start justify-between gap-2">
                        {item.slug ? (
                          <Link href={`/products/${item.slug}`} className="line-clamp-2 font-semibold hover:text-brand-green">
                            {name}
                          </Link>
                        ) : (
                          <span className="line-clamp-2 font-semibold">{name}</span>
                        )}
                        <button
                          type="button"
                          aria-label={t('removeLabel', { name })}
                          onClick={() => removeItem(item.productId, item.variantId)}
                          className="shrink-0 text-lg leading-none text-brand-muted hover:text-red-700"
                        >
                          ×
                        </button>
                      </div>
                      <div className="flex items-center justify-between gap-2">
                        <div role="group" aria-label={t('quantity')} className="flex items-center rounded-full border border-brand-border bg-white/70 dark:bg-white/10">
                          <button
                            type="button"
                            aria-label={t('decrease', { name })}
                            onClick={() => setQty(item.productId, item.variantId, item.qty - 1)}
                            disabled={item.qty <= 1}
                            className={`${stepButton} rounded-s-full`}
                          >
                            −
                          </button>
                          <output aria-live="polite" className="min-w-7 text-center text-sm tabular-nums">
                            {item.qty}
                          </output>
                          <button
                            type="button"
                            aria-label={t('increase', { name })}
                            onClick={() => setQty(item.productId, item.variantId, item.qty + 1)}
                            disabled={item.qty >= MAX_QTY}
                            className={`${stepButton} rounded-e-full`}
                          >
                            +
                          </button>
                        </div>
                        <Money baisa={item.priceBaisa * item.qty} locale={locale} className="font-semibold text-brand-green dark:text-brand-gold-light" />
                      </div>
                    </div>
                  </li>
                );
              })}
            </ul>

            <footer className="flex flex-col gap-3 border-t border-brand-border bg-white/60 px-5 py-4 dark:bg-white/5">
              <div className="flex items-center justify-between text-lg font-bold">
                <span>{t('subtotal')}</span>
                <Money baisa={subtotal} locale={locale} />
              </div>
              <p className="text-xs text-brand-muted">
                {t('shipping')}: {t('shippingAtCheckout')}
              </p>
              <Link
                href="/checkout"
                data-font="button"
                className="rounded-full bg-brand-green px-6 py-3 text-center font-semibold text-white shadow-md transition-transform hover:-translate-y-0.5"
              >
                {t('checkout')}
              </Link>
              <Link
                href="/cart"
                data-font="button"
                className="rounded-full border-2 border-brand-gold px-6 py-2.5 text-center font-semibold text-brand-gold transition-colors hover:bg-brand-gold hover:text-white"
              >
                {t('viewCart')}
              </Link>
            </footer>
          </>
        )}
      </aside>
    </div>
  );
}
