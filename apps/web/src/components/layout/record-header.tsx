import Link from "next/link";
import type { ReactNode } from "react";
import { ParkedCar, carFrom } from "@werkstattos/ui";

type RecordHeaderProps = {
  title: string;
  /** Facts under the title, separated by thin rules. */
  facts?: ReactNode[];
  /** Shown in front of the title, with its own plate. */
  car?: { model?: string | null; color?: string | null; plate?: string | null } | null;
  badge?: ReactNode;
  actions?: ReactNode;
};

/** Head of a detail page: what it is, whose it is, what to do with it. */
export function RecordHeader({ title, facts = [], car, badge, actions }: RecordHeaderProps) {
  const shown = facts.filter(Boolean);

  return (
    <header className="record">
      {car ? <ParkedCar car={carFrom(car.model, car.color, car.plate)} plate={car.plate} className="record-car" /> : null}
      <div className="record-text">
        <h1>
          {title}
          {badge}
        </h1>
        {shown.length ? (
          <ul>
            {shown.map((fact, index) => (
              <li key={index}>{fact}</li>
            ))}
          </ul>
        ) : null}
      </div>
      {actions ? <div className="record-actions">{actions}</div> : null}
    </header>
  );
}

/** A link that looks like the main button. */
export function ActionLink({ href, children }: { href: string; children: ReactNode }) {
  return (
    <Link href={href} className="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-[15px] font-bold text-slate-900 hover:bg-brand-400">
      {children}
    </Link>
  );
}
