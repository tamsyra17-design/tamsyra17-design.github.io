import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';

export default function CtaBand() {
  const t = useTranslations('home');

  return (
    <section aria-labelledby="cta-title" className="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
      <div className="brand-gradient relative overflow-hidden rounded-[2rem] px-6 py-16 text-center text-white shadow-2xl shadow-brand-green/30">
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-[url('/hero-poster-light.svg')] bg-cover bg-center opacity-60"
        />
        <div className="relative mx-auto flex max-w-2xl flex-col items-center gap-4">
          <span className="glass rounded-full px-4 py-1 text-xs font-semibold">{t('ctaBadge')}</span>
          <h2 id="cta-title" className="text-3xl font-extrabold tracking-tight sm:text-4xl">
            {t('ctaTitle')}
          </h2>
          <p className="text-white/80">{t('ctaSubtitle')}</p>
          <div className="flex flex-wrap justify-center gap-3 pt-2">
            <Link
              href="/shop"
              data-font="button"
              className="rounded-full bg-gradient-to-b from-brand-gold-light to-brand-gold px-7 py-3 font-semibold text-white shadow-lg shadow-black/20 transition-transform hover:-translate-y-0.5"
            >
              {t('shopNow')}
            </Link>
            <Link
              href="/rental"
              data-font="button"
              className="glass rounded-full px-7 py-3 font-semibold transition-colors hover:bg-white/15"
            >
              {t('rentNow')}
            </Link>
          </div>
        </div>
      </div>
    </section>
  );
}
