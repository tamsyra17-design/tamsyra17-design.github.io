import { useLocale, useTranslations } from 'next-intl';

/** Plain GET form to the shop's search; works without JavaScript. */
export default function HeaderSearch({ className }: { className?: string }) {
  const t = useTranslations('catalog');
  const locale = useLocale();

  return (
    <form action={`/${locale}/shop`} method="get" role="search" className={className}>
      <label className="flex h-11 items-center gap-2 rounded-full border border-brand-border bg-white/85 px-4 shadow-sm transition-colors focus-within:border-brand-gold dark:bg-white/10">
        <svg viewBox="0 0 24 24" aria-hidden="true" className="size-4 shrink-0 fill-none stroke-brand-muted stroke-2">
          <circle cx="11" cy="11" r="7" />
          <path d="m20 20-3.5-3.5" strokeLinecap="round" />
        </svg>
        <span className="sr-only">{t('searchLabel')}</span>
        <input
          type="search"
          name="q"
          maxLength={100}
          placeholder={t('searchPlaceholder')}
          className="w-full min-w-0 bg-transparent text-sm text-brand-ink outline-none placeholder:text-brand-muted dark:text-white"
        />
      </label>
    </form>
  );
}
