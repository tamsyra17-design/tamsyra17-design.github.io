'use client';

import type { ReactNode } from 'react';
import { Link, usePathname } from '@/i18n/navigation';

interface NavLinkProps {
  href: string;
  compact?: boolean;
  children: ReactNode;
}

export default function NavLink({ href, compact = false, children }: NavLinkProps) {
  const pathname = usePathname();
  const active = href === '/' ? pathname === '/' : pathname.startsWith(href);

  return (
    <Link
      href={href}
      aria-current={active ? 'page' : undefined}
      className={`relative block rounded-full font-medium transition-colors ${
        compact ? 'px-2.5 py-1.5 text-xs' : 'px-4 py-2 text-sm'
      } ${
        active
          ? 'bg-brand-green text-white shadow-sm after:absolute after:inset-x-4 after:-bottom-0.5 after:h-0.5 after:rounded-full after:bg-brand-gold'
          : 'text-brand-ink/75 hover:bg-brand-sand hover:text-brand-green dark:text-white/80 dark:hover:bg-white/10 dark:hover:text-white'
      }`}
    >
      {children}
    </Link>
  );
}
