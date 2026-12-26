/** Colours of the German inspection sticker repeat every six years. */
const COLORS = ["#ff8a1f", "#3d86c6", "#f0c61c", "#9a6a43", "#e59ab4", "#57a65b"];

const colorOf = (year: number) => COLORS[(((year - 2025) % 6) + 6) % 6];

/** The inspection sticker (HU): colour is the year, the number on top is the month. */
export function HuSticker({ year, month, className }: { year: number; month: number; className?: string }) {
  return (
    <svg viewBox="-100 -100 200 200" className={className ? `sticker ${className}` : "sticker"} role="img" aria-label={`HU-Plakette, fällig ${month}/${year}`}>
      <circle r="98" fill="#1c2120" />
      <g className="sticker-ring" style={{ transform: `rotate(${month * 30}deg)` }}>
        <circle r="93" fill={colorOf(year)} />
        {/* the black field beside the twelve tells the month from afar */}
        <path d="M-63.4 -68.0A93 93 0 0 1 63.4 -68.0L40.2 -43.1A59 59 0 0 0 -40.2 -43.1Z" fill="#1c2120" />
        {Array.from({ length: 12 }, (_, i) => {
          const number = i === 0 ? 12 : i;

          return (
            <text key={number} transform={`rotate(${-number * 30}) translate(0 -73)`} textAnchor="middle" fontSize="19" fontWeight="800" fill={[11, 12, 1].includes(number) ? "#fff" : "#1c2120"}>
              {number}
            </text>
          );
        })}
        <circle r="58" fill="none" stroke="#1c2120" strokeWidth="2.500" />
      </g>
      <text y="17" textAnchor="middle" fontSize="50" fontWeight="900" letterSpacing="-2" fill="#1c2120">
        {String(year).slice(2)}
      </text>
    </svg>
  );
}
