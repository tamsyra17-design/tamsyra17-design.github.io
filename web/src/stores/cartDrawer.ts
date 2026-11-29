import { create } from 'zustand';

interface CartDrawerState {
  open: boolean;
  setOpen: (open: boolean) => void;
}

/** Whether the slide-out cart is showing (not persisted). */
export const useCartDrawer = create<CartDrawerState>()((set) => ({
  open: false,
  setOpen: (open) => set({ open }),
}));
