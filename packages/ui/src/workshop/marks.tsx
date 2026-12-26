import { cn } from "../lib/utils";
import { type Car } from "./car";
import { CarFront, carHeight } from "./car-front";

/** The product mark: a car between two lift posts. */
export function HallMark({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 36 36" className={className} aria-hidden focusable="false">
      <rect width="36" height="36" rx="4" fill="#ff5f0a" />
      <path d="M4 5h28v3.500H4zM5 8.500h3.500V31H5zM27.500 8.500H31V31h-3.500zM3 29h7.500v3H3zM25.500 29H33v3h-7.500z" fill="#1c2120" />
      <path d="M8.500 23.200h19v2.200h-19z" fill="#1c2120" />
      <path d="M12.600 13.300q.4-1.300 1.700-1.300h7.400q1.300 0 1.700 1.300l1 3q1.100.5 1.100 1.700v4.200h-1.800v1.300h-2.400v-1.300h-6.600v1.300h-2.400v-1.300h-1.800V18q0-1.200 1.100-1.700z" fill="#fff" />
      <path d="M14 13.900h8l.8 2.400h-9.600zM13 18.600h2.600v1.500H13zM20.400 18.600H23v1.500h-2.600z" fill="#1c2120" />
    </svg>
  );
}

/** A German number plate in HTML. */
export function LicensePlate({ children, size = "md", className }: { children?: string | null; size?: "sm" | "md" | "lg"; className?: string }) {
  if (!children) return null;
  return (
    <span className={cn("ws-plate", `ws-plate-${size}`, className)}>
      <span className="ws-plate-eu" aria-hidden />
      {children}
    </span>
  );
}

/** One car on its own, standing on the ground. Decoration beside its plate. */
export function ParkedCar({ car, plate, className, lit }: { car: Car; plate?: string | null; className?: string; lit?: boolean }) {
  const top = Math.max(172, carHeight(car.body) + 10);
  return (
    <svg className={cn("ws-parked", className)} viewBox={`-122 ${-top} 244 ${top + 12}`} aria-hidden focusable="false">
      <ellipse cx="0" cy="1" rx="104" ry="8" fill="#0b0e10" opacity="0.26" />
      <CarFront car={car} plate={plate} lit={lit} />
    </svg>
  );
}
