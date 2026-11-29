'use client';

import { useLocale, useTranslations } from 'next-intl';
import { useCallback, useEffect, useState, type KeyboardEvent, type ReactNode } from 'react';
import { Link } from '@/i18n/navigation';
import type { Locale } from '@/i18n/routing';
import type { HeroSlide } from '@/lib/heroSlides';

const INTERVAL_MS = 6000;

interface HeroSliderProps {
  slides: HeroSlide[];
  /** The page's h1 (store name); slide titles are h2. */
  heading: ReactNode;
}

const primaryClass =
  'rounded-full bg-gradient-to-b from-brand-gold-light to-brand-gold px-7 py-3 font-semibold text-white shadow-lg shadow-black/25 transition-transform hover:-translate-y-0.5';
const secondaryClass = 'glass rounded-full px-7 py-3 font-semibold text-white transition-colors hover:bg-white/15';

function SlideButton({ url, label, className }: { url: string; label: string; className: string }) {
  if (url.startsWith('/')) {
    return (
      <Link href={url} data-font="button" className={className}>
        {label}
      </Link>
    );
  }

  return (
    <a href={url} target="_blank" rel="noopener noreferrer" data-font="button" className={className}>
      {label}
    </a>
  );
}

/**
 * Arrow pointing to the start or end side. An SVG, not ‹ › — those characters
 * are mirrored by the browser in RTL text, which flipped them twice.
 */
