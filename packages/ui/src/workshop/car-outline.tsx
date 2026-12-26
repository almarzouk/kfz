import { type Car } from "./car";
import { CarFront } from "./car-front";

export type CarView = "front" | "rear" | "left" | "right" | "top";

const INK = "#1c2120";
const GLASS = "#b9cbd3";
const BODY = "#f7f9f8";

const NEUTRAL: Car = { body: "hatch", paint: "#dfe5e3", electric: false };

function Side() {
  return (
    <g>
      <ellipse cx="232" cy="165" rx="214" ry="6" fill={INK} opacity="0.14" />
      <path
        d="M16 130q-4-19 2-31 6-9 42-15l78-10q38-34 76-44 26-5 86-4 56 1 86 18l38 34q16 6 18 22l2 24q0 10-10 12h-30a34 34 0 0 0-68 0H128a34 34 0 0 0-68 0H26q-9 0-10-6z"
        fill={BODY}
        stroke={INK}
        strokeWidth="3"
        strokeLinejoin="round"
      />
      <path d="M154 75q30-29 62-36l38-2v38zM264 37h36q46 1 66 13l18 25H264z" fill={GLASS} stroke={INK} strokeWidth="2.400" strokeLinejoin="round" />
      <path d="M259 36v94M150 78q-10 26 0 54M384 78q-6 12-22 22M62 86q60-2 88-10M150 112h210" fill="none" stroke={INK} strokeWidth="1.600" opacity="0.6" />
      <path d="M232 90h18M352 88h16" stroke={INK} strokeWidth="4" strokeLinecap="round" />
      <path d="M19 99l34-9q-4 13-30 17z" fill="#fff" stroke={INK} strokeWidth="2" />
      <path d="M440 86l-17-5 4 20 16 1z" fill="#b3261e" stroke={INK} strokeWidth="2" />
      <path d="M152 66q-10-10-16 0-1 9 14 10z" fill={BODY} stroke={INK} strokeWidth="2" />
      {[94, 370].map((x) => (
        <g key={x}>
          <circle cx={x} cy="136" r="28" fill="#23282b" />
          <circle cx={x} cy="136" r="17" fill="#d5dbd9" />
          {[0, 72, 144, 216, 288].map((a) => (
            <path key={a} d={`M${x} 136V121`} transform={`rotate(${a} ${x} 136)`} stroke="#59636a" strokeWidth="4" />
          ))}
          <circle cx={x} cy="136" r="4" fill="#59636a" />
        </g>
      ))}
    </g>
  );
}

function Top() {
  return (
    <g>
      <path
        d="M14 95q0-55 26-71 30-10 80-10h240q60 0 76 16 12 20 12 65t-12 65q-16 16-76 16H120q-50 0-80-10-26-16-26-71z"
        fill={BODY}
        stroke={INK}
        strokeWidth="3"
      />
      <path d="M150 28q-20 67 0 134l48-16q-10-51 0-102zM340 46q6 49 0 98l32 14q14-63 0-126z" fill={GLASS} stroke={INK} strokeWidth="2.400" strokeLinejoin="round" />
      <path d="M162 25l42 14h132l30-12zM162 165l42-14h132l30 12z" fill={GLASS} stroke={INK} strokeWidth="2" strokeLinejoin="round" />
      <path d="M268 27v12M268 151v12M138 40q-60 4-104 24M138 150q-60-4-104-24M388 40v110" fill="none" stroke={INK} strokeWidth="1.600" opacity="0.6" />
      <path d="M22 50q6-18 26-23l4 12q-16 6-22 16zM22 140q6 18 26 23l4-12q-16-6-22-16z" fill="#fff" stroke={INK} strokeWidth="2" />
      <path d="M430 34l8 22M430 156l8-22" stroke="#b3261e" strokeWidth="7" strokeLinecap="round" />
      <path d="M166 14l-6-11h14l8 11zM166 176l-6 11h14l8-11z" fill={BODY} stroke={INK} strokeWidth="2" strokeLinejoin="round" />
    </g>
  );
}

function Rear() {
  return (
    <g>
      <ellipse cx="0" cy="2" rx="104" ry="6" fill={INK} opacity="0.14" />
      <path d="M-82 0v-26h26V0zM82 0v-26H56V0z" fill="#23282b" />
      <path d="M-54-148H54q8 0 11 8l14 44q11 6 11 20v52q0 8-8 8H-82q-8 0-8-8v-52q0-14 11-20l14-44q3-8 11-8z" fill={BODY} stroke={INK} strokeWidth="3" strokeLinejoin="round" />
      <path d="M-50-140H50l16 42H-66z" fill={GLASS} stroke={INK} strokeWidth="2.400" strokeLinejoin="round" />
      <path d="M-88-84q20-6 34 0v20h-35zM88-84q-20-6-34 0v20h35z" fill="#b3261e" stroke={INK} strokeWidth="2" />
      <path d="M-54-64H54M-90-40H90" stroke={INK} strokeWidth="1.600" opacity="0.6" />
      <rect x="-31" y="-62" width="62" height="15" rx="2" fill="#fff" stroke={INK} strokeWidth="1.600" />
      <rect x="-70" y="-34" width="26" height="7" rx="2" fill="#b3261e" />
      <rect x="44" y="-34" width="26" height="7" rx="2" fill="#b3261e" />
      <circle cx="0" cy="-78" r="6" fill="none" stroke={INK} strokeWidth="2" />
    </g>
  );
}

const BOX: Record<CarView, string> = {
  left: "0 0 460 176",
  right: "0 0 460 176",
  top: "0 -4 460 198",
  front: "-150 -164 300 176",
  rear: "-150 -164 300 176",
};

/** One car from five sides, for marking damage. */
export function CarOutline({ view, className }: { view: CarView; className?: string }) {
  return (
    <svg viewBox={BOX[view]} className={className} aria-hidden focusable="false">
      {view === "left" ? <Side /> : null}
      {view === "right" ? (
        <g transform="translate(460 0) scale(-1 1)">
          <Side />
        </g>
      ) : null}
      {view === "top" ? <Top /> : null}
      {view === "front" ? <CarFront car={NEUTRAL} plate="HU 2027" /> : null}
      {view === "rear" ? <Rear /> : null}
    </svg>
  );
}
