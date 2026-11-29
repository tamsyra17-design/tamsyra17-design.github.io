import { apiGet } from '@/lib/api';
import type { Translations } from '@/lib/types';

interface SlideButton {
  label: Partial<Translations> | null;
  /** A site path such as "/shop" or a full https:// address. */
  url: string;
}

/** A home page hero slide (`GET /api/v1/hero-slides`), managed in the admin. */
export interface HeroSlide {
  id: number;
  image: string | null;
  badge: Partial<Translations> | null;
  title: Partial<Translations>;
  subtitle: Partial<Translations> | null;
  primary: SlideButton | null;
  secondary: SlideButton | null;
}

/** Active slides, or an empty list when none are set or the API is down. */
export async function heroSlides(): Promise<HeroSlide[]> {
  try {
    const { data } = await apiGet<{ data: HeroSlide[] }>('/api/v1/hero-slides');
    return data.filter((slide) => slide.image);
  } catch {
    return [];
  }
}
