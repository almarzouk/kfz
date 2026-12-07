import { type HTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type AvatarProps = HTMLAttributes<HTMLDivElement> & {
  name?: string;
  src?: string | null;
  size?: "sm" | "md" | "lg";
  color?: string | null;
};

const sizes = {
  sm: "h-8 w-8 text-xs",
  md: "h-10 w-10 text-sm",
  lg: "h-12 w-12 text-base",
};

function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? "")
    .join("");
}

export function Avatar({
  name = "",
  src,
  size = "md",
  color,
  className,
  ...props
}: AvatarProps) {
  if (src) {
    return (
      <div
        className={cn(
          "shrink-0 overflow-hidden rounded-full ring-2 ring-white",
          sizes[size],
          className,
        )}
        {...props}
      >
        {/* Native img for arbitrary tenant avatar URLs in the design system package. */}
        <img src={src} alt={name} className="h-full w-full object-cover" />
      </div>
    );
  }

  return (
    <div
      className={cn(
        "flex shrink-0 items-center justify-center rounded-full font-semibold ring-2 ring-white",
        !color && "bg-brand-50 text-brand-700",
        sizes[size],
        className,
      )}
      style={
        color
          ? { backgroundColor: `${color}22`, color }
          : undefined
      }
      {...props}
    >
      {initials(name) || "?"}
    </div>
  );
}
