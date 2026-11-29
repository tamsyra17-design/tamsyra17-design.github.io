import type { Locale } from '@/i18n/routing';
import Money from './Money';

interface PriceProps {
  baisa: number;
  locale: Locale;
  className?: string;
}

export default function Price({ baisa, locale, className }: PriceProps) {
  return (
    <span
      data-testid="price"
      dir={locale === 'ar' ? 'rtl' : 'ltr'}
      className={`tabular-nums font-semibold ${className ?? ''}`}
    >
      <Money baisa={baisa} locale={locale} />
    </span>
  );
}
