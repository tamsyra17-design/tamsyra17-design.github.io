import { getLocale, getTranslations } from 'next-intl/server';
import type { Locale } from '@/i18n/routing';
import { publicSettings } from '@/lib/settings';

/** Two-tone wordmark: the first word in teal, the rest in bold gold (as on aleizom.com). */
export function TwoToneName({ name }: { name: string }) {
  const [first, ...rest] = name.trim().split(/\s+/);

  return (
    <span className="font-[family-name:var(--font-display)] text-[1.7rem] leading-none tracking-tight text-brand-green dark:text-white">
      {first}
      {rest.length > 0 && (
        <>
          {' '}
          <b className="bg-gradient-to-b from-brand-gold-light to-brand-gold bg-clip-text font-bold text-transparent">
            {rest.join(' ')}
          </b>
        </>
      )}
    </span>
  );
}

/** Store name from admin settings, in the two-tone style. */
export default async function BrandName() {
  const [locale, t, settings] = await Promise.all([getLocale(), getTranslations('site'), publicSettings()]);

  return <TwoToneName name={settings?.store_name?.[locale as Locale] || t('name')} />;
}
