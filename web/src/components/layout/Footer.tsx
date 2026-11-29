import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import { Suspense } from 'react';
import FooterContact from './FooterContact';
import Logo from './Logo';
import SiteLogo from './SiteLogo';
import SocialLinks from './SocialLinks';
import StoreName from './StoreName';

export default function Footer() {
  const t = useTranslations('footer');
  const tNav = useTranslations('nav');
  const tSite = useTranslations('site');

  const linkClass = 'text-white/75 transition-colors hover:text-brand-gold-light';

  return (
    <footer className="brand-gradient mt-auto text-white">
      <div className="mx-auto grid w-full max-w-7xl gap-6 px-4 py-14 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div className="glass flex items-center gap-5 rounded-2xl p-6 lg:col-span-2">
          <Suspense fallback={<Logo title="Tamsirat Aleiz" className="w-24 shrink-0 text-white" />}>
            <SiteLogo title="Tamsirat Aleiz" className="w-24 shrink-0 text-white" />
          </Suspense>
          <div className="flex flex-col gap-3">
            <Link href="/" className="text-xl font-bold">
              <Suspense fallback={tSite('name')}>
                <StoreName />
              </Suspense>
            </Link>
            <p className="max-w-sm text-sm leading-relaxed text-white/75">{t('tagline')}</p>
            <Suspense fallback={null}>
              <SocialLinks />
            </Suspense>
          </div>
        </div>
        <div className="glass rounded-2xl p-6">
          <h3 className="mb-4 font-semibold">{t('shop')}</h3>
          <ul className="flex flex-col gap-2 text-sm">
            <li><Link href="/shop" className={linkClass}>{tNav('shop')}</Link></li>
            <li><Link href="/rental" className={linkClass}>{tNav('rental')}</Link></li>
            <li><Link href="/cart" className={linkClass}>{tNav('cart')}</Link></li>
          </ul>
        </div>
        <div className="glass rounded-2xl p-6">
          <h3 className="mb-4 font-semibold">{t('contact')}</h3>
          <ul className="flex flex-col gap-2 text-sm">
            <Suspense fallback={<li className="text-white/75">{t('location')}</li>}>
              <FooterContact />
            </Suspense>
            <li><Link href="/account" className={linkClass}>{tNav('account')}</Link></li>
            <li><Link href="/track" className={linkClass}>{tNav('track')}</Link></li>
          </ul>
        </div>
      </div>
      <div className="border-t border-white/10">
        <div className="mx-auto flex w-full max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-white/60 sm:flex-row sm:px-6 lg:px-8">
          <p>{t('copyright')}</p>
          <p>{t('omanOnly')}</p>
        </div>
      </div>
    </footer>
  );
}
