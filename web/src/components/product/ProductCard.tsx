import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import type { Locale } from '@/i18n/routing';
import { translate, type Product } from '@/lib/types';
import Price from './Price';
import TiltCard from './TiltCard';

interface ProductCardProps {
  product: Product;
  locale: Locale;
}

export default function ProductCard({ product, locale }: ProductCardProps) {
  const t = useTranslations('catalog');
  const name = translate(product.name, locale);
  const summary = translate(product.short_description, locale);

  return (
    <TiltCard
      data-testid="product-card"
      className="group flex w-full flex-col overflow-hidden rounded-2xl border border-brand-border bg-brand-surface shadow-md shadow-brand-green/5 transition-all hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-green/15"
    >
      <Link
        href={`/products/${product.slug}`}
        className="flex flex-1 flex-col focus-visible:outline-2 focus-visible:outline-brand-gold"
      >
        <div className="brand-gradient relative aspect-[4/3] overflow-hidden">
          {product.image ? (
            // eslint-disable-next-line @next/next/no-img-element -- API-hosted images, origin is deploy-specific
            <img
              src={product.image}
              alt={name}
              loading="lazy"
              className="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
          ) : (
            <>
              <div
                aria-hidden="true"
                className="absolute inset-0 bg-[url('/hero-poster-light.svg')] bg-cover bg-center opacity-50"
              />
              <div
                aria-hidden="true"
                className="relative flex h-full w-full items-center justify-center text-7xl font-extrabold text-white/25 transition-transform duration-500 group-hover:scale-110"
              >
                {name.charAt(0)}
              </div>
            </>
          )}
          {product.is_rentable && (
            <span className="absolute top-3 start-3 rounded-full bg-gradient-to-b from-brand-gold-light to-brand-gold px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
              {t('rentable')}
            </span>
          )}
          {product.is_featured && (
            <span className="glass absolute top-3 end-3 rounded-full px-2.5 py-1 text-xs font-semibold text-white">
              {t('featured')}
            </span>
          )}
        </div>

        <div className="flex flex-1 flex-col gap-2 p-4">
          <h3 className="font-semibold text-foreground line-clamp-1 group-hover:text-brand-green dark:group-hover:text-brand-gold">
            {name}
          </h3>
          {summary && summary !== name && (
            <p className="line-clamp-2 text-sm text-brand-muted">{summary}</p>
          )}
          <div className="mt-auto flex items-center justify-between gap-2 pt-3">
            <Price baisa={product.price_baisa} locale={locale} className="text-lg" />
            {(!product.available_for_sale || product.in_stock === false) && (
              <span className="text-xs font-medium text-brand-muted">
                {t('outOfStock')}
              </span>
            )}
          </div>
        </div>
      </Link>
    </TiltCard>
  );
}
