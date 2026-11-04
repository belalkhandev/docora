export interface Coordinates {
  lat: number;
  lng: number;
}

const AREA_CENTRES: Record<string, Coordinates> = {
  Dhanmondi: { lat: 23.7461, lng: 90.3742 },
  Gulshan: { lat: 23.7925, lng: 90.4078 },
  Uttara: { lat: 23.8759, lng: 90.3795 },
  Mirpur: { lat: 23.8069, lng: 90.3687 },
  Banani: { lat: 23.7937, lng: 90.4066 },
  Mohammadpur: { lat: 23.7662, lng: 90.3589 },
  Bashundhara: { lat: 23.8193, lng: 90.4526 },
  Motijheel: { lat: 23.733, lng: 90.4172 },
  Shyamoli: { lat: 23.7742, lng: 90.3654 },
  Khilgaon: { lat: 23.7507, lng: 90.4286 },
  Wari: { lat: 23.7186, lng: 90.4166 },
  Panthapath: { lat: 23.7516, lng: 90.3877 },
  Shahbagh: { lat: 23.7385, lng: 90.3955 },
  Agargaon: { lat: 23.7778, lng: 90.3799 },
  Agrabad: { lat: 22.325, lng: 91.813 },
  "GEC Circle": { lat: 22.359, lng: 91.8218 },
  Panchlaish: { lat: 22.3637, lng: 91.835 },
  Halishahar: { lat: 22.333, lng: 91.787 },
  Zindabazar: { lat: 24.8949, lng: 91.8687 },
  Ambarkhana: { lat: 24.9084, lng: 91.8721 },
};

const CITY_CENTRES: Record<string, Coordinates> = {
  Dhaka: { lat: 23.8103, lng: 90.4125 },
  Chattogram: { lat: 22.3569, lng: 91.7832 },
  Sylhet: { lat: 24.8949, lng: 91.8687 },
};

export function coordsFor(area: string, city: string): Coordinates | null {
  return AREA_CENTRES[area] ?? CITY_CENTRES[city] ?? null;
}

export function distanceKm(a: Coordinates, b: Coordinates) {
  const rad = (degrees: number) => (degrees * Math.PI) / 180;
  const dLat = rad(b.lat - a.lat);
  const dLng = rad(b.lng - a.lng);
  const h =
    Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;

  return 2 * 6371 * Math.asin(Math.sqrt(h));
}

export function parseNear(value: string | undefined): Coordinates | undefined {
  const [lat, lng] = (value ?? "").split(",").map(Number);
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return undefined;
  if (Math.abs(lat) > 90 || Math.abs(lng) > 180) return undefined;

  return { lat, lng };
}

export function formatNear({ lat, lng }: Coordinates) {
  return `${lat.toFixed(2)},${lng.toFixed(2)}`;
}

export const NEAR_COOKIE = "mp_near";
export const NEAR_RADIUS_KM = 30;

/** True when the point is close enough to a covered area for "near you" results to make sense. */
export function isServed(point: Coordinates, areas: { name: string; city: string }[]) {
  return areas.some((area) => {
    const centre = coordsFor(area.name, area.city);
    return centre !== null && distanceKm(point, centre) <= NEAR_RADIUS_KM;
  });
}
