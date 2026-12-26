import Link from "next/link";

export function LegalLinks({ className }: { className?: string }) {
  return (
    <span className={className}>
      <Link href="/agb" className="underline underline-offset-2 hover:no-underline">
        Nutzungsbedingungen
      </Link>
      {" · "}
      <Link href="/datenschutz" className="underline underline-offset-2 hover:no-underline">
        Datenschutz
      </Link>
      {" · "}
      <Link href="/impressum" className="underline underline-offset-2 hover:no-underline">
        Impressum
      </Link>
    </span>
  );
}
