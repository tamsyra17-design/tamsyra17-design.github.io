interface PageBannerProps {
  title: string;
  subtitle?: string;
}

export default function PageBanner({ title, subtitle }: PageBannerProps) {
  return (
    <div className="brand-gradient relative overflow-hidden rounded-3xl px-6 py-10 text-white shadow-xl shadow-brand-green/20 sm:px-10">
      <div
        aria-hidden="true"
        className="absolute inset-0 bg-[url('/hero-poster-light.svg')] bg-cover bg-center opacity-60"
      />
      <div className="relative flex flex-col gap-2">
        <span aria-hidden="true" className="h-1 w-10 rounded-full bg-brand-gold-light" />
        <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">{title}</h1>
        {subtitle && <p className="max-w-xl text-white/80">{subtitle}</p>}
      </div>
    </div>
  );
}
