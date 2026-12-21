export interface CatalogOwner {
  type: "docora" | "organization" | "doctor";
  name: string | null;
  forEveryone: boolean;
}

export interface CatalogTerm {
  id: number;
  en: string | null;
  bn: string | null;
  uses: number;
  owner: CatalogOwner;
}

export interface MedicineRow {
  id: number;
  brand: string;
  generic: string;
  form: string;
  strength: string;
  pack: string | null;
  price: string | null;
  company: string | null;
  isActive: boolean;
  displayName: string;
}
