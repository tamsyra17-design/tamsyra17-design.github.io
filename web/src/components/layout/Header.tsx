import { Suspense } from 'react';
import { useMessages, useTranslations } from 'next-intl';
import CartButton from '@/components/cart/CartButton';
import { Link } from '@/i18n/navigation';
import AnnouncementBar, { AnnouncementStrip } from './AnnouncementBar';
import BrandName, { TwoToneName } from './BrandName';
import HeaderSearch from './HeaderSearch';
import LocaleSwitcher from './LocaleSwitcher';
import NavLink from './NavLink';
import SiteLogo, { BuiltInLogo } from './SiteLogo';

const navItems = [
  { href: '/', key: 'home' },
  { href: '/shop', key: 'shop' },
  { href: '/rental', key: 'rental' },
  { href: '/account', key: 'account' },
] as const;

const logoProps = {
  showWordmark: false,
  className: 'w-8 text-white',
  imageClassName: 'size-12 rounded-xl shadow-md',
  wrapperClassName: 'grid size-12 place-items-center rounded-xl bg-brand-green shadow-md ring-1 ring-brand-gold/30',
};

export default function Header() {
  const t = useTranslations('nav');
  const tA11y = useTranslations('a11y');
  const tSite = useTranslations('site');
  const tAnnounce = (useMessages().announce ?? []) as string[];

  return (
    <>
      <a href="#main-content" className="skip-link">
        {tA11y('skipToContent')}
      </a>
      <Suspense fallback={<AnnouncementStrip items={tAnnounce} />}>
        <AnnouncementBar />
      </Suspense>
      <header className="sticky top-2 z-50 px-3 pt-2 sm:px-6">
        <div className="mx-auto flex h-[68px] w-full max-w-7xl items-center justify-between gap-4 rounded-[40px] border border-brand-gold/15 bg-background/90 px-4 shadow-[0_6px_24px_rgb(14_74_76/0.1),inset_0_1px_0_rgb(255_255_255/0.8)] backdrop-blur-md sm:px-6 dark:bg-brand-surface/90">
          <Link href="/" className="flex shrink-0 items-center gap-3">
            <Suspense fallback={<BuiltInLogo {...logoProps} />}>
              <SiteLogo {...logoProps} onLight />
            </Suspense>
            <Suspense fallback={<TwoToneName name={tSite('name')} />}>
              <BrandName />
            </Suspense>
          </Link>

          <nav aria-label={t('mainLabel')} className="hidden md:block">
            <ul className="flex items-center gap-1">
              {navItems.map((item) => (
                <li key={item.key}>
                  <Suspense fallback={null}>
                    <NavLink href={item.href}>{t(item.key)}</NavLink>
                  </Suspense>
                </li>
              ))}
            </ul>
          </nav>

          <HeaderSearch className="hidden w-full max-w-xs lg:block" />

          <div className="flex items-center gap-2">
            <Suspense fallback={null}>
              <LocaleSwitcher />
            </Suspense>
            <CartButton />
          </div>
        </div>

        <HeaderSearch className="mx-auto mt-2 max-w-7xl lg:hidden" />

        <nav aria-label={t('mainLabel')} className="mx-auto mt-2 max-w-7xl md:hidden">
          <ul className="flex items-center justify-around gap-1 rounded-full border border-brand-border bg-background/90 px-2 py-1.5 shadow-sm backdrop-blur-md">
            {navItems.map((item) => (
              <li key={item.key}>
                <Suspense fallback={null}>
                  <NavLink href={item.href} compact>
                    {t(item.key)}
                  </NavLink>
                </Suspense>
              </li>
            ))}
          </ul>
        </nav>
      </header>
    </>
  );
}
