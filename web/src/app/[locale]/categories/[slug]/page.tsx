import { hasLocale } from 'next-intl';
import { setRequestLocale } from 'next-intl/server';
import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import PageBanner from '@/components/layout/PageBanner';
import CategoryNav from '@/components/product/CategoryNav';
import Pagination, { parsePage } from '@/components/product/Pagination';
import ProductGrid, {
  ProductGridSkeleton,
} from '@/components/product/ProductGrid';
import { routing } from '@/i18n/routing';
import { apiGet } from '@/lib/api';
import {
  translate,
  type Category,
  type Collection,
  type Paginated,
  type Product,
} from '@/lib/types';

type CategoryPageProps = PageProps<'/[locale]/categories/[slug]'>;

export default function CategoryPage({ params, searchParams }: CategoryPageProps) {
  // The slug is only known at request time, so the whole body streams.
  return (
    <section className="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
      <Suspense fallback={<ProductGridSkeleton />}>
        <CategoryCatalog params={params} searchParams={searchParams} />
      </Suspense>
    </section>
  );
}

async function CategoryCatalog({
  params,
  searchParams,
}: Pick<CategoryPageProps, 'params' | 'searchParams'>) {
  const { locale, slug } = await params;
  const page = parsePage((await searchParams).page);

  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }

  setRequestLocale(locale);

  const [categories, products] = await Promise.all([
    apiGet<Collection<Category>>('/api/v1/categories'),
    apiGet<Paginated<Product>>('/api/v1/products', { category: slug, page }),
  ]);

  const category = categories.data.find((item) => item.slug === slug);

  if (!category) {
    notFound();
  }

  return (
    <>
      <PageBanner title={translate(category.name, locale)} />
      <CategoryNav
        categories={categories.data}
        locale={locale}
        activeSlug={slug}
      />
      <ProductGrid products={products.data} locale={locale} />
      <Pagination basePath={`/categories/${slug}`} meta={products.meta} />
    </>
  );
}
