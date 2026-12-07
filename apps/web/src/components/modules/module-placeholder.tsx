import { type ReactNode } from "react";
import { EmptyState } from "@werkstattos/ui";

type ModulePlaceholderProps = {
  title: string;
  description?: string;
  icon?: ReactNode;
};

export function ModulePlaceholder({
  title,
  description = "Dieses Modul wird in einer späteren Phase implementiert.",
  icon,
}: ModulePlaceholderProps) {
  return (
    <EmptyState
      icon={
        icon ?? (
          <svg
            className="h-8 w-8"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            aria-hidden
          >
            <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" />
          </svg>
        )
      }
      title={title}
      description={description}
    />
  );
}
