import { create } from 'zustand';

interface VariantImageState {
  /** Product whose option photo is showing; guards against a stale value after navigation. */
  productId: number | null;
  /** Absolute URL of the chosen option's photo, or null to show the gallery as usual. */
  image: string | null;
  show: (productId: number, image: string | null) => void;
  clear: () => void;
}

/**
 * The option (variant) picked on a product page, shared between the picker
 * and the gallery so the chosen option's photo fills the big image.
 */
export const useVariantImage = create<VariantImageState>()((set) => ({
  productId: null,
  image: null,
  show: (productId, image) => set({ productId, image }),
  clear: () => set({ productId: null, image: null }),
}));
