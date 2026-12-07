import Link from "next/link";

export function LegalLinks({ className }: { className?: string }) {
  return (
    <span className={className}>
      <Link href="/agb" className="underline hover:text-slate-600">
        Nutzungsbedingungen
      </Link>
      {" · "}
      <Link href="/datenschutz" className="underline hover:text-slate-600">
        Datenschutz
      </Link>
      {" · "}
      <Link href="/impressum" className="underline hover:text-slate-600">
        Impressum
      </Link>
    </span>
  );
}
