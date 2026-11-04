import {
  Baby,
  Bone,
  Brain,
  Droplet,
  Ear,
  Eye,
  Flower2,
  HeartPulse,
  Pill,
  Smile,
  Sparkles,
  Stethoscope,
  type LucideIcon,
} from "lucide-react";

const icons: Record<string, LucideIcon> = {
  Cardiology: HeartPulse,
  Dermatology: Sparkles,
  Pediatrics: Baby,
  Orthopedics: Bone,
  Neurology: Brain,
  Gynecology: Flower2,
  ENT: Ear,
  Endocrinology: Droplet,
  Gastroenterology: Pill,
  Ophthalmology: Eye,
  Psychiatry: Smile,
};

export function SpecialtyIcon({ name, className }: { name: string; className?: string }) {
  const Icon = icons[name] ?? Stethoscope;
  return <Icon className={className} />;
}
