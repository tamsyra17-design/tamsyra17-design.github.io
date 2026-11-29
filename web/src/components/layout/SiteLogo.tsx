import { publicSettings } from '@/lib/settings';
import Logo from './Logo';

interface SiteLogoProps {
  className?: string;
  /** Classes for an uploaded image logo (defaults to `className`). */
  imageClassName?: string;
  /** Wraps the built-in SVG logo, e.g. in a coloured tile. */
  wrapperClassName?: string;
  showWordmark?: boolean;
  title?: string;
  /** On a light background: use the admin's "logo for light backgrounds" first. */
  onLight?: boolean;
}

/** The logo uploaded in the admin (Logo page), or the built-in logo when none is set. */
export default async function SiteLogo(props: SiteLogoProps) {
  const settings = await publicSettings();
  const uploaded = props.onLight
    ? settings?.store_logo_alt || settings?.store_logo
    : settings?.store_logo || settings?.store_logo_alt;

  if (uploaded) {
    return (
      // eslint-disable-next-line @next/next/no-img-element -- API-hosted image, origin is deploy-specific
      <img
        src={uploaded}
        alt={props.title ?? ''}
        className={`object-contain ${props.imageClassName ?? props.className ?? ''}`}
      />
    );
  }

  return <BuiltInLogo {...props} />;
}

export function BuiltInLogo({ className, wrapperClassName, showWordmark, title }: Omit<SiteLogoProps, 'onLight'>) {
  const logo = <Logo className={className} showWordmark={showWordmark} title={title} />;

  return wrapperClassName ? <span className={wrapperClassName}>{logo}</span> : logo;
}
