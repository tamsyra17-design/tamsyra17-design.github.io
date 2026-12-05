import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import { pageHref, visiblePages } from '@/lib/pagination';
import type { PaginationMeta } from '@/lib/types';

export { parsePage } from '@/lib/pagination';

interface PaginationProps {
  /** Locale-less path of the listing, e.g. "/shop" or "/categories/khanjar". */
  basePath: string;
  meta: PaginationMeta;
  /** Other query values to keep on every page link (e.g. the search term). */
  query?: Record<string, string | undefined>;
}

const item =
  'flex h-10 min-w-10 items-center justify-center rounded-full border px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-brand-gold';
const idle =
  'border-brand-border bg-brand-surface text-foreground/80 hover:border-brand-green hover:text-brand-green dark:hover:border-brand-gold-light dark:hover:text-brand-gold-light';
const active = 'border-brand-green bg-brand-green text-white shadow-md shadow-brand-green/20';

export default function Pagination({ basePath, meta, query }: PaginationProps) {
  const t = useTranslations('catalog');
  const { current_page: current, last_page: last } = meta;

  if (last <= 1) {
    return null;
  }

  return (
    <nav aria-label={t('pagination')} data-testid="pagination" className="flex justify-center">
      <ul className="flex flex-wrap items-center gap-2">
        {current > 1 && (
          <li>
            <Link href={pageHref(basePath, current - 1, query)} rel="prev" className={`${item} ${idle}`}>
              {t('previousPage')}
            </Link>
          </li>
        )}
        {visiblePages(current, last).map((page, index) =>
          page === 'gap' ? (
            <li key={`gap-${index}`} aria-hidden="true" className="px-1 text-foreground/50">
              …
            </li>
          ) : (
            <li key={page}>
              <Link
                href={pageHref(basePath, page, query)}
                aria-current={page === current ? 'page' : undefined}
                aria-label={t('pageNumber', { page })}
                className={`${item} ${page === current ? active : idle}`}
              >
                {page}
              </Link>
            </li>
          ),
        )}
        {current < last && (
          <li>
            <Link href={pageHref(basePath, current + 1, query)} rel="next" className={`${item} ${idle}`}>
              {t('nextPage')}
            </Link>
          </li>
        )}
      </ul>
    </nav>
  );
}
