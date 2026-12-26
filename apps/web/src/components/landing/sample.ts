import type { HallBay, HallJob, Place } from "@/lib/hall/model";

/** An invented working day for the start page. No real customers, no real cars. */
export const SAMPLE_BAYS: HallBay[] = [
  { id: "1", name: "Bühne 1" },
  { id: "2", name: "Bühne 2" },
  { id: "3", name: "Bühne 3" },
  { id: "4", name: "Bühne 4" },
];

type Row = [bay: string, from: string, to: string, title: string, service: string, model: string, plate: string, color: string, customer: string, place: Place];

const at = (clock: string) => Number(clock.slice(0, 2)) * 60 + Number(clock.slice(3));

const ROWS: Row[] = [
  ["1", "07:30", "08:45", "Räder umstecken", "tire_change", "VW Golf VIII", "EL-MB 418", "Weiß", "Frau Brinkmann", "ready"],
  ["1", "09:15", "11:30", "Bremsen vorne neu", "brake_service", "VW Tiguan", "EL-RT 902", "Rot", "Herr Feldmann", "inside"],
  ["1", "12:30", "14:00", "Inspektion", "inspection", "Skoda Fabia", "NOH-K 27", "Hellblau", "Frau Oltmann", "expected"],
  ["1", "14:30", "16:15", "Stoßdämpfer hinten", "service", "Ford Focus Turnier", "EL-HS 551", "Silber", "Herr Wiese", "expected"],
  ["2", "07:30", "09:30", "Kundendienst groß", "inspection", "Mercedes Sprinter", "LER-GT 88", "Weiß", "Gärtnerei Thaden", "ready"],
  ["2", "09:45", "10:45", "Ölwechsel mit Filter", "oil_change", "Opel Corsa", "EL-P 733", "Gelb", "Frau Schulte", "inside"],
  ["2", "11:00", "13:30", "Kupplung erneuern", "service", "Renault Kangoo", "EL-BD 640", "Dunkelblau", "Bäckerei Deepen", "expected"],
  ["2", "14:15", "15:15", "Ölwechsel mit Filter", "oil_change", "Audi A4 Avant", "WST-L 19", "Schwarz", "Herr Lübben", "expected"],
  ["3", "08:00", "09:15", "Batterie tauschen", "battery", "BMW 320d", "EL-JW 311", "Schwarz", "Herr Wilken", "ready"],
  ["3", "09:30", "12:00", "Zahnriemen und Wasserpumpe", "service", "VW Caddy", "EL-SE 204", "Blau", "Elektro Sievers", "inside"],
  ["3", "13:00", "14:30", "Bremsen hinten neu", "brake_service", "Toyota Yaris", "EL-N 8", "Rot", "Frau Peters", "waiting"],
  ["3", "15:00", "16:30", "Inspektion", "inspection", "Hyundai Tucson", "LER-AV 63", "Grau", "Herr Aden", "expected"],
  ["4", "08:30", "09:15", "HU und AU", "hu_au", "Fiat 500", "EL-C 500", "Hellblau", "Frau Conrads", "ready"],
  ["4", "10:00", "11:00", "HU und AU", "hu_au", "Opel Astra", "EL-FK 172", "Dunkelgrün", "Herr Krüger", "waiting"],
  ["4", "11:30", "12:30", "Klimaservice", "ac_service", "Seat Leon", "NOH-SL 5", "Orange", "Frau Lammers", "expected"],
  ["4", "13:30", "14:30", "HU und AU", "hu_au", "VW Crafter", "EL-WB 1200", "Weiß", "Holzbau Wessels", "expected"],
];

export const SAMPLE_JOBS: HallJob[] = ROWS.map(([bay, from, to, title, service, model, plate, color, customer, place], i) => ({
  id: `sample-${i}`,
  bay,
  start: at(from),
  end: at(to),
  title,
  service,
  model,
  plate,
  color,
  customer,
  place,
}));

/** A light day in March, so that the sun is up while the hall works. */
export const SAMPLE_DAY = "2026-03-18";
export const SAMPLE_START = at("08:20");
export const SAMPLE_REST = at("10:20");
