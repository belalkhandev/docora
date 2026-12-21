import { useEffect, useRef, useState, type ComponentProps } from "react";
import { PrescriptionPad } from "./pad";
import { paperDims } from "./sheet";

const MM_TO_PX = 96 / 25.4;

/** The prescription as it prints, shrunk to the width it is given. */
export function PadSheet(props: Omit<ComponentProps<typeof PrescriptionPad>, "zoom">) {
  const box = useRef<HTMLDivElement>(null);
  const [width, setWidth] = useState(0);
  const paper = paperDims(props.print);

  useEffect(() => {
    const node = box.current;
    if (!node) return;
    const measure = () => setWidth(node.clientWidth);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(node);

    return () => observer.disconnect();
  }, []);

  const zoom = width > 0 ? Math.min(1, width / (paper.width * MM_TO_PX)) : 0.5;

  return (
    <div ref={box} className="w-full">
      <div style={{ width: paper.width * MM_TO_PX * zoom }} className="mx-auto overflow-hidden border border-slate-200 bg-white shadow-sm">
        <PrescriptionPad {...props} zoom={zoom} />
      </div>
    </div>
  );
}
