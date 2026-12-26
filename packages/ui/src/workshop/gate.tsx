import { type ReactNode } from "react";
import { carFrom, type Car } from "./car";
import { LiftBay } from "./lift-bay";
import { HallMark } from "./marks";

const SECTIONS = [0, 1, 2, 3, 4, 5];

function Door({ glass = 4 }: { glass?: number }) {
  return (
    <div className="gate-door">
      {SECTIONS.map((section) => (
        <div key={section} className="gate-panel">
          {section === 2 ? Array.from({ length: glass }, (_, pane) => <i key={pane} />) : null}
        </div>
      ))}
      <div className="gate-seal" />
    </div>
  );
}

/**
 * The workshop from outside. The sectional door stands a hand's breadth open;
 * it rises while the pointer or the focus is on the demo button (gate.css).
 */
export function Gate({ name, tone = "orange" }: { name: string; tone?: "orange" | "steel" }) {
  return (
    <div className="gate" data-tone={tone} aria-hidden>
      <p className="gate-sign">
        <HallMark className="gate-mark" />
        {name}
      </p>
      <div className="gate-frame">
        <div className="gate-hall">
          <LiftBay number={1} car={carFrom("VW Golf", "Weiß")} plate="Z-FT 100" lift={0} lamp="#23a26a" />
        </div>
        <Door />
      </div>
      <div className="gate-ground" />
    </div>
  );
}

/** Two columns: the gate on the left, the form on the right. */
export function GateLayout({ name, tone, children, footer }: { name: string; tone?: "orange" | "steel"; children: ReactNode; footer: ReactNode }) {
  return (
    <div className="auth">
      <div className="auth-side concrete">
        <Gate name={name} tone={tone} />
      </div>
      <div className="auth-panel">
        <main className="auth-body">
          <div>{children}</div>
        </main>
        <footer className="auth-foot">{footer}</footer>
      </div>
    </div>
  );
}

export type HallFrontProps = {
  name: string;
  /** How far the door stands open: open, half or shut. */
  door: "open" | "half" | "shut";
  /** Lit windows above the door, one per user. */
  windows: number;
  car: Car;
  /** Red lamp beside the door. */
  alarm?: boolean;
};

const MAX_WINDOWS = 12;

/** One workshop seen from the street. Decoration beside its name in text. */
export function HallFront({ name, door, windows, car, alarm = false }: HallFrontProps) {
  return (
    <div className="front" data-door={door} aria-hidden>
      <div className="front-roof" />
      <div className="front-wall">
        <p className="front-sign">{name}</p>
        <div className="front-windows">
          {Array.from({ length: MAX_WINDOWS }, (_, i) => (
            <i key={i} data-lit={i < windows || undefined} />
          ))}
        </div>
        <div className="front-gate">
          <div className="gate-hall">
            <LiftBay number="" car={car} lift={0} lamp={alarm ? "#d43a2f" : "#23a26a"} />
          </div>
          <Door glass={3} />
        </div>
        <i className="front-lamp" data-on={alarm || undefined} />
      </div>
    </div>
  );
}
