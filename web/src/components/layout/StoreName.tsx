import { getLocale, getTranslations } from 'next-intl/server';
import type { Locale } from '@/i18n/routing';
import { publicSettings } from '@/lib/settings';

/** The store name from admin settings; the messages name when unset or unreachable. */
export default async function StoreName() {
  const [locale, t, settings] = await Promise.all([
    getLocale(),
    getTranslations('site'),
    publicSettings(),
  ]);

  return <>{settings?.store_name?.[locale as Locale] || t('name')}</>;
}
