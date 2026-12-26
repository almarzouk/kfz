import Link from "next/link";
import { branding } from "@/lib/branding";
import { LegalLinks } from "@/components/legal/legal-links";

export default function LegalLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <div className="min-h-screen bg-slate-50">
      <header className="border-b border-slate-200 bg-white px-6 py-4">
        <Link href="/login" className="text-sm font-semibold text-slate-900">
          {branding.productName}
        </Link>
      </header>
      <main className="mx-auto max-w-2xl px-6 py-10">{children}</main>
      <footer className="border-t border-slate-200 px-6 py-4 text-center text-[13px] text-slate-500">
        <LegalLinks />
      </footer>
    </div>
  );
}
