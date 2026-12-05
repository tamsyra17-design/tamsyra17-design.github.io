import { hasLocale } from 'next-intl';
import { getTranslations, setRequestLocale } from 'next-intl/server';
import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import PageBanner from '@/components/layout/PageBanner';
import { Link } from '@/i18n/navigation';
import { routing } from '@/i18n/routing';
import { apiGet } from '@/lib/api';
import Pagination, { parsePage } from '@/components/product/Pagination';
import { translate, type Paginated, type Product } from '@/lib/types';

export default async function RentalPage({
  params,
  searchParams,
}: PageProps<'/[locale]/rental'>) {
  const { locale } = await params;

  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }

  setRequestLocale(locale);
  const t = await getTranslations('rental');

  return (
    <section className="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
      <PageBanner title={t('title')} subtitle={t('subtitle')} />
      <Suspense fallback={null}>
        <RentalList locale={locale} searchParams={searchParams} />
      </Suspense>
    </section>
  );
}

async function RentalList({
  locale,
  searchParams,
}: {
  locale: (typeof routing.locales)[number];
  searchParams: PageProps<'/[locale]/rental'>['searchParams'];
}) {
  const t = await getTranslations('rental');
  const page = parsePage((await searchParams).page);
  const products = await apiGet<Paginated<Product>>('/api/v1/products', {
    rentable: 1,
    page,
  });

  if (products.data.length === 0) {
    return (
      <p className="py-16 text-center text-zinc-600 dark:text-zinc-400">
        {t('empty')}
      </p>
    );
  }

  return (
    <>
      <ul className="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
        {products.data.map((product) => (
          <li key={product.id} className="flex">
            <Link
              href={`/rental/${product.slug}`}
              data-testid="rental-card"
              className="group flex w-full flex-col overflow-hidden rounded-2xl border border-brand-border bg-brand-surface shadow-md shadow-brand-green/5 transition-all hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-green/15"
            >
              <div aria-hidden="true" className="brand-gradient relative aspect-[4/3] overflow-hidden">
                {product.image ? (
                  // eslint-disable-next-line @next/next/no-img-element -- API-hosted images, origin is deploy-specific
                  <img
                    src={product.image}
                    alt=""
                    loading="lazy"
                    className="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                  />
                ) : (
                  <>
                    <div className="absolute inset-0 bg-[url('/hero-poster-light.svg')] bg-cover bg-center opacity-50" />
                    <div className="relative flex h-full items-center justify-center text-7xl font-extrabold text-white/25 transition-transform duration-500 group-hover:scale-110">
                      {translate(product.name, locale).charAt(0)}
                    </div>
                  </>
                )}
                <span className="absolute top-3 start-3 rounded-full bg-gradient-to-b from-brand-gold-light to-brand-gold px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
                  {t('forRent')}
                </span>
              </div>
              <div className="flex flex-1 flex-col gap-1 p-4">
                <h3 className="font-semibold text-foreground group-hover:text-brand-green dark:group-hover:text-brand-gold-light">
                  {translate(product.name, locale)}
                </h3>
              </div>
            </Link>
          </li>
        ))}
      </ul>
      <Pagination basePath="/rental" meta={products.meta} />
    </>
  );
}
