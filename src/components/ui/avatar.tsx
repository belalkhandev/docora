import Image from "next/image";
import { cn, getInitials } from "@/lib/utils";

type Size = "sm" | "md" | "lg" | "xl2" | "xl";

const sizes: Record<Size, { className: string; pixels: number }> = {
  sm: { className: "h-9 w-9 text-sm", pixels: 36 },
  md: { className: "h-12 w-12 text-base", pixels: 48 },
  lg: { className: "h-16 w-16 text-xl", pixels: 64 },
  xl2: { className: "h-20 w-20 text-2xl", pixels: 80 },
  xl: { className: "h-28 w-28 text-4xl", pixels: 112 },
};

interface AvatarProps {
  id?: number;
  firstName: string;
  lastName: string;
  src: string | null;
  size?: Size;
  className?: string;
}

export function Avatar({ firstName, lastName, src, size = "sm", className }: AvatarProps) {
  const { className: sizeClass, pixels } = sizes[size];
  const base = cn("shrink-0 rounded-md object-cover", sizeClass, className);

  if (src) {
    return (
      <Image
        src={src}
        alt={`${firstName} ${lastName}`}
        width={pixels}
        height={pixels}
        className={base}
      />
    );
  }

  return (
    <span
      aria-hidden
      className={cn(
        base,
        "inline-flex items-center justify-center bg-brand-100 font-display font-bold text-brand-800",
      )}
    >
      {getInitials(firstName, lastName)}
    </span>
  );
}
