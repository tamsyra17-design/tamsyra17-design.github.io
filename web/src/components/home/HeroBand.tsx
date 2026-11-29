'use client';

import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/navigation';
import { useEffect, useState, type ReactNode } from 'react';
import SceneRoot from '@/components/three/SceneRoot';

interface HeroBandProps {
  children?: ReactNode;
  /** Heading content; defaults to the messages hero title. */
  title?: ReactNode;
}

export default function HeroBand({ children, title }: HeroBandProps) {
  const t = useTranslations('home');
  const [pinned, setPinned] = useState(false);

  useEffect(() => {
    const mq = window.matchMedia('(min-width: 1024px)');
    const update = () => setPinned(mq.matches);
    update();
    mq.addEventListener('change', update);
    return () => mq.removeEventListener('change', update);
  }, []);

  return (
    <div className="mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
      <section
        data-testid="home-hero"
        data-pinned={pinned ? 'true' : 'false'}
        className="brand-gradient relative isolate overflow-hidden rounded-[2rem] px-6 py-20 text-center text-white shadow-2xl shadow-brand-green/30 sm:py-28"
      >
        <div className="absolute inset-0 -z-10 [&>[data-testid=scene-root]]:h-full">
          <SceneRoot
            poster={{ light: '/hero-poster-light.svg', dark: '/hero-poster-dark.svg' }}
            ariaLabel={t('hero')}
          >
            {() => children ?? null}
          </SceneRoot>
        </div>

        <div className="relative mx-auto flex max-w-3xl flex-col items-center gap-6">
          <span className="glass rise-in rounded-full px-5 py-1.5 text-xs font-semibold tracking-wide text-white/90">
            {t('badge')}
          </span>
          <h1
            className="rise-in bg-gradient-to-b from-brand-gold-light to-brand-gold bg-clip-text pb-1 text-5xl font-extrabold tracking-tight text-transparent sm:text-7xl"
            style={{ animationDelay: '100ms' }}
          >
            {title ?? t('hero')}
          </h1>
          <p
            className="rise-in max-w-xl text-lg leading-relaxed text-white/85"
            style={{ animationDelay: '200ms' }}
          >
            {t('subtitle')}
          </p>
          <div
            className="rise-in flex flex-wrap items-center justify-center gap-3 pt-2"
            style={{ animationDelay: '300ms' }}
          >
            <Link
              href="/shop"
              data-font="button"
              className="rounded-full bg-gradient-to-b from-brand-gold-light to-brand-gold px-7 py-3 font-semibold text-white shadow-lg shadow-black/20 transition-transform hover:-translate-y-0.5 active:translate-y-0"
            >
              {t('shopNow')}
            </Link>
            <Link
              href="/rental"
              data-font="button"
              className="glass rounded-full px-7 py-3 font-semibold text-white transition-colors hover:bg-white/15"
            >
              {t('rentNow')}
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
}