function Chevron({ towards }: { towards: 'start' | 'end' }) {
  return (
    <svg
      viewBox="0 0 24 24"
      aria-hidden="true"
      className={`size-5 fill-none stroke-current stroke-[2.5] ${towards === 'start' ? 'ltr:rotate-180' : 'rtl:rotate-180'}`}
    >
      <path d="m9 6 6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}

/** Home hero: admin-managed slides with a background photo and text on top. */
export default function HeroSlider({ slides, heading }: HeroSliderProps) {
  const t = useTranslations('home');
  const locale = useLocale() as Locale;
  const [index, setIndex] = useState(0);
  const [paused, setPaused] = useState(false);
  const [reducedMotion, setReducedMotion] = useState(false);
  const [pinned, setPinned] = useState(false);
  const count = slides.length;
  const isRtl = locale === 'ar';

  const text = (value: Partial<Record<Locale, string | null>> | null | undefined): string =>
    value?.[locale] || value?.[locale === 'ar' ? 'en' : 'ar'] || '';

  const go = useCallback((next: number) => setIndex(((next % count) + count) % count), [count]);

  useEffect(() => {
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const wide = window.matchMedia('(min-width: 1024px)');
    const update = () => {
      setReducedMotion(motion.matches);
      setPinned(wide.matches);
    };
    update();
    motion.addEventListener('change', update);
    wide.addEventListener('change', update);
    return () => {
      motion.removeEventListener('change', update);
      wide.removeEventListener('change', update);
    };
  }, []);

  useEffect(() => {
    if (count < 2 || paused || reducedMotion) return;
    const timer = window.setTimeout(() => go(index + 1), INTERVAL_MS);
    return () => window.clearTimeout(timer);
  }, [index, count, paused, reducedMotion, go]);

  const onKeyDown = (event: KeyboardEvent<HTMLElement>) => {
    const forward = isRtl ? 'ArrowLeft' : 'ArrowRight';
    const back = isRtl ? 'ArrowRight' : 'ArrowLeft';
    if (event.key === forward) go(index + 1);
    if (event.key === back) go(index - 1);
  };

  return (
    <div className="mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
      <section
        data-testid="home-hero"
        data-pinned={pinned ? 'true' : 'false'}
        aria-roledescription="carousel"
        aria-label={t('slidesLabel')}
        onKeyDown={onKeyDown}
        onMouseEnter={() => setPaused(true)}
        onMouseLeave={() => setPaused(false)}
        onFocusCapture={() => setPaused(true)}
        onBlurCapture={() => setPaused(false)}
        className="relative isolate h-[460px] overflow-hidden rounded-[2rem] bg-brand-green-dark text-white shadow-2xl shadow-brand-green/30 sm:h-[540px]"
      >
        <h1 className="sr-only">{heading}</h1>

        {slides.map((slide, i) => {
          const active = i === index;
          const badge = text(slide.badge);
          const subtitle = text(slide.subtitle);

          return (
            <div
              key={slide.id}
              role="group"
              aria-roledescription="slide"
              aria-label={`${i + 1} / ${count}`}
              aria-hidden={!active}
              inert={!active}
              className={`absolute inset-0 transition-opacity duration-700 ${active ? 'z-10 opacity-100' : 'z-0 opacity-0'}`}
            >
              {/* eslint-disable-next-line @next/next/no-img-element -- API-hosted image, origin is deploy-specific */}
              <img
                src={slide.image ?? ''}
                alt=""
                loading={i === 0 ? 'eager' : 'lazy'}
                className={`absolute inset-0 h-full w-full object-cover transition-transform ease-out ${
                  active && !reducedMotion ? 'scale-100 duration-[7000ms]' : 'scale-105 duration-0'
                }`}
              />
              <div
                aria-hidden="true"
                className="absolute inset-0 bg-gradient-to-t from-brand-green-dark/90 via-brand-green-dark/55 to-brand-green-dark/30"
              />

              {active && (
                <div key={`text-${slide.id}`} className="relative flex h-full flex-col items-center justify-center gap-5 px-8 text-center">
                  {badge && <span className="glass rise-in rounded-full px-5 py-1.5 text-xs font-semibold tracking-wide">{badge}</span>}
                  <h2
                    className="rise-in max-w-3xl bg-gradient-to-b from-brand-gold-light to-brand-gold bg-clip-text pb-1 text-4xl font-extrabold tracking-tight text-transparent drop-shadow sm:text-6xl"
                    style={{ animationDelay: '100ms' }}
                  >
                    {text(slide.title)}
                  </h2>
                  {subtitle && (
                    <p className="rise-in max-w-xl text-lg leading-relaxed text-white/90" style={{ animationDelay: '200ms' }}>
                      {subtitle}
                    </p>
                  )}
                  {(slide.primary || slide.secondary) && (
                    <div className="rise-in flex flex-wrap items-center justify-center gap-3 pt-2" style={{ animationDelay: '300ms' }}>
                      {slide.primary && (
                        <SlideButton url={slide.primary.url} label={text(slide.primary.label) || t('shopNow')} className={primaryClass} />
                      )}
                      {slide.secondary && (
                        <SlideButton url={slide.secondary.url} label={text(slide.secondary.label) || t('rentNow')} className={secondaryClass} />
                      )}
                    </div>
                  )}
                </div>
              )}
            </div>
          );
        })}

        {count > 1 && (
          <>
            <button
              type="button"
              onClick={() => go(index - 1)}
              aria-label={t('slidePrev')}
              className="glass absolute top-1/2 start-4 z-20 grid size-11 -translate-y-1/2 place-items-center rounded-full text-2xl transition-colors hover:bg-white/20"
            >
              <Chevron towards="start" />
            </button>
            <button
              type="button"
              onClick={() => go(index + 1)}
              aria-label={t('slideNext')}
              className="glass absolute top-1/2 end-4 z-20 grid size-11 -translate-y-1/2 place-items-center rounded-full text-2xl transition-colors hover:bg-white/20"
            >
              <Chevron towards="end" />
            </button>
            <div className="glass absolute bottom-5 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2 rounded-full px-3 py-2">
              {slides.map((slide, i) => (
                <button
                  key={slide.id}
                  type="button"
                  onClick={() => go(i)}
                  aria-label={t('slideGoTo', { n: i + 1 })}
                  aria-current={i === index ? 'true' : undefined}
                  className={`h-2 rounded-full transition-all ${i === index ? 'w-8 bg-brand-gold-light' : 'w-2 bg-white/50 hover:bg-white/80'}`}
                />
              ))}
            </div>
          </>
        )}
      </section>
    </div>
  );
}
