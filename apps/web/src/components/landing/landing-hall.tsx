"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { Pause, Play } from "lucide-react";
import { LicensePlate } from "@werkstattos/ui";
import { Hall, PlaceLegend } from "@/components/hall/hall";
import { DemoCta } from "@/components/landing/demo-cta";
import { SAMPLE_BAYS, SAMPLE_DAY, SAMPLE_JOBS, SAMPLE_REST, SAMPLE_START } from "@/components/landing/sample";
import { branding } from "@/lib/branding";
import { jobAt, nextJob } from "@/lib/hall/model";
import { clock, spell } from "@/lib/hall/time";

/** Headline as a question; the hall below answers it at every minute of the day. */
export function LandingHall() {
  const [minute, setMinute] = useState(SAMPLE_REST);
  const [playing, setPlaying] = useState(false);
  const [bay, setBay] = useState("3");
  const touched = useRef(false);

  // The trolley drives in once, then the picture belongs to the visitor.
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let frame = 0;
    const started = performance.now();
    const run = (now: number) => {
      if (touched.current) return;
      const t = Math.min(1, (now - started) / 2600);
      setMinute(SAMPLE_START + (SAMPLE_REST - SAMPLE_START) * (1 - (1 - t) ** 3));
      if (t < 1) frame = requestAnimationFrame(run);
    };
    frame = requestAnimationFrame(run);

    return () => cancelAnimationFrame(frame);
  }, []);

  const move = useCallback((next: number) => {
    touched.current = true;
    setMinute(next);
  }, []);

  const jobs = SAMPLE_JOBS.filter((job) => job.bay === bay);
  const job = jobAt(jobs, minute);
  const next = nextJob(jobs, minute);

  return (
    <>
      <section className="landing-hero concrete">
        <div className="landing-ask">
          <h1>
            Wer steht gerade auf <span className="whitespace-nowrap">Bühne {bay}?</span>
          </h1>
          <p>
            {branding.productName} zeigt jeden Auftrag dort, wo er steht: auf der Hebebühne, auf dem Hof oder beim Kunden zur
            Freigabe. Eine Software für die ganze Kfz-Werkstatt.
          </p>
        </div>
        <div className="landing-side">
          <DemoCta />
        </div>
      </section>

      <div className="landing-bar">
        <p className="landing-answer">
          {job ? (
            <>
              <LicensePlate>{job.plate}</LicensePlate>
              <span>
                {job.model}, {job.title}, noch {spell(job.end - minute)}
              </span>
            </>
          ) : (
            <span>{next ? `Niemand. Um ${clock(next.start)} Uhr kommt ${next.model}.` : "Niemand mehr. Feierabend auf dieser Bühne."}</span>
          )}
        </p>
        <PlaceLegend className="max-lg:hidden" />
        <button
          type="button"
          className="stage-play"
          aria-pressed={playing}
          onClick={() => {
            touched.current = true;
            setPlaying(!playing);
          }}
        >
          {playing ? <Pause className="size-4" aria-hidden /> : <Play className="size-4" aria-hidden />}
          {playing ? "Anhalten" : "Tag abspielen"}
        </button>
      </div>

      <Hall
        label="Beispieltag in der Halle"
        bays={SAMPLE_BAYS}
        jobs={SAMPLE_JOBS}
        day={SAMPLE_DAY}
        minute={minute}
        onMinute={move}
        playing={playing}
        onPlaying={setPlaying}
        onBay={(picked) => setBay(picked.id)}
        action="ansehen"
      />
      <p className="landing-hint">
        Beispieltag mit erfundenen Kunden. Die Laufkatze am Kran ist die Uhr: ziehen, tippen oder mit den Pfeiltasten bewegen.
      </p>
    </>
  );
}
