interface SectionHeadingProps {
  id: string;
  badge: string;
  title: string;
  subtitle?: string;
}

export default function SectionHeading({ id, badge, title, subtitle }: SectionHeadingProps) {
  return (
    <div className="mb-10 flex flex-col items-center gap-3 text-center">
      <span className="rounded-full bg-brand-green px-4 py-1 text-xs font-semibold text-white shadow-sm">
        {badge}
      </span>
      <h2 id={id} className="text-3xl font-extrabold tracking-tight text-brand-ink dark:text-white sm:text-4xl">
        {title}
      </h2>
      {subtitle && <p className="max-w-xl text-brand-muted">{subtitle}</p>}
    </div>
  );
}
