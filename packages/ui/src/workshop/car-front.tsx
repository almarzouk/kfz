import { useId } from "react";
import { type Body, type Car, mix } from "./car";

/** Real proportions in centimetres, seen from the front. */
type Shape = {
  /** Half the body width. */
  w: number;
  /** Total height. */
  h: number;
  /** Ground clearance. */
  clear: number;
  /** Lower edge of the windscreen. */
  hood: number;
  /** Upper edge of the headlights. */
  nose: number;
  /** Half width of the cabin at the windscreen's lower edge and at the roof. */
  cab: number;
  roof: number;
  rails?: boolean;
};

const SHAPES: Record<Body, Shape> = {
  small: { w: 86, h: 146, clear: 17, hood: 94, nose: 78, cab: 71, roof: 52 },
  hatch: { w: 90, h: 148, clear: 16, hood: 95, nose: 78, cab: 74, roof: 54 },
  sedan: { w: 93, h: 146, clear: 15, hood: 93, nose: 76, cab: 76, roof: 54 },
  wagon: { w: 92, h: 150, clear: 16, hood: 95, nose: 78, cab: 75, roof: 55, rails: true },
  suv: { w: 94, h: 167, clear: 21, hood: 110, nose: 92, cab: 78, roof: 59, rails: true },
  caddy: { w: 91, h: 183, clear: 19, hood: 111, nose: 90, cab: 80, roof: 69 },
  van: { w: 98, h: 199, clear: 20, hood: 119, nose: 95, cab: 88, roof: 78 },
  transporter: { w: 101, h: 262, clear: 21, hood: 128, nose: 100, cab: 92, roof: 86 },
};

export const carHeight = (body: Body) => SHAPES[body].h;

export type CarFrontProps = {
  car: Car;
  plate?: string | null;
  /** Headlights on. */
  lit?: boolean;
  /** Wheels are off, the brake discs show. */
  wheelsOff?: boolean;
  /** How far the car hangs on the lift, 0 to 1: the wheels sag a little. */
  hanging?: number;
};

/**
 * A car from the front as SVG content. Origin is the ground in the middle of
 * the car, y goes up in negative centimetres. Place it inside any <svg>.
 */
