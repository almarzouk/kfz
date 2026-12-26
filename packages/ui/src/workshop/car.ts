/** Which body stands on the lift, read from the maker's model name, and its paint. */

export type Body = "small" | "hatch" | "sedan" | "wagon" | "suv" | "caddy" | "van" | "transporter";

export type Car = {
  body: Body;
  /** Paint as a hex colour. */
  paint: string;
  /** Electric cars have no grille. */
  electric: boolean;
};

const BODIES: [RegExp, Body][] = [
  [/sprinter|crafter|ducato|master|transit(?! custom)|daily|boxer|jumper/i, "transporter"],
  [/vito|transit custom|transporter|\bt[567]\b|v-klasse|multivan|trafic|vivaro|expert|jumpy/i, "van"],
  [/caddy|kangoo|berlingo|partner|citan|combo|touran|sharan|rifter/i, "caddy"],
  [/tiguan|touareg|t-roc|t-cross|\bx[1-7]\b|\bq[2-8]\b|kuga|puma|tucson|santa|mokka|crossland|grandland|enyaq|kodiaq|karoq|kamiq|gl[abces]|rav4|yaris cross|captur|kadjar|austral|sportage|qashqai|juke|cx-|2008|3008|duster/i, "suv"],
  [/variant|avant|touring|kombi|combi|turnier|tourer|t-modell|estate|sw\b|caravan/i, "wagon"],
  [/limousine|\b[357][123]\d[di]\b|\b[ce] ?\d{3}|a[468]\b|passat|superb|insignia|mondeo|octavia/i, "sedan"],
  [/polo|corsa|fiesta|fabia|yaris|clio|up!|lupo|twingo|smart|i10|i20|aygo|\badam\b|\b208\b|ibiza|picanto|panda|\b500\b|\bfox\b|\bka\b/i, "small"],
];

const PAINTS: [RegExp, string][] = [
  [/anthrazit/i, "#3b4348"],
  [/graphit/i, "#59636a"],
  [/schwarz|black/i, "#23282c"],
  [/silber|silver/i, "#b4bcc1"],
  [/grau|gr[ae]y/i, "#868f94"],
  [/perl|creme|beige/i, "#e6e4da"],
  [/wei(ß|ss)|white/i, "#eaeeee"],
  [/dunkelblau/i, "#1d3f68"],
  [/hellblau/i, "#6fa3c4"],
  [/blau|blue/i, "#2b659c"],
  [/dunkelrot|bordeaux/i, "#7c1d21"],
  [/rot|red/i, "#bd2a22"],
  [/gr(ü|ue)n|green/i, "#2c6650"],
  [/gelb|gold|yellow/i, "#dba920"],
  [/braun|brown/i, "#6b5140"],
  [/orange/i, "#d9571a"],
];

const FALLBACK = ["#eaeeee", "#b4bcc1", "#3b4348", "#2b659c", "#7f898e", "#b7251f", "#23282c", "#2f5a4a"];

function hash(text: string): number {
  let value = 7;
  for (const letter of text) value = (value * 31 + letter.charCodeAt(0)) >>> 0;
  return value;
}

/** Same car, same picture: without a stored colour the plate decides. */
export function carFrom(model?: string | null, color?: string | null, plate?: string | null): Car {
  const name = model ?? "";
  return {
    body: BODIES.find(([pattern]) => pattern.test(name))?.[1] ?? "hatch",
    paint: PAINTS.find(([pattern]) => pattern.test(color ?? ""))?.[1] ?? FALLBACK[hash(plate ?? name) % FALLBACK.length],
    electric: /\bid\.?\d|enyaq|e-tron|\bi[347]\b|leaf|zoe|tesla|model [3ysx]|electric|elektro|ioniq|\beq[abces]/i.test(name),
  };
}

/** Mix two hex colours, share of the second between 0 and 1. */
export function mix(a: string, b: string, share: number): string {
  const read = (hex: string) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
  const [x, y] = [read(a), read(b)];
  return `#${x.map((v, i) => Math.round(v + (y[i] - v) * share).toString(16).padStart(2, "0")).join("")}`;
}
