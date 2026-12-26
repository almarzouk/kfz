import { useId } from "react";
import { type Car } from "./car";
import { CarFront, carHeight } from "./car-front";

/** What a job needs next to the car. */
export type JobKind = "oil" | "tires" | "brakes" | "inspection" | "hu" | "ac" | "battery" | "other";

const KINDS: Record<string, JobKind> = {
  oil_change: "oil",
  tire_change: "tires",
  brake_service: "brakes",
  inspection: "inspection",
  hu_au: "hu",
  ac_service: "ac",
  battery: "battery",
};

export const jobKind = (serviceType?: string | null): JobKind => KINDS[serviceType ?? ""] ?? "other";

/** Working height of the job in centimetres. */
const HEIGHTS: Record<JobKind, number> = { oil: 172, inspection: 172, other: 160, brakes: 92, tires: 84, hu: 0, ac: 0, battery: 0 };

export const workHeight = (kind: JobKind, car: Car) => Math.min(HEIGHTS[kind], 338 - carHeight(car.body));

const ORANGE = "#ff5f0a";
const GRAPHITE = "#262c2f";

/** Drawer trolley, drain pan, wheel stack and the like, standing on the floor. */
function Prop({ kind }: { kind: JobKind }) {
  if (kind === "oil") {
    return (
      <g>
        <path d="M-5 -30V-66H5V-30" fill="#aab3b6" />
        <path d="M-30 -66H30L15 -84H-15Z" transform="matrix(1 0 0 -1 0 -150)" fill="#3a4246" />
        <rect x="-19" y="-32" width="38" height="30" rx="4" fill={GRAPHITE} />
        <rect x="-19" y="-24" width="38" height="5" fill={ORANGE} />
        <circle cx="-13" cy="-2" r="4" fill="#111" />
        <circle cx="13" cy="-2" r="4" fill="#111" />
        <path className="ws-drop" d="M0 -104q5 8 0 11q-5 -3 0 -11Z" fill="#4a2c0c" />
      </g>
    );
  }
  if (kind === "tires" || kind === "brakes") {
    return (
      <g transform="translate(-94 0)">
        {(kind === "tires" ? [0, 1, 2, 3] : [0, 1]).map((i) => (
          <g key={i} transform={`translate(0 ${-i * 21})`}>
            <rect x="-31" y="-21" width="62" height="20" rx="7" fill="#1c2022" />
            <path d="M-26 -16.500H26M-26 -11H26M-26 -5.500H26" stroke="#363d40" strokeWidth="1.500" />
          </g>
        ))}
      </g>
    );
  }
  if (kind === "ac") {
    return (
      <g transform="translate(-108 0)">
        <rect x="-21" y="-86" width="42" height="82" rx="4" fill="#f4f6f5" />
        <rect x="-21" y="-86" width="42" height="26" rx="4" fill={GRAPHITE} />
        <circle cx="-9" cy="-73" r="7" fill="#fff" />
        <circle cx="9" cy="-73" r="7" fill="#fff" />
        <path d="M-9 -73l3 -4M9 -73l-3 -4" stroke={ORANGE} strokeWidth="2" strokeLinecap="round" />
        <path d="M21 -40q34 2 30 -52" stroke="#1f6391" strokeWidth="3" fill="none" />
        <path d="M21 -32q46 2 41 -58" stroke="#b3261e" strokeWidth="3" fill="none" />
        <circle cx="-13" cy="-3" r="4" fill="#111" />
        <circle cx="13" cy="-3" r="4" fill="#111" />
      </g>
    );
  }
  if (kind === "hu") {
    return (
      <g transform="translate(-112 0)">
        <rect x="-3" y="-190" width="6" height="188" fill="#8a9397" />
        <path d="M-14 0H14L8 -6H-8Z" fill={GRAPHITE} />
        <circle cx="0" cy="-200" r="24" fill={ORANGE} />
        <circle cx="0" cy="-200" r="11.500" fill="#fff" />
        <text x="0" y="-196" textAnchor="middle" fontSize="11.500" fontWeight="800" fill="#1c2120">HU</text>
        {Array.from({ length: 12 }, (_, i) => (
          <path key={i} d="M0 -219.500V-215.500" transform={`rotate(${i * 30} 0 -200)`} stroke="#1c2120" strokeWidth="1.800" />
        ))}
      </g>
    );
  }
  if (kind === "battery") {
    return (
      <g transform="translate(-112 0)">
        <rect x="-20" y="-30" width="40" height="28" rx="2" fill={GRAPHITE} />
        <rect x="-14" y="-36" width="8" height="6" fill="#b3261e" />
        <rect x="6" y="-36" width="8" height="6" fill="#1f6391" />
        <path d="M-15 -16h9m-4.500 -4.500v9M6 -16h9" stroke="#fff" strokeWidth="2.200" />
        <path d="M-10 -36q4 -44 44 -46" stroke="#b3261e" strokeWidth="2.600" fill="none" />
        <path d="M10 -36q6 -34 34 -38" stroke="#1c2120" strokeWidth="2.600" fill="none" />
      </g>
    );
  }
  // Drawer trolley
  return (
    <g transform="translate(-100 0)">
      <rect x="-25" y="-82" width="50" height="74" rx="3" fill={ORANGE} />
      <rect x="-27" y="-86" width="54" height="7" rx="2" fill={GRAPHITE} />
      {[0, 1, 2, 3].map((i) => (
        <g key={i}>
          <path d={`M-22 ${-62 + i * 14}H22`} stroke="#b83d00" strokeWidth="1.600" />
          <rect x="-11" y={-71 + i * 14} width="22" height="3" rx="1.500" fill={GRAPHITE} />
        </g>
      ))}
      <circle cx="-16" cy="-4" r="5" fill="#1c2022" />
      <circle cx="16" cy="-4" r="5" fill="#1c2022" />
    </g>
  );
}

