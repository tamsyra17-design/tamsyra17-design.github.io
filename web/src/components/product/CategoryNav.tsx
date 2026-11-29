import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import type { Locale } from '@/i18n/routing';
import { translate, type Category } from '@/lib/types';

interface CategoryNavProps {
  categories: Category[];
  locale: Locale;
  activeSlug?: string;
}

const chip =
  'block rounded-full border px-4 py-1.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-brand-gold';
const idle =
  'border-brand-border bg-brand-surface text-foreground/80 shadow-sm hover:border-brand-green hover:text-brand-green dark:hover:border-brand-gold-light dark:hover:text-brand-gold-light';
const active = 'border-brand-green bg-brand-green text-white shadow-md shadow-brand-green/20';

export default function CategoryNav({
  categories,
  locale,
  activeSlug,
}: CategoryNavProps) {
  const t = useTranslations('catalog');

  if (categories.length === 0) {
    return null;
  }

  return (
    <nav aria-label={t('categoriesLabel')}>
      <ul className="flex flex-wrap gap-2">
        <li>
          <Link
            href="/shop"
            aria-current={activeSlug ? undefined : 'page'}
            className={`${chip} ${activeSlug ? idle : active}`}
          >
            {t('all')}
          </Link>
        </li>
        {categories.map((category) => (
          <li key={category.id}>
            <Link
              href={`/categories/${category.slug}`}
              aria-current={category.slug === activeSlug ? 'page' : undefined}
              className={`${chip} ${category.slug === activeSlug ? active : idle}`}
            >
              {translate(category.name, locale)}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}
