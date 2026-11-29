import { getLocale, getMessages } from 'next-intl/server';
import type { Locale } from '@/i18n/routing';
import { publicSettings } from '@/lib/settings';

/** Dark scrolling strip of store promises above the header; lines come from the admin. */
export default async function AnnouncementBar() {
  const [locale, messages, settings] = await Promise.all([getLocale(), getMessages(), publicSettings()]);

  const fromAdmin = settings?.announcements;
  const items = Array.isArray(fromAdmin)
    ? fromAdmin.map((line) => line?.[locale as Locale]).filter((text): text is string => Boolean(text))
    : ((messages.announce ?? []) as string[]);

  if (items.length === 0) {
    return null;
  }

  return <AnnouncementStrip items={items} />;
}

export function AnnouncementStrip({ items }: { items: string[] }) {
  const row = [...items, ...items];

  return (
    <div className="overflow-hidden bg-brand-ink py-1.5 text-[0.8rem] font-medium text-[#e8d9b8]">
      <p className="sr-only">{items.join(' · ')}</p>
      <div aria-hidden="true" className="marquee-track gap-12">
        {row.map((item, index) => (
          <span key={index} className="flex items-center gap-3 whitespace-nowrap">
            <span className="size-1.5 rounded-full bg-brand-gold" />
            {item}
          </span>
        ))}
      </div>
    </div>
  );
}
