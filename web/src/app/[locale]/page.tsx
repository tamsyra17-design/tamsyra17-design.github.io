import { hasLocale } from 'next-intl';
import { getTranslations, setRequestLocale } from 'next-intl/server';
import { notFound } from 'next/navigation';
import { Suspense, type ReactNode } from 'react';
import HeroBand from '@/components/home/HeroBand';
import HeroSlider from '@/components/home/HeroSlider';
import { heroSlides } from '@/lib/heroSlides';
import CategoryStrip from '@/components/home/CategoryStrip';
import CtaBand from '@/components/home/CtaBand';
import StoreName from '@/components/layout/StoreName';
import SectionHeading from '@/components/home/SectionHeading';
import ProductCard from '@/components/product/ProductCard';
import { Link } from '@/i18n/navigation';
import { routing } from '@/i18n/routing';
import { apiGet } from '@/lib/api';
import type { Category, Collection, Product } from '@/lib/types';

type HomePageProps = PageProps<'/[locale]'>;

export default async function HomePage({ params }: HomePageProps) {
  const { locale } = await params;

  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }

  setRequestLocale(locale);
  const tHome = await getTranslations('home');
  const storeName = (
    <Suspense fallback={tHome('hero')}>
      <StoreName />
    </Suspense>
  );

  return (
    <>
      {/* Admin slides stream in; the classic hero shows until then and when there are none. */}
      <Suspense fallback={<HeroBand title={storeName} />}>
        <HomeHero storeName={storeName} />
      </Suspense>
      <Suspense fallback={null}>
        <HomeCatalog locale={locale} />
      </Suspense>
    </>
  );
}

async function HomeHero({ storeName }: { storeName: ReactNode }) {
  const slides = await heroSlides();

  return slides.length > 0 ? <HeroSlider slides={slides} heading={storeName} /> : <HeroBand title={storeName} />;
}

async function HomeCatalog({ locale }: { locale: (typeof routing.locales)[number] }) {
  const t = await getTranslations('home');
  let featured: Product[] = [];
  let categories: Category[] = [];
  try {
    const [productsRes, categoriesRes] = await Promise.all([
      apiGet<Collection<Product>>('/api/v1/products', { per_page: 8 }),
      apiGet<Collection<Category>>('/api/v1/categories'),
    ]);
    featured = productsRes.data.slice(0, 8);
    categories = categoriesRes.data;
  } catch {
    featured = [];
    categories = [];
  }

  return (
    <>
      {categories.length > 0 && (
        <section
          aria-labelledby="categories-title"
          className="mx-auto w-full max-w-7xl px-4 pt-20 sm:px-6 lg:px-8"
        >
          <SectionHeading
            id="categories-title"
            badge={t('categoriesBadge')}
            title={t('categoriesTitle')}
            subtitle={t('categoriesSubtitle')}
          />
          <CategoryStrip categories={categories} locale={locale} />
        </section>
      )}
      <section
        aria-labelledby="featured-title"
        className="mx-auto w-full max-w-7xl px-4 pt-20 sm:px-6 lg:px-8"
        data-testid="featured-pieces"
      >
        <SectionHeading
          id="featured-title"
          badge={t('featuredBadge')}
          title={t('featured')}
          subtitle={t('featuredSubtitle')}
        />
        <ul className="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
          {featured.map((product) => (
            <li key={product.id} className="flex">
              <ProductCard product={product} locale={locale} />
            </li>
          ))}
        </ul>
        <div className="mt-10 flex justify-center">
          <Link
            href="/shop"
            data-font="button"
            className="rounded-full border-2 border-brand-green px-7 py-2.5 font-semibold text-brand-green transition-colors hover:bg-brand-green hover:text-white dark:border-brand-gold-light dark:text-brand-gold-light"
          >
            {t('viewAll')}
          </Link>
        </div>
      </section>
      <CtaBand />
    </>
  );
}
