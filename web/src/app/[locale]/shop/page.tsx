import { hasLocale } from 'next-intl';
import { getTranslations, setRequestLocale } from 'next-intl/server';
import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import PageBanner from '@/components/layout/PageBanner';
import CategoryNav from '@/components/product/CategoryNav';
import Pagination, { parsePage } from '@/components/product/Pagination';
import ProductGrid, {
  ProductGridSkeleton,
} from '@/components/product/ProductGrid';
import { routing, type Locale } from '@/i18n/routing';
import { apiGet } from '@/lib/api';
import type { Category, Collection, Paginated, Product } from '@/lib/types';

type ShopPageProps = PageProps<'/[locale]/shop'>;

export default async function ShopPage({ params, searchParams }: ShopPageProps) {
  const { locale } = await params;

  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }

  setRequestLocale(locale);
  const t = await getTranslations('catalog');

  return (
    <section className="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
      <PageBanner title={t('shopTitle')} subtitle={t('shopSubtitle')} />

      {/* Catalog data (and the search term) are read per request and streamed in. */}
      <Suspense fallback={<ProductGridSkeleton />}>
        <ShopCatalog locale={locale} searchParams={searchParams} />
      </Suspense>
    </section>
  );
}

async function ShopCatalog({
  locale,
  searchParams,
}: {
  locale: Locale;
  searchParams: ShopPageProps['searchParams'];
}) {
  const t = await getTranslations('catalog');
  const search = await searchParams;
  const raw = search.q;
  const q = (Array.isArray(raw) ? raw[0] : raw)?.trim().slice(0, 100) ?? '';
  const page = parsePage(search.page);

  const [categories, products] = await Promise.all([
    apiGet<Collection<Category>>('/api/v1/categories'),
    apiGet<Paginated<Product>>('/api/v1/products', { q: q || undefined, page }),
  ]);

  return (
    <>
      <CategoryNav categories={categories.data} locale={locale} />
      {q && (
        <p data-testid="search-summary" className="text-brand-muted">
          {t('searchResults', { q, count: products.meta.total })}
        </p>
      )}
      <ProductGrid products={products.data} locale={locale} />
      <Pagination basePath="/shop" meta={products.meta} query={{ q: q || undefined }} />
    </>
  );
}
