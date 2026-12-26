import { describe, expect, it } from "vitest";
import { busiestMinute, jobAt, nextJob, occupancy, placeOf, poseAt, type HallJob } from "@/lib/hall/model";
import { addDays, clock, daylight, instantOf, localTime, readClock, spell } from "@/lib/hall/time";

const job = (id: string, bay: string, start: number, end: number): HallJob => ({
  id,
  bay,
  start,
  end,
  title: "Ölwechsel",
  place: "inside",
});

describe("hall model", () => {
  const jobs = [job("a", "1", 480, 540), job("b", "1", 600, 660), job("c", "2", 500, 620)];
  const bays = [{ id: "1", name: "Bühne 1" }, { id: "2", name: "Bühne 2" }];

  it("lets the car drive in, rise, and stand on the floor before it leaves", () => {
    expect(poseAt(jobs[0], 480)).toEqual({ inside: 0.25, lift: 0 });
    expect(poseAt(jobs[0], 510)).toEqual({ inside: 1, lift: 1 });
    expect(poseAt(jobs[0], 536)).toEqual({ inside: 1, lift: 0 });
  });

  it("knows the current and the next job of a lift", () => {
    expect(jobAt(jobs.slice(0, 2), 540)).toBeNull();
    expect(jobAt(jobs.slice(0, 2), 539)?.id).toBe("a");
    expect(nextJob(jobs.slice(0, 2), 540)?.id).toBe("b");
  });

  it("counts lifts in use and finds a busy minute", () => {
    expect(occupancy(bays, jobs, 480, 660)).toEqual([1, 2, 1, 1, 2, 1]);
    const best = busiestMinute(jobs, 480, 1020);
    expect(jobs.filter((entry) => entry.start <= best && best < entry.end)).toHaveLength(2);
  });

  it("maps every order status to one place", () => {
    expect(placeOf("kva_versendet")).toBe("waiting");
    expect(placeOf("qualitaetskontrolle")).toBe("inside");
    expect(placeOf(null)).toBe("expected");
  });
});

describe("workshop time", () => {
  it("reads instants on the German clock in winter and summer", () => {
    expect(localTime("2026-12-28T23:30:00Z")).toEqual({ day: "2026-12-29", minute: 30 });
    expect(localTime("2026-07-01T06:00:00Z")).toEqual({ day: "2026-07-01", minute: 480 });
    expect(instantOf("2026-12-28", 480).toISOString()).toBe("2026-12-28T07:00:00.000Z");
    expect(instantOf("2026-07-01", 480).toISOString()).toBe("2026-07-01T06:00:00.000Z");
  });

  it("formats and reads the time", () => {
    expect(clock(615)).toBe("10:15");
    expect(readClock("10:15")).toBe(615);
    expect(readClock("03:00")).toBeNull();
    expect(spell(80)).toBe("1 Std. 20 Min.");
    expect(addDays("2026-12-31", 1)).toBe("2027-01-01");
  });

  it("is dark on a December morning and light in June", () => {
    expect(daylight("2026-12-28", 430)).toBe(0);
    expect(daylight("2026-06-28", 430)).toBe(1);
  });
});
