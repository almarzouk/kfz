import {
  Calendar,
  CalendarRange,
  Car,
  ChevronDown,
  CircleDot,
  ClipboardList,
  ClipboardPen,
  Clock,
  FileSpreadsheet,
  FileText,
  HelpCircle,
  LayoutDashboard,
  LogOut,
  Package,
  Receipt,
  Repeat,
  Settings,
  Sparkles,
  UserCog,
  Users,
  Wallet,
  Workflow,
  type LucideIcon,
} from "lucide-react";

const iconMap: Record<string, LucideIcon> = {
  "layout-dashboard": LayoutDashboard,
  users: Users,
  car: Car,
  receipt: Receipt,
  "file-text": FileText,
  wallet: Wallet,
  "clipboard-list": ClipboardList,
  calendar: Calendar,
  "calendar-range": CalendarRange,
  "file-spreadsheet": FileSpreadsheet,
  "clipboard-pen": ClipboardPen,
  package: Package,
  "circle-dot": CircleDot,
  repeat: Repeat,
  workflow: Workflow,
  "user-cog": UserCog,
  clock: Clock,
  settings: Settings,
  "log-out": LogOut,
  sparkles: Sparkles,
  "help-circle": HelpCircle,
};

export function NavIcon({
  name,
  className = "h-[18px] w-[18px]",
}: {
  name: string;
  className?: string;
}) {
  const Icon = iconMap[name] ?? HelpCircle;

  return <Icon className={className} strokeWidth={1.75} aria-hidden />;
}

export { ChevronDown };
