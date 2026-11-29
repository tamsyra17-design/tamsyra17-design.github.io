import { apiGet } from '@/lib/api';
import type { Translations } from '@/lib/types';

export type FontSlot = 'body' | 'heading' | 'nav' | 'button' | 'price';

/** A web-font preset (stylesheet) or an uploaded font file (public-disk path). */
export interface BrandFont {
  family: string;
  stylesheet?: string;
  file?: string;
  format?: string;
}

/** Store settings editable in the admin (`GET /api/v1/settings/public`). */
export interface PublicSettings {
  store_name?: Partial<Translations> | null;
  /** Absolute URL of the logo uploaded in the admin, or null for the built-in logo. */
  store_logo?: string | null;
  store_logo_alt?: string | null;
  /** Announcement bar lines; an empty list hides the bar. */
  announcements?: Partial<Translations>[] | null;
  /** Font per storefront area, chosen in the admin. */
  store_fonts?: Partial<Record<FontSlot, BrandFont>> | null;
  contact_address?: Partial<Translations> | null;
  contact_phone?: string | null;
  contact_whatsapp?: string | null;
  contact_email?: string | null;
  social_facebook?: string | null;
  social_instagram?: string | null;
  social_x?: string | null;
  social_tiktok?: string | null;
  social_youtube?: string | null;
  social_snapchat?: string | null;
}

/** Live settings, or null when the API is unreachable (callers fall back to messages). */
export async function publicSettings(): Promise<PublicSettings | null> {
  try {
    const { data } = await apiGet<{ data: PublicSettings }>('/api/v1/settings/public');
    return data;
  } catch {
    return null;
  }
}
