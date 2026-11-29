'use client';

import { useTranslations } from 'next-intl';
import { useCartDrawer } from '@/stores/cartDrawer';
import CartCount from './CartCount';

/** Header cart button: opens the slide-out cart. */
export default function CartButton() {
  const t = useTranslations('cart');
  const setOpen = useCartDrawer((state) => state.setOpen);

  return (
    <button
      type="button"
      onClick={() => setOpen(true)}
      aria-label={t('openCart')}
      aria-haspopup="dialog"
      className="relative grid size-[42px] place-items-center rounded-full border border-brand-green bg-brand-green text-white shadow-sm transition-transform hover:-translate-y-0.5"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true" className="size-5 fill-none stroke-current stroke-2">
        <path d="M6 7h12l-1 13H7L6 7Z" strokeLinejoin="round" />
        <path d="M9 7a3 3 0 0 1 6 0" strokeLinecap="round" />
      </svg>
      <span className="absolute -top-1 -end-1">
        <CartCount />
      </span>
    </button>
  );
}
