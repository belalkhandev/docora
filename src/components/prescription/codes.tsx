import JsBarcode from "jsbarcode";
import { QRCodeSVG } from "qrcode.react";

const MODULE_MM = 0.25;
const QUIET = 10;

function barsOf(value: string): string {
  const target: { encodings?: { data: string }[] } = {};
  JsBarcode(target, value, { format: "CODE128" });

  return (target.encodings ?? []).map((part) => part.data).join("");
}

export function BarcodeImage({ value, className = "" }: { value: string; className?: string }) {
  const bars = barsOf(value);
  const width = bars.length + QUIET * 2;
  const path = [...bars.matchAll(/1+/g)].map((run) => `M${run.index + QUIET} 0h${run[0].length}v1h-${run[0].length}z`).join("");

  return (
    <div className={`bg-white text-center text-black ${className}`} style={{ width: `${width * MODULE_MM}mm` }}>
      <svg
        role="img"
        aria-label={`Barcode ${value}`}
        viewBox={`0 0 ${width} 1`}
        preserveAspectRatio="none"
        shapeRendering="crispEdges"
        style={{ display: "block", width: "100%", height: "9mm" }}
      >
        <path d={path} fill="#000000" />
      </svg>
      <p style={{ fontSize: "2.6mm", lineHeight: 1.3 }}>{value}</p>
    </div>
  );
}

export function QrImage({ value, className = "" }: { value: string; className?: string }) {
  return (
    <div className={`bg-white text-center text-black ${className}`} style={{ width: "22mm" }}>
      <QRCodeSVG value={value} level="M" marginSize={4} title="Scan to verify" style={{ display: "block", width: "22mm", height: "22mm" }} />
      <p style={{ fontSize: "2.4mm", lineHeight: 1.2, marginTop: "-1.5mm" }}>Scan to verify</p>
    </div>
  );
}
