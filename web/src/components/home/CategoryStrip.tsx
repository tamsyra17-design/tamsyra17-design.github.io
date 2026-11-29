import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import type { Locale } from '@/i18n/routing';
import type { Category } from '@/lib/types';

interface CategoryStripProps {
  categories: Category[];
  locale: Locale;
}

export default function CategoryStrip({ categories, locale }: CategoryStripProps) {
  const t = useTranslations('catalog');
  const tHome = useTranslations('home');

  return (
    <nav data-testid="category-strip" aria-label={t('categoriesLabel')}>
      <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        {categories.map((category) => {
          const name = category.name[locale] ?? category.name.en ?? '';
          return (
            <li key={category.id}>
              <Link
                href={`/categories/${category.slug}`}
                className="brand-gradient group relative flex aspect-[4/3] flex-col justify-end overflow-hidden rounded-2xl p-4 text-white shadow-md transition-all hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-green/30"
              >
                {category.image ? (
                  <>
                    {/* eslint-disable-next-line @next/next/no-img-element -- API-hosted images, origin is deploy-specific */}
                    <img
                      src={category.image}
                      alt=""
                      loading="lazy"
                      className="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                    />
                    <span
                      aria-hidden="true"
                      className="absolute inset-0 bg-gradient-to-t from-brand-green-dark/90 via-brand-green-dark/30 to-transparent"
                    />
                  </>
                ) : (
                  <span
                    aria-hidden="true"
                    className="absolute -top-4 end-2 text-8xl font-extrabold text-white/10 transition-transform duration-500 group-hover:scale-110"
                  >
                    {name.charAt(0)}
                  </span>
                )}
                {category.is_rental_only && (
                  <span className="glass absolute top-3 start-3 rounded-full px-2.5 py-0.5 text-[11px] font-semibold">
                    {tHome('rentalOnly')}
                  </span>
                )}
                <span className="relative font-bold">{name}</span>
                <span
                  aria-hidden="true"
                  className="relative mt-2 h-0.5 w-8 rounded-full bg-brand-gold-light transition-all group-hover:w-14"
                />
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
