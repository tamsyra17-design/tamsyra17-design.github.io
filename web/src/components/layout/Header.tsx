import { Suspense } from 'react';
import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import LocaleSwitcher from './LocaleSwitcher';
import NavLink from './NavLink';

const navItems = [
  { href: '/', key: 'home' },
  { href: '/shop', key: 'shop' },
  { href: '/rental', key: 'rental' },
  { href: '/cart', key: 'cart' },
  { href: '/account', key: 'account' },
] as const;

export default function Header() {
  const t = useTranslations('nav');
  const tA11y = useTranslations('a11y');
  const tSite = useTranslations('site');

  return (
    <header className="brand-gradient sticky top-0 z-50 text-white shadow-lg shadow-brand-green/20">
      <a href="#main-content" className="skip-link">
        {tA11y('skipToContent')}
      </a>

      <div className="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <Link href="/" className="flex items-center gap-3 text-lg font-bold tracking-tight text-white">
          <span
            aria-hidden="true"
            className="grid size-10 place-items-center rounded-xl bg-white text-lg font-bold text-brand-green shadow-md"
          >
            ت
          </span>
          {tSite('name')}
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

        <Suspense fallback={null}>
          <LocaleSwitcher />
        </Suspense>
      </div>

      <nav aria-label={t('mainLabel')} className="border-t border-white/10 px-2 py-2 md:hidden">
        <ul className="flex items-center justify-around gap-1">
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
  );
}
