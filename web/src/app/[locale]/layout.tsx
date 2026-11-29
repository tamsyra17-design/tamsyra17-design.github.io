import type { Metadata } from 'next';
import { Amiri, Geist, Geist_Mono, Tajawal } from 'next/font/google';
import { hasLocale, NextIntlClientProvider } from 'next-intl';
import { setRequestLocale } from 'next-intl/server';
import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import CartDrawer from '@/components/cart/CartDrawer';
import BrandHead, { DEFAULT_ICON } from '@/components/layout/BrandHead';
import Footer from '@/components/layout/Footer';
import Header from '@/components/layout/Header';
import { routing } from '@/i18n/routing';
import '../globals.css';

const geistSans = Geist({
  variable: '--font-geist-sans',
  subsets: ['latin'],
});

const geistMono = Geist_Mono({
  variable: '--font-geist-mono',
  subsets: ['latin'],
});

const arabicSans = Tajawal({
  variable: '--font-tajawal',
  subsets: ['arabic', 'latin'],
  weight: ['400', '500', '700', '800'],
  display: 'swap',
});

const brandSerif = Amiri({
  variable: '--font-amiri',
  subsets: ['arabic', 'latin'],
  weight: ['400', '700'],
  display: 'swap',
});

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000'),
  title: 'Tamsirat Aleiz',
  description: 'Buy and rent Omani heritage pieces.',
  alternates: {
    languages: {
      ar: '/ar',
      en: '/en',
    },
  },
};

export function generateStaticParams() {
  return routing.locales.map((locale) => ({ locale }));
}

export default async function LocaleLayout({
  children,
  params,
}: LayoutProps<'/[locale]'>) {
  const { locale } = await params;

  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }

  setRequestLocale(locale);

  return (
    <html
      lang={locale}
      dir={locale === 'ar' ? 'rtl' : 'ltr'}
      className={`${geistSans.variable} ${geistMono.variable} ${arabicSans.variable} ${brandSerif.variable} h-full antialiased`}
    >
      <body
        className={`${
          locale === 'ar' ? 'font-arabic' : 'font-sans'
        } flex min-h-full flex-col bg-background text-foreground`}
      >
        <NextIntlClientProvider>
          {/* Favicon and fonts come from admin settings, read per request. */}
          <Suspense fallback={<link rel="icon" href={DEFAULT_ICON} />}>
            <BrandHead />
          </Suspense>
          <Header />
          <main id="main-content" className="flex flex-1 flex-col">
            {children}
          </main>
          <Footer />
          {/* usePathname (close on navigation) is request data, so it streams. */}
          <Suspense fallback={null}>
            <CartDrawer />
          </Suspense>
        </NextIntlClientProvider>
      </body>
    </html>
  );
}