export function CarFront({ car, plate, lit = false, wheelsOff = false, hanging = 0 }: CarFrontProps) {
  const id = useId();
  const s = SHAPES[car.body];
  const { w, h, clear, hood, nose, cab, roof } = s;
  const paint = car.paint;
  const light = mix(paint, "#ffffff", 0.42);
  const shade = mix(paint, "#0b0e10", 0.34);
  const deep = mix(paint, "#0b0e10", 0.58);
  const seam = mix(paint, "#0b0e10", 0.5);
  const glass = "#1d262c";
  const sag = hanging * 5;
  const big = car.body === "transporter" || car.body === "van";
  const shoulder = hood + 2;
  const grilleTop = nose - 1;
  const grilleBottom = nose - (big ? 24 : 19);
  const intakeTop = clear + 23;
  const plateY = -((grilleBottom + intakeTop) / 2 + 1);

  const body = `M${-w + 9} ${-clear}C${-w + 3} ${-clear} ${-w + 1} ${-(clear + 6)} ${-w} ${-(clear + 16)}C${-w - 2} ${-(nose - 20)} ${-w - 1} ${-(nose - 4)} ${-w + 3} ${-(nose + 6)}C${-w + 7} ${-(hood - 2)} ${-cab - 7} ${-shoulder} ${-cab + 2} ${-shoulder}H${cab - 2}C${cab + 7} ${-shoulder} ${w - 7} ${-(hood - 2)} ${w - 3} ${-(nose + 6)}C${w + 1} ${-(nose - 4)} ${w + 2} ${-(nose - 20)} ${w} ${-(clear + 16)}C${w - 1} ${-(clear + 6)} ${w - 3} ${-clear} ${w - 9} ${-clear}Z`;
  const cabin = `M${-cab} ${-hood + 2}C${-cab + 3} ${-(hood + 16)} ${-roof - 7} ${-(h - 20)} ${-roof - 1} ${-(h - 8)}C${-roof + 3} ${-(h - 1)} ${-roof + 14} ${-h} ${-roof + 26} ${-h}H${roof - 26}C${roof - 14} ${-h} ${roof - 3} ${-(h - 1)} ${roof + 1} ${-(h - 8)}C${roof + 7} ${-(h - 20)} ${cab - 3} ${-(hood + 16)} ${cab} ${-hood + 2}Z`;
  // The tall boxes carry sheet metal above the windscreen.
  const top = car.body === "transporter" ? hood + 82 : car.body === "van" ? hood + 62 : h - 8;
  const upper = roof + (cab - roof) * (1 - (top - hood) / (h - hood));
  const screen = `M${-cab + 7} ${-(hood + 3)}C${-cab + 10} ${-(hood + 16)} ${-upper - 1} ${-(top - 12)} ${-upper + 4} ${-(top - 4)}C${-upper + 6} ${-top} ${-upper + 12} ${-top} ${-upper + 18} ${-top}H${upper - 18}C${upper - 12} ${-top} ${upper - 6} ${-top} ${upper - 4} ${-(top - 4)}C${upper + 1} ${-(top - 12)} ${cab - 10} ${-(hood + 16)} ${cab - 7} ${-(hood + 3)}Q0 ${-(hood - 3)} ${-cab + 7} ${-(hood + 3)}Z`;
  const lamp = `M${w - 46} ${-(nose - 5)}L${w - 10} ${-(nose + 5)}C${w - 3} ${-(nose + 3)} ${w - 1} ${-(nose - 8)} ${w - 4} ${-(nose - 15)}C${w - 14} ${-(nose - 18)} ${w - 32} ${-(nose - 17)} ${w - 42} ${-(nose - 13)}Z`;

  return (
    <g>
      <defs>
        <linearGradient id={`${id}b`} x1="0" x2="1" y1="0" y2="0">
          <stop offset="0" stopColor={shade} />
          <stop offset="0.16" stopColor={paint} />
          <stop offset="0.5" stopColor={mix(paint, "#ffffff", 0.14)} />
          <stop offset="0.84" stopColor={paint} />
          <stop offset="1" stopColor={shade} />
        </linearGradient>
        <linearGradient id={`${id}v`} x1="0" x2="0" y1="0" y2="1">
          <stop offset="0" stopColor="#fff" stopOpacity="0.38" />
          <stop offset="0.3" stopColor="#fff" stopOpacity="0.05" />
          <stop offset="0.62" stopColor="#000" stopOpacity="0.02" />
          <stop offset="1" stopColor="#000" stopOpacity="0.34" />
        </linearGradient>
        <linearGradient id={`${id}g`} x1="0" x2="0.35" y1="0" y2="1">
          <stop offset="0" stopColor="#5b7079" />
          <stop offset="0.5" stopColor="#2b373e" />
          <stop offset="1" stopColor="#161d21" />
        </linearGradient>
        <clipPath id={`${id}s`}>
          <path d={screen} />
        </clipPath>
        <radialGradient id={`${id}l`}>
          <stop offset="0" stopColor="#fff8dd" stopOpacity="0.95" />
          <stop offset="0.35" stopColor="#ffe9a6" stopOpacity="0.45" />
          <stop offset="1" stopColor="#ffe9a6" stopOpacity="0" />
        </radialGradient>
      </defs>

      {/* underbody, axle and wheels */}
      <path d={`M${-w + 22} ${-clear - 4}L${-w + 34} ${-clear + 7}H-20L-14 ${-clear + 11}H22L28 ${-clear + 7}H${w - 34}L${w - 22} ${-clear - 4}Z`} fill="#24292c" />
      {[-1, 1].map((side) => (
        <g key={side} transform={`translate(${side * (w - 14)} ${sag})`}>
          {wheelsOff ? (
            <g>
              <rect x={-side * 9 - 7} y="-37" width="14" height="10" rx="2" fill="#2e3437" />
              <rect x="-4" y="-49" width="8" height="34" rx="2" fill="#aab3b6" />
              <rect x="-4" y="-49" width="3" height="34" fill="#d6dcde" />
              <rect x="-6" y="-46" width="12" height="12" rx="2" fill="#ff5f0a" />
            </g>
          ) : (
            <g>
              <rect x="-12" y="-64" width="24" height="64" rx="8" fill="#1b1f21" />
              <path d="M-5 -58V-6M0 -60V-4M5 -58V-6" stroke="#33393c" strokeWidth="1.6" />
              <path d="M-11 -10q11 7 22 0" stroke="#0d0f10" strokeWidth="2" fill="none" />
            </g>
          )}
        </g>
      ))}

      {/* cabin */}
      <path d={cabin} fill={`url(#${id}b)`} />
      <path d={cabin} fill={`url(#${id}v)`} />
      {s.rails ? <path d={`M${-roof + 3} ${-h + 4}q1 -7 8 -7.5M${roof - 3} ${-h + 4}q-1 -7 -8 -7.5`} stroke="#4d565a" strokeWidth="4" fill="none" strokeLinecap="round" /> : null}
      <path d={screen} fill={glass} />
      <g clipPath={`url(#${id}s)`}>
        <rect x={-w} y={-h} width={w * 2} height={h} fill={`url(#${id}g)`} />
        {/* seats, steering wheel, mirror */}
        <path d={`M-50 ${-hood}v-14q0 -9 9 -10v-6q0 -7 8 -7t8 7v6q9 1 9 10v14ZM16 ${-hood}v-14q0 -9 9 -10v-6q0 -7 8 -7t8 7v6q9 1 9 10v14Z`} fill="#12181b" opacity="0.85" />
        <ellipse cx="33" cy={-(hood + 5)} rx="16" ry="11" fill="none" stroke="#0c1113" strokeWidth="3.6" />
        <path d={`M${-cab * 0.9} ${-hood}L${-cab * 0.2} ${-top}H${cab * 0.12}L${-cab * 0.42} ${-hood}Z`} fill="#fff" opacity="0.13" />
        <path d={`M${-cab * 0.3} ${-hood}L${cab * 0.24} ${-top}H${cab * 0.33}L${-cab * 0.18} ${-hood}Z`} fill="#fff" opacity="0.1" />
        <rect x="-9" y={-(top - 3)} width="18" height="6" rx="2" fill="#0c1113" />
      </g>
      <path d={`M-4 ${-(hood + 2)}L${-cab + 22} ${-(hood + 10)}M${cab - 20} ${-(hood + 3)}L4 ${-(hood + 11)}`} stroke="#0e1214" strokeWidth="2.2" strokeLinecap="round" />

      {/* mirrors */}
      {[-1, 1].map((side) => (
        <g key={side} transform={`translate(${side * (cab + (big ? 6 : 1))} ${-(hood + (big ? 20 : 8))}) scale(${side} 1)`}>
          <path d="M0 5L9 2" stroke={deep} strokeWidth="4" />
          <path d={big ? "M7 -14Q18 -17 20 -8V8Q19 15 12 14Q7 13 7 6Z" : "M7 -7Q20 -11 24 -3Q25 6 16 7Q8 7 7 2Z"} fill={paint} />
          <path d={big ? "M7 -14Q18 -17 20 -8V8Q19 15 12 14Q7 13 7 6Z" : "M7 -7Q20 -11 24 -3Q25 6 16 7Q8 7 7 2Z"} fill="#000" opacity="0.14" />
        </g>
      ))}

      {/* front end */}
      <path d={body} fill={`url(#${id}b)`} />
      <path d={body} fill={`url(#${id}v)`} />
      <path d={`M${-cab + 8} ${-(hood - 1)}Q${-w + 34} ${-(nose + 8)} ${-w + 45} ${-(nose - 3)}M${cab - 8} ${-(hood - 1)}Q${w - 34} ${-(nose + 8)} ${w - 45} ${-(nose - 3)}`} stroke={seam} strokeWidth="1.3" fill="none" opacity="0.75" />
      <path d={`M-28 ${-(hood - 2)}Q-31 ${-(nose + 6)} -35 ${-(nose + 1)}M28 ${-(hood - 2)}Q31 ${-(nose + 6)} 35 ${-(nose + 1)}`} stroke={light} strokeWidth="1.6" fill="none" opacity="0.55" />
      <path d={`M${-w + 2} ${-(clear + 34)}Q0 ${-(clear + 27)} ${w - 2} ${-(clear + 34)}`} stroke={seam} strokeWidth="1" fill="none" opacity="0.5" />

      {/* grille or closed nose */}
      {car.electric ? (
        <g>
          <path d={`M${-w + 46} ${-(nose - 6)}H${w - 46}`} stroke={lit ? "#fff6d8" : "#dfe5e6"} strokeWidth="2.6" strokeLinecap="round" />
          <circle cx="0" cy={-(nose - 6)} r="6" fill={shade} stroke="#dfe5e6" strokeWidth="1.6" />
        </g>
      ) : (
        <g>
          <path d={`M${-w + 47} ${-grilleTop}H${w - 47}L${w - 53} ${-grilleBottom}Q0 ${-(grilleBottom - 4)} ${-w + 53} ${-grilleBottom}Z`} fill="#14181a" />
          {[0.3, 0.58, 0.84].map((f) => (
            <path key={f} d={`M${-w + 50 + f * 4} ${-(grilleTop - f * (grilleTop - grilleBottom))}H${w - 50 - f * 4}`} stroke="#5f696d" strokeWidth="1.4" />
          ))}
          <circle cx="0" cy={-(grilleTop + grilleBottom) / 2} r="6.6" fill="#20262a" stroke="#cfd6d8" strokeWidth="1.8" />
        </g>
      )}

      {/* lamps */}
      {[1, -1].map((side) => (
        <g key={side} transform={`scale(${side} 1)`}>
          <path d={lamp} fill="#101416" />
          <path d={lamp} fill={lit ? "#fff3c9" : "#a9b6ba"} opacity={lit ? 0.9 : 0.5} transform={`translate(${w * 0.045} ${-nose * 0.055}) scale(0.94)`} />
          <circle cx={w - 17} cy={-(nose - 7)} r="6" fill={lit ? "#fffdf2" : "#e6eced"} stroke="#3a4448" strokeWidth="1.6" />
          <circle cx={w - 32} cy={-(nose - 8.5)} r="4.4" fill={lit ? "#fffdf2" : "#d5dddf"} stroke="#3a4448" strokeWidth="1.4" />
          <path d={`M${w - 43} ${-(nose - 5.5)}L${w - 10} ${-(nose + 3.4)}`} stroke={lit ? "#fff" : "#f4f7f7"} strokeWidth="1.8" strokeLinecap="round" />
          {lit ? <circle cx={w - 22} cy={-(nose - 7)} r="34" fill={`url(#${id}l)`} /> : null}
          <path d={`M${w - 27} ${-(clear + 21)}L${w - 7} ${-(clear + 25)}L${w - 9} ${-(clear + 11)}L${w - 23} ${-(clear + 8)}Z`} fill="#161a1c" />
          <circle cx={w - 16} cy={-(clear + 16)} r="3.4" fill="#cfd7d9" />
        </g>
      ))}

      {/* lower intake and lip */}
      <path d={`M${-w + 33} ${-intakeTop}H${w - 33}L${w - 40} ${-(clear + 8)}Q0 ${-(clear + 5)} ${-w + 40} ${-(clear + 8)}Z`} fill="#15191b" />
      <path d={`M${-w + 37} ${-(clear + 15.5)}H${w - 37}`} stroke="#3b4447" strokeWidth="1.3" />
      <path d={`M${-w + 12} ${-clear - 1}H${w - 12}`} stroke="#14181a" strokeWidth="3" strokeLinecap="round" />

      {/* number plate */}
      {plate ? (
        <g transform={`translate(0 ${plateY})`}>
          <rect x="-39" y="-9.5" width="78" height="19" rx="2.4" fill="#fdfdfb" stroke="#101416" strokeWidth="1.5" />
          <path d="M-36.6 -8.7H-30V8.7H-36.6Q-38.2 8.7 -38.2 7V-7Q-38.2 -8.7 -36.6 -8.7Z" fill="#0b4aa2" />
          <text x="4.5" y="4.9" textAnchor="middle" fontSize={plate.length > 9 ? 11.6 : 13.4} fontWeight="700" fill="#101416" textLength={Math.min(64, plate.length * 7.1)} lengthAdjust="spacingAndGlyphs">
            {plate}
          </text>
        </g>
      ) : null}
    </g>
  );
}