export type LiftBayProps = {
  number: number | string;
  car?: Car | null;
  plate?: string | null;
  kind?: JobKind;
  /** 0 on the floor, 1 at working height. */
  lift?: number;
  /** 0 outside, 1 in place. */
  inside?: number;
  /** Signal lamp on the crossbeam. */
  lamp?: string;
  animate?: boolean;
};

/** One two-post lift from the front, 340 × 452 cm. The car goes up between the posts. */
export function LiftBay({ number, car, plate, kind = "other", lift = 0, inside = 1, lamp = "#aab3b0", animate = false }: LiftBayProps) {
  const id = useId();
  const height = car ? workHeight(kind, car) : 0;
  const up = Math.round(height * lift * 10) / 10;
  const arms = car ? up + 13 : 9;
  const moving = animate ? "ws-move" : undefined;
  const off = (kind === "tires" || kind === "brakes") && lift > 0.75;
  const scale = 0.72 + inside * 0.28;

  return (
    <svg className="ws-bay-art" viewBox="-170 -398 340 452" aria-hidden focusable="false">
      <defs>
        <linearGradient id={`${id}p`} x1="0" x2="1" y1="0" y2="0">
          <stop offset="0" stopColor="#c94400" />
          <stop offset="0.24" stopColor={ORANGE} />
          <stop offset="0.6" stopColor="#ff7a30" />
          <stop offset="1" stopColor="#d34a00" />
        </linearGradient>
        <linearGradient id={`${id}s`} x1="0" x2="0" y1="0" y2="1">
          <stop offset="0" stopColor="#4a5357" />
          <stop offset="1" stopColor="#262c2f" />
        </linearGradient>
      </defs>

      <text x="0" y="-150" textAnchor="middle" fontSize="250" fontWeight="900" fill="#1c2120" opacity="0.07" letterSpacing="-8">
        {number}
      </text>

      {/* floor marking, seen in perspective */}
      <path d="M-122 6L-160 52M122 6L160 52" stroke={ORANGE} strokeWidth="5" opacity="0.9" />
      <path d="M-118 6H118" stroke="#fff" strokeOpacity="0.4" strokeWidth="1.500" />

      {/* crossbeam */}
      <rect x="-158" y="-378" width="316" height="15" fill={`url(#${id}s)`} />
      <rect x="-158" y="-364" width="316" height="3" fill="#14181a" />
      <circle cx="0" cy="-352" r="8.500" fill={lamp} stroke="#14181a" strokeWidth="3" />
      <circle cx="0" cy="-352" r="17" fill={lamp} opacity="0.22" />

      {/* posts behind the car */}
      {[-1, 1].map((side) => (
        <g key={side} transform={`translate(${side * 145} 0)`}>
          <rect x="-13" y="-374" width="26" height="374" fill={`url(#${id}p)`} />
          <rect x="-4" y="-362" width="8" height="350" fill="#7e2b00" opacity="0.5" />
          {Array.from({ length: 13 }, (_, i) => (
            <rect key={i} x="-2.600" y={-346 + i * 26} width="5.200" height="10" rx="1.400" fill="#1c2120" opacity="0.6" />
          ))}
          <path d="M-22 0H22V-7H-22Z" fill={GRAPHITE} />
          <circle cx="-17" cy="-9" r="2.400" fill="#8a9397" />
          <circle cx="17" cy="-9" r="2.400" fill="#8a9397" />
        </g>
      ))}

      <ellipse cx="0" cy="4" rx={car ? (104 - up * 0.12) * scale : 0} ry={car ? 8 - up * 0.015 : 0} fill="#0b0e10" opacity={car ? (0.34 - up * 0.0011) * inside : 0} className={moving} />

      {car && lift > 0.5 ? (
        <g opacity={Math.min(1, (lift - 0.5) * 3)}>
          <Prop kind={kind} />
        </g>
      ) : car && height === 0 && inside > 0.95 ? (
        <Prop kind={kind} />
      ) : null}

      {car ? (
        <g className={moving} style={{ transform: `translateY(${-up}px)` }}>
          <g className={moving} style={{ transform: `translateY(${(1 - inside) * -14}px) scale(${scale})`, opacity: Math.min(1, inside * 2.2) }}>
            <CarFront car={car} plate={plate} hanging={lift} wheelsOff={off} lit={inside < 0.98} />
          </g>
        </g>
      ) : null}

      {/* carriages and arms in front */}
      {[-1, 1].map((side) => (
        <g key={side} className={moving} style={{ transform: `translateY(${-arms}px)` }}>
          <rect x={side * 145 - 18} y="-58" width="36" height="66" rx="3" fill={`url(#${id}s)`} />
          <rect x={side * 145 - 18} y="-58" width="36" height="7" fill="#fff" opacity="0.12" />
          <path d={`M${side * 145 - 9} -28h18`} stroke={ORANGE} strokeWidth="4" />
          <path d={`M${side * 138} -4L${side * (car ? 64 : 122)} ${car ? 0 : -2}V${car ? 7 : 7}L${side * 138} 8Z`} fill="#30383b" />
          {car ? <rect x={side * 70 - 9} y="-4" width="18" height="5" rx="1.500" fill="#111516" /> : null}
        </g>
      ))}
    </svg>
  );
}
