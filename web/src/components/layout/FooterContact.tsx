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
  const whatsapp = settings?.contact_whatsapp?.replace(/\D/g, '');
  const socials = [
    ['Instagram', settings?.social_instagram],
    ['X', settings?.social_x],
    ['TikTok', settings?.social_tiktok],
  ].filter((entry): entry is [string, string] => /^https?:\/\//i.test(entry[1] ?? ''));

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
      {whatsapp && (
        <li>
          <a href={`https://api.whatsapp.com/send?phone=${whatsapp}`} target="_blank" rel="noopener noreferrer" className={linkClass}>
            WhatsApp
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
      {socials.map(([label, url]) => (
        <li key={label}>
          <a href={url} target="_blank" rel="noopener noreferrer" className={linkClass}>
            {label}
          </a>
        </li>
      ))}
    </>
  );
}
