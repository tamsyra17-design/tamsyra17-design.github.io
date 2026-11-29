import { getLocale, getTranslations } from 'next-intl/server';
import type { Locale } from '@/i18n/routing';
import { publicSettings } from '@/lib/settings';

const linkClass = 'text-white/75 transition-colors hover:text-brand-gold-light';

/** Contact details and social links as set in the admin settings. */
export default async function FooterContact() {
  const [locale, t, settings] = await Promise.all([
    getLocale(),
    getTranslations('footer'),
    publicSettings(),
  ]);

  const address = settings?.contact_address?.[locale as Locale] || t('location');
  const phone = settings?.contact_phone;

  // WhatsApp now appears as an icon in the social row (SocialLinks), so it is
  // not repeated here as a text link.
  return (
    <>
      <li className="text-white/75">{address}</li>
      {phone && (
        <li>
          <a href={`tel:${phone.replace(/\s/g, '')}`} dir="ltr" className={linkClass}>
            {phone}
          </a>
        </li>
      )}
      {settings?.contact_email && (
        <li>
          <a href={`mailto:${settings.contact_email}`} className={linkClass}>
            {settings.contact_email}
          </a>
        </li>
      )}
    </>
  );
}
