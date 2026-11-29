import { publicSettings, type BrandFont, type FontSlot } from '@/lib/settings';

/** Elements each admin-chosen font applies to. `:root` outranks the body's locale font class. */
const SELECTORS: Record<FontSlot, string> = {
  body: ':root body',
  heading: ':root h1, :root h2, :root h3, :root h4',
  nav: ':root header nav a',
  button: ':root button, :root [data-font="button"]',
  price: ':root [data-font="price"]',
};

const FALLBACK = 'ui-sans-serif, system-ui, sans-serif';
const SAFE_FAMILY = /^[\p{L}\p{N} ]{1,60}$/u;
const SAFE_PATH = /^[\w./-]{1,200}$/;
const GOOGLE_FONTS = 'https://fonts.googleapis.com/css2?';

// ?v bumps when the built-in favicon changes, so browsers fetch the new one
// instead of a hard-cached old favicon.
export const DEFAULT_ICON = '/icon.svg?v=2';

/** Favicon plus the admin's font choices: web-font stylesheets, @font-face for uploads, and per-area rules. */
export default async function BrandHead() {
  const settings = await publicSettings();
  const fonts = Object.entries(settings?.store_fonts ?? {}) as [FontSlot, BrandFont][];

  const stylesheets = new Set<string>();
  const css: string[] = [];

  for (const [slot, font] of fonts) {
    if (!SELECTORS[slot] || !SAFE_FAMILY.test(font.family)) continue;

    if (font.stylesheet?.startsWith(GOOGLE_FONTS)) {
      stylesheets.add(font.stylesheet);
    } else if (font.file && SAFE_PATH.test(font.file) && !font.file.includes('..')) {
      css.push(
        `@font-face{font-family:"${font.family}";src:url("/brand-files/${font.file}") format("${font.format ?? 'woff2'}");font-display:swap;}`,
      );
    } else {
      continue;
    }

    css.push(`${SELECTORS[slot]}{font-family:"${font.family}",${FALLBACK};}`);
  }

  return (
    <>
      <link rel="icon" href={settings?.store_logo || DEFAULT_ICON} />
      {[...stylesheets].map((href) => (
        <link key={href} rel="stylesheet" href={href} precedence="brand-fonts" />
      ))}
      {css.length > 0 && <style>{css.join('\n')}</style>}
    </>
  );
}
