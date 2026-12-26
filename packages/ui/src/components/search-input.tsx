import { forwardRef, type InputHTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type SearchInputProps = Omit<InputHTMLAttributes<HTMLInputElement>, "type"> & {
  shortcut?: string;
  icon?: ReactNode;
};

function DefaultSearchIcon() {
  return (
    <svg
      className="h-4 w-4 shrink-0"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden
    >
      <circle cx="11" cy="11" r="8" />
      <path d="M21 21l-4.35-4.35" />
    </svg>
  );
}

export const SearchInput = forwardRef<HTMLInputElement, SearchInputProps>(
  ({ className, shortcut, icon, ...props }, ref) => (
    <div
      className={cn(
        "flex h-11 w-full items-center gap-2.5 rounded-lg border border-slate-400 bg-white px-3.5",
        "transition-colors duration-150",
        "focus-within:border-slate-900 focus-within:ring-2 focus-within:ring-slate-900",
        className,
      )}
    >
      <span className="shrink-0 text-slate-400">{icon ?? <DefaultSearchIcon />}</span>
      <input
        ref={ref}
        type="search"
        className={cn(
          "min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-slate-900 sm:text-[15px] outline-none",
          "placeholder:text-slate-400",
          "[&::-webkit-search-cancel-button]:appearance-none",
          "[&::-webkit-search-decoration]:appearance-none",
        )}
        {...props}
      />
      {shortcut ? (
        <kbd className="hidden shrink-0 rounded-sm bg-slate-200 px-1.5 py-0.5 text-xs font-semibold text-slate-700 sm:inline">
          {shortcut}
        </kbd>
      ) : null}
    </div>
  ),
);

SearchInput.displayName = "SearchInput";
