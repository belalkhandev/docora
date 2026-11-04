import type { ImgHTMLAttributes } from "react";

type Props = Omit<ImgHTMLAttributes<HTMLImageElement>, "src" | "width" | "height"> & {
  src: string;
  width?: number;
  height?: number;
  fill?: boolean;
  priority?: boolean;
  unoptimized?: boolean;
  sizes?: string;
  quality?: number;
};

export default function Image({ src, fill, priority: _p, unoptimized: _u, quality: _q, sizes: _s, style, alt, ...rest }: Props) {
  const fillStyle = fill ? { position: "absolute" as const, inset: 0, width: "100%", height: "100%", ...style } : style;
  return <img src={src} alt={alt ?? ""} style={fillStyle} {...rest} />;
}
