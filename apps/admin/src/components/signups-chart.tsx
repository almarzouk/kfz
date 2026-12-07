"use client";

import { useState } from "react";
import { formatNumber, formatShortDate } from "@/lib/format";

type Point = { week_start: string; count: number };

const WIDTH = 640;
const HEIGHT = 220;
const PAD = { top: 16, right: 8, bottom: 28, left: 32 };

/** Single-series weekly bar chart (simple SVG, no chart library). */
export function SignupsChart({ data }: { data: Point[] }) {
  const [hover, setHover] = useState<number | null>(null);
  const max = Math.max(1, ...data.map((point) => point.count));
  const ticks = niceTicks(max);
  const top = ticks[ticks.length - 1];
  const plotWidth = WIDTH - PAD.left - PAD.right;
  const plotHeight = HEIGHT - PAD.top - PAD.bottom;
  const slot = plotWidth / Math.max(1, data.length);
  const barWidth = Math.min(28, slot * 0.6);
  const y = (value: number) => PAD.top + plotHeight - (value / top) * plotHeight;
  const hovered = hover !== null ? data[hover] : null;

  return (
    <div className="relative">
      <svg
        viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
        className="h-auto w-full"
        role="img"
        aria-label="Neue Werkstätten pro Woche, letzte 12 Wochen"
        onMouseLeave={() => setHover(null)}
      >
        {ticks.map((tick) => (
          <g key={tick}>
            <line
              x1={PAD.left}
              x2={WIDTH - PAD.right}
              y1={y(tick)}
              y2={y(tick)}
              stroke={tick === 0 ? "#cbd5e1" : "#eef2f6"}
              strokeWidth={1}
            />
            <text x={PAD.left - 8} y={y(tick) + 4} textAnchor="end" className="fill-slate-400 text-[11px] tabular-nums">
              {formatNumber(tick)}
            </text>
          </g>
        ))}

        {data.map((point, index) => {
          const x = PAD.left + slot * index + (slot - barWidth) / 2;
          const height = Math.max(0, y(0) - y(point.count));
          const radius = Math.min(4, height);

          return (
            <g key={point.week_start} onMouseEnter={() => setHover(index)}>
              {/* Hit target: the full column, bigger than the bar. */}
              <rect x={PAD.left + slot * index} y={PAD.top} width={slot} height={plotHeight} fill="transparent" />
              {height > 0 ? (
                <path
                  d={roundedTopBar(x, y(point.count), barWidth, height, radius)}
                  className={hover === index ? "fill-brand-600" : "fill-brand-500"}
                />
              ) : null}
              {index % 2 === data.length % 2 || data.length <= 8 ? (
                <text
                  x={x + barWidth / 2}
                  y={HEIGHT - 8}
                  textAnchor="middle"
                  className="fill-slate-400 text-[11px] tabular-nums"
                >
                  {formatShortDate(point.week_start)}
                </text>
              ) : null}
            </g>
          );
        })}
      </svg>

      {hovered ? (
        <div
          className="pointer-events-none absolute top-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"
          style={{
            left: `${((PAD.left + slot * (hover ?? 0) + slot / 2) / WIDTH) * 100}%`,
            transform: "translateX(-50%)",
          }}
        >
          <p className="text-slate-500">Woche ab {formatShortDate(hovered.week_start)}</p>
          <p className="font-semibold tabular-nums text-slate-900">
            {formatNumber(hovered.count)} {hovered.count === 1 ? "Anmeldung" : "Anmeldungen"}
          </p>
        </div>
      ) : null}

      <table className="sr-only">
        <caption>Neue Werkstätten pro Woche</caption>
        <thead>
          <tr>
            <th>Woche ab</th>
            <th>Anmeldungen</th>
          </tr>
        </thead>
        <tbody>
          {data.map((point) => (
            <tr key={point.week_start}>
              <td>{formatShortDate(point.week_start)}</td>
              <td>{point.count}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function niceTicks(max: number): number[] {
  const step = max <= 4 ? 1 : max <= 10 ? 2 : Math.ceil(max / 4 / 5) * 5;
  const ticks: number[] = [];

  for (let value = 0; value < max + step; value += step) {
    ticks.push(value);

    if (value >= max) {
      break;
    }
  }

  return ticks;
}

function roundedTopBar(x: number, yTop: number, width: number, height: number, radius: number): string {
  const bottom = yTop + height;

  return [
    `M${x},${bottom}`,
    `V${yTop + radius}`,
    `Q${x},${yTop} ${x + radius},${yTop}`,
    `H${x + width - radius}`,
    `Q${x + width},${yTop} ${x + width},${yTop + radius}`,
    `V${bottom}`,
    "Z",
  ].join(" ");
}
