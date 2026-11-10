export const LENGTH_UNITS = [
  { key: "in", label: "Inch", perInch: 1, digits: 2, step: 0.1 },
  { key: "cm", label: "cm", perInch: 2.54, digits: 1, step: 0.5 },
  { key: "mm", label: "mm", perInch: 25.4, digits: 0, step: 5 },
  { key: "px", label: "px", perInch: 96, digits: 0, step: 10 },
] as const;

export type LengthUnit = (typeof LENGTH_UNITS)[number]["key"];

export const unitOf = (unit: LengthUnit) => LENGTH_UNITS.find((item) => item.key === unit) ?? LENGTH_UNITS[0];

export const toUnit = (inches: number, unit: LengthUnit) => {
  const { perInch, digits } = unitOf(unit);

  return Number((inches * perInch).toFixed(digits));
};

export const fromUnit = (value: number, unit: LengthUnit) => Math.round((value / unitOf(unit).perInch) * 1000) / 1000;

export const stepOf = (unit: LengthUnit) => unitOf(unit).step / unitOf(unit).perInch;
