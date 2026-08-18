import Link from "next/link";
import { BRAND_NAME } from "@/lib/constants";

export function Hero() {
  return (
    <section className="relative min-h-[88vh] w-full overflow-hidden">
      <div
        className="absolute inset-0 bg-[linear-gradient(135deg,var(--color-ink)_0%,#143447_48%,#1a4a55_100%)]"
        aria-hidden
      />
      <div
        className="absolute inset-0 opacity-40"
        style={{
          backgroundImage:
            "radial-gradient(ellipse at 20% 30%, rgba(31,138,122,0.45), transparent 50%), radial-gradient(ellipse at 80% 70%, rgba(224,122,61,0.25), transparent 45%)",
        }}
        aria-hidden
      />
      <div
        className="absolute inset-0 opacity-[0.07]"
        style={{
          backgroundImage:
            "url(\"data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E\")",
        }}
        aria-hidden
      />

      <div className="relative mx-auto flex min-h-[88vh] max-w-6xl flex-col justify-end px-4 pb-20 pt-28 md:px-6 md:pb-28">
        <p className="animate-fade-in font-display text-5xl font-bold tracking-tight text-white md:text-7xl lg:text-8xl">
          {BRAND_NAME}
        </p>
        <h1 className="animate-slide-up mt-6 max-w-xl font-display text-2xl font-medium leading-snug text-white/95 md:text-3xl">
          Quiet essentials for the modern home
        </h1>
        <p className="animate-fade-in mt-4 max-w-md text-base leading-relaxed text-white/70 md:text-lg">
          Thoughtful pieces, fair prices, and shipping that respects your time.
        </p>
        <div className="animate-slide-up mt-10">
          <Link
            href="/shop"
            className="inline-flex items-center rounded-md bg-[color:var(--color-accent)] px-6 py-3 text-sm font-semibold tracking-wide text-white transition hover:brightness-110"
          >
            Shop the collection
          </Link>
        </div>
      </div>
    </section>
  );
}
