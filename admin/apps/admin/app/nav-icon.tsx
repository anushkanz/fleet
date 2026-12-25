import {
  BarChart3,
  BookOpen,
  Calendar,
  CalendarDays,
  Circle,
  CircleHelp,
  Cog,
  FileText,
  Fuel,
  Languages,
  LayoutDashboard,
  List,
  Receipt,
  ScrollText,
  Settings,
  TriangleAlert,
  Truck,
  Upload,
  Users,
  Wrench,
  type LucideIcon,
} from 'lucide-react';
import type { NavIcon } from '@/lib/menu';

const ICONS: Record<NavIcon, LucideIcon> = {
  'layout-dashboard': LayoutDashboard,
  truck: Truck,
  upload: Upload,
  calendar: Calendar,
  'file-text': FileText,
  'book-open': BookOpen,
  fuel: Fuel,
  wrench: Wrench,
  cog: Cog,
  circle: Circle,
  'triangle-alert': TriangleAlert,
  receipt: Receipt,
  'calendar-days': CalendarDays,
  'bar-chart-3': BarChart3,
  'scroll-text': ScrollText,
  users: Users,
  list: List,
  settings: Settings,
  languages: Languages,
  'circle-help': CircleHelp,
};

export function NavIconGlyph({ name, className }: { name: NavIcon; className?: string }) {
  const Icon = ICONS[name];
  return <Icon aria-hidden className={className} />;
}
