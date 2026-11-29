'use client';

import { useTranslations } from 'next-intl';
import { useEffect, useId, useState } from 'react';
import type { Locale } from '@/i18n/routing';
import {
  translate,
  type ProductVariant,
  type Translations,
} from '@/lib/types';
import { useCartStore } from '@/stores/cart';
import { useCartDrawer } from '@/stores/cartDrawer';
import { useCartHydrated } from '@/stores/useCartHydrated';
import { useVariantImage } from '@/stores/variantImage';
import Price from './Price';

interface AddToCartButtonProps {
  productId: number;
  slug: string;
  name: string;
  /** Both-language product name, stored on the cart line. */
  nameTranslations: Translations;
  priceBaisa: number;
  variants: ProductVariant[];
  inStock: boolean;
  locale: Locale;
  /** Primary image URL, shown in the cart drawer. */
  image?: string | null;
}

export default function AddToCartButton({
  productId,
  slug,
  name,
  nameTranslations,
  priceBaisa,
  variants,
  inStock,
  locale,
  image,
}: AddToCartButtonProps) {
  const t = useTranslations('product');
  const labelId = useId();
  const hydrated = useCartHydrated();
  const addItem = useCartStore((state) => state.addItem);
  const openDrawer = useCartDrawer((state) => state.setOpen);
  const showOptionImage = useVariantImage((state) => state.show);
  const clearOptionImage = useVariantImage((state) => state.clear);

  // Start on the first option that is still in stock.
  const [variantId, setVariantId] = useState<number | null>(
    (variants.find((item) => item.in_stock !== false) ?? variants[0])?.id ?? null,
  );
  const [added, setAdded] = useState(false);

  const variant = variants.find((item) => item.id === variantId);
  const canBuy = inStock && variant?.in_stock !== false;
  const linePrice = variant?.price_baisa ?? priceBaisa;
  const variantName = variant ? translate(variant.name, locale) : '';

  // The chosen option's photo fills the big gallery image; leaving the page
  // hands the gallery back to the product photos.
  useEffect(() => {
    showOptionImage(productId, variant?.image ?? null);
  }, [productId, variant?.image, showOptionImage]);
  useEffect(() => clearOptionImage, [clearOptionImage]);

  const choose = (option: ProductVariant) => {
    if (option.in_stock === false) return;
    setVariantId(option.id);
    setAdded(false);
  };

  const handleAdd = () => {
    const names: Translations = { ar: null, en: null };
    for (const lang of ['ar', 'en'] as const) {
      const base = translate(nameTranslations, lang);
      const option = variant ? translate(variant.name, lang) : '';
      names[lang] = option ? `${base} — ${option}` : base;
    }

    addItem({
      productId,
      variantId: variant?.id ?? null,
      name: variantName ? `${name} — ${variantName}` : name,
      priceBaisa: linePrice,
      qty: 1,
      slug,
      names,
      // The option's own photo, so the cart shows the colour/size bought.
      image: variant?.image ?? image ?? null,
    });
    setAdded(true);
    openDrawer(true);
  };

  // A single "Standard" option is not a choice worth showing.
  const showPicker = variants.length > 1 || variants.some((item) => item.image);

  return (
    <div className="flex flex-col gap-3">
      {showPicker && (
        <div className="flex flex-col gap-2">
          <p id={labelId} className="text-sm font-medium">
            {t('variant')}
            {variantName && <span className="font-semibold text-brand-green">: {variantName}</span>}
          </p>
          <div role="radiogroup" aria-labelledby={labelId} data-testid="variant-picker" className="flex flex-wrap gap-2">
            {variants.map((item) => {
              const label = translate(item.name, locale);
              const selected = item.id === variantId;
              const soldOut = item.in_stock === false;

              return (
                <button
                  key={item.id}
                  type="button"
                  role="radio"
                  aria-checked={selected}
                  aria-label={soldOut ? `${label} — ${t('outOfStock')}` : label}
                  title={soldOut ? `${label} — ${t('outOfStock')}` : label}
                  aria-disabled={soldOut}
                  data-variant-id={item.id}
                  onClick={() => choose(item)}
                  className={`relative overflow-hidden rounded-lg border-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-gold ${
                    selected
                      ? 'border-brand-green shadow-md shadow-brand-green/20'
                      : 'border-brand-sand hover:border-brand-gold'
                  } ${soldOut ? 'cursor-not-allowed opacity-40' : ''} ${
                    item.image ? 'size-16' : 'min-h-10 px-4 py-2 text-sm font-medium'
                  }`}
                >
                  {item.image ? (
                    // eslint-disable-next-line @next/next/no-img-element -- API-hosted images, origin is deploy-specific
                    <img src={item.image} alt="" className="size-full object-cover" />
                  ) : (
                    label
                  )}
                  {soldOut && (
                    // Diagonal strike: sold out, at a glance.
                    <span aria-hidden="true" className="pointer-events-none absolute inset-0 bg-[linear-gradient(to_top_right,transparent_calc(50%-1px),var(--color-zinc-500)_50%,transparent_calc(50%+1px))]" />
                  )}
                </button>
              );
            })}
          </div>
          {linePrice !== priceBaisa && (
            <Price baisa={linePrice} locale={locale} className="text-lg" />
          )}
        </div>
      )}

      <button
        type="button"
        data-testid="add-to-cart"
        onClick={handleAdd}
        // Wait for the persisted cart to load so a click can't overwrite it.
        disabled={!canBuy || !hydrated}
        className="rounded-md bg-brand-green px-6 py-3 font-semibold text-white transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-gold disabled:cursor-not-allowed disabled:opacity-50"
      >
        {canBuy ? t('addToCart') : t('outOfStock')}
      </button>

      <p role="status" className="min-h-5 text-sm text-brand-green">
        {added ? t('added') : ''}
      </p>
    </div>
  );
}
