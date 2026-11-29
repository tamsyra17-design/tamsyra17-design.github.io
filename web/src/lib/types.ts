import type { Locale } from '@/i18n/routing';

/** A bilingual value as emitted by the API: always an {ar, en} pair. */
export type Translations = Record<Locale, string | null>;

export interface Category {
  id: number;
  slug: string;
  name: Translations;
  parent_id: number | null;
  is_rental_only: boolean;
  /** Absolute URL of the category image, or null. */
  image?: string | null;
}

/** List shape from `GET /api/v1/products` (ProductResource). */
export interface Product {
  id: number;
  slug: string;
  sku: string;
  name: Translations;
  short_description: Translations;
  price_baisa: number;
  category_id: number | null;
  is_rentable: boolean;
  is_featured: boolean;
  available_for_sale: boolean;
  available_for_rental: boolean;
  /** Units left to sell; absent on older API responses (treat as in stock). */
  in_stock?: boolean;
  /** Absolute URL of the primary image, or null. */
  image?: string | null;
  /** Absolute URL of a meshopt-compressed GLB, or null (the viewer shows a silhouette). */
  model_3d_url?: string | null;
  model_3d_poster?: string | null;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface Paginated<T> {
  data: T[];
  meta: PaginationMeta;
}

export interface Collection<T> {
  data: T[];
}

/** Pick the value for `locale`, falling back to the other language. */
export function translate(value: Translations, locale: Locale): string {
  return value[locale] ?? value[locale === 'ar' ? 'en' : 'ar'] ?? '';
}

export interface ProductImage {
  id: number;
  /** Path on the API's public storage disk, e.g. `products/abc.jpg`. */
  path: string;
  alt: Translations;
  is_primary: boolean;
}

export interface ProductVariant {
  id: number;
  sku: string;
  name: Translations;
  /** `null` means the variant sells at the product price. */
  price_baisa: number | null;
  attributes: Record<string, string>;
  /** Absolute URL of the option's photo, or null (the picker shows its name). */
  image?: string | null;
  /** False when sold out. POS products share one count, so all variants sell out together. */
  in_stock?: boolean;
}

/** Detail shape from `GET /api/v1/products/{slug}` (ProductDetailResource). */
export interface ProductDetail extends Omit<Product, 'category_id'> {
  description: Translations;
  weight_grams: number | null;
  category: Category | null;
  images: ProductImage[];
  variants: ProductVariant[];
}

export interface Resource<T> {
  data: T;
}
