import type { Doctor, DoctorLocalized } from "@/types/doctor";

const names: Record<string, string> = {
  Tahmina: "তাহমিনা", Rafiq: "রফিক", Nusrat: "নুসরাত", Imran: "ইমরান", Sharmin: "শারমিন",
  Kamal: "কামাল", Farhana: "ফারহানা", Mahbub: "মাহবুব", Sadia: "সাদিয়া", Anis: "আনিস",
  Rumana: "রুমানা", Tanvir: "তানভীর", Lubna: "লুবনা", Shahriar: "শাহরিয়ার", Mitu: "মিতু",
  Zahid: "জাহিদ", Ayesha: "আয়েশা", Fatema: "ফাতেমা", Jannatul: "জান্নাতুল", Sumaiya: "সুমাইয়া",
  Tasnim: "তাসনিম", Nadia: "নাদিয়া", Rehana: "রেহানা", Shirin: "শিরিন", Maliha: "মালিহা",
  Sabrina: "সাবরিনা", Afroza: "আফরোজা", Nasrin: "নাসরিন", Tania: "তানিয়া", Samira: "সামিরা",
  Rokeya: "রোকেয়া", Dilruba: "দিলরুবা", Mahfuza: "মাহফুজা", Arif: "আরিফ", Mizanur: "মিজানুর",
  Shafiq: "শফিক", Nazmul: "নাজমুল", Faisal: "ফয়সাল", Masud: "মাসুদ", Habib: "হাবিব",
  Rashed: "রাশেদ", Sohel: "সোহেল", Jahid: "জাহিদ", Monir: "মনির", Asif: "আসিফ",
  Touhid: "তৌহিদ", Rezaul: "রেজাউল", Saiful: "সাইফুল", Enamul: "এনামুল", Mahmudul: "মাহমুদুল",
  Akter: "আক্তার", Hasan: "হাসান", Rahman: "রহমান", Chowdhury: "চৌধুরী", Sultana: "সুলতানা",
  Uddin: "উদ্দিন", Islam: "ইসলাম", Alam: "আলম", Karim: "করিম", Mahmud: "মাহমুদ",
  Haque: "হক", Ahmed: "আহমেদ", Jahan: "জাহান", Kabir: "কবির", Das: "দাস",
  Hossain: "হোসেন", Khan: "খান", Sarker: "সরকার", Miah: "মিয়া", Talukder: "তালুকদার",
  Siddique: "সিদ্দিক", Bhuiyan: "ভূঁইয়া", Mollah: "মোল্লা", Biswas: "বিশ্বাস",
};

const titles: Record<string, string> = { "Dr.": "ডা.", "Prof.": "অধ্যাপক", "Prof. Dr.": "অধ্যাপক ডা." };

const specialties: Record<string, string> = {
  Cardiology: "হৃদরোগ",
  Dermatology: "চর্মরোগ",
  Pediatrics: "শিশুরোগ",
  Orthopedics: "অর্থোপেডিক্স",
  Neurology: "স্নায়ুরোগ",
  Gynecology: "স্ত্রীরোগ",
  Medicine: "মেডিসিন",
  ENT: "নাক-কান-গলা",
  Endocrinology: "ডায়াবেটিস ও হরমোন",
  Gastroenterology: "পরিপাকতন্ত্র ও লিভার",
  Ophthalmology: "চক্ষুরোগ",
  Psychiatry: "মানসিক রোগ",
};

const headlines: Record<string, string> = {
  Medicine: "দৈনন্দিন অসুস্থতা ও দীর্ঘমেয়াদি রোগের জন্য মেডিসিন বিশেষজ্ঞ",
  Cardiology: "বুকে ব্যথা, উচ্চ রক্তচাপ ও হৃদ্‌স্পন্দনের সমস্যার হৃদরোগ বিশেষজ্ঞ",
  Pediatrics: "নবজাতক, শিশু ও কিশোরদের যত্নে শিশুরোগ বিশেষজ্ঞ",
  Gynecology: "নারীস্বাস্থ্য, গর্ভকালীন ও মাতৃত্বকালীন সেবা",
  Dermatology: "ত্বক, চুল ও অ্যালার্জি বিশেষজ্ঞ",
  Orthopedics: "হাড়, জোড়া ও খেলাধুলাজনিত আঘাতের সার্জন",
  Neurology: "মাথাব্যথা, স্ট্রোক ও স্নায়ুর রোগের বিশেষজ্ঞ",
  ENT: "নাক, কান ও গলার বিশেষজ্ঞ ও সার্জন",
  Endocrinology: "ডায়াবেটিস, থাইরয়েড ও হরমোন বিশেষজ্ঞ",
  Gastroenterology: "পেট, পরিপাকতন্ত্র ও লিভারের রোগের বিশেষজ্ঞ",
  Ophthalmology: "দৃষ্টি, ছানি ও গ্লুকোমার চক্ষু বিশেষজ্ঞ",
  Psychiatry: "দুশ্চিন্তা, বিষণ্নতা ও ঘুমের সমস্যার মানসিক স্বাস্থ্য বিশেষজ্ঞ",
};

const services: Record<string, string> = {
  Echocardiography: "ইকোকার্ডিওগ্রাফি",
  "ECG & ETT": "ইসিজি ও ইটিটি",
  "Hypertension management": "উচ্চ রক্তচাপ নিয়ন্ত্রণ",
  "Angiogram counselling": "অ্যানজিওগ্রাম পরামর্শ",
  "Fever & infection": "জ্বর ও সংক্রমণ",
  "Diabetes follow-up": "ডায়াবেটিস ফলো-আপ",
  "Health check-up": "স্বাস্থ্য পরীক্ষা",
  "Blood pressure care": "রক্তচাপের চিকিৎসা",
  Vaccination: "টিকাদান",
  "Growth monitoring": "শিশুর বৃদ্ধি পর্যবেক্ষণ",
  "Newborn care": "নবজাতকের যত্ন",
  "Nutrition counselling": "পুষ্টি পরামর্শ",
  "Knee replacement": "হাঁটু প্রতিস্থাপন",
  Arthroscopy: "আর্থ্রোস্কপি",
  "Fracture care": "হাড় ভাঙার চিকিৎসা",
  "Back pain clinic": "কোমর ব্যথার চিকিৎসা",
  "Prenatal care": "গর্ভকালীন সেবা",
  "Fertility counselling": "বন্ধ্যত্ব পরামর্শ",
  "PCOS management": "পিসিওএস চিকিৎসা",
  "Normal & C-section delivery": "নরমাল ও সিজারিয়ান ডেলিভারি",
  "Migraine management": "মাইগ্রেনের চিকিৎসা",
  EEG: "ইইজি",
  "Stroke rehabilitation": "স্ট্রোক পুনর্বাসন",
  "Epilepsy care": "মৃগীরোগের চিকিৎসা",
  "Acne treatment": "ব্রণের চিকিৎসা",
  "Eczema care": "একজিমার চিকিৎসা",
  "Laser therapy": "লেজার থেরাপি",
  "Hair fall treatment": "চুল পড়ার চিকিৎসা",
  "Sinus surgery": "সাইনাস সার্জারি",
  Tonsillectomy: "টনসিল অপারেশন",
  "Hearing tests": "শ্রবণ পরীক্ষা",
  "Vertigo clinic": "মাথা ঘোরার চিকিৎসা",
  "Diabetes management": "ডায়াবেটিস নিয়ন্ত্রণ",
  "Thyroid disorders": "থাইরয়েডের সমস্যা",
  "Hormone therapy": "হরমোন থেরাপি",
  "Weight management": "ওজন নিয়ন্ত্রণ",
  Endoscopy: "এন্ডোস্কপি",
  Colonoscopy: "কোলনোস্কপি",
  "IBS management": "আইবিএস চিকিৎসা",
  "Liver disease care": "লিভারের রোগের চিকিৎসা",
  "Cataract surgery": "ছানি অপারেশন",
  "LASIK evaluation": "ল্যাসিক মূল্যায়ন",
  "Glaucoma screening": "গ্লুকোমা পরীক্ষা",
  "Retina examination": "রেটিনা পরীক্ষা",
  "Anxiety treatment": "দুশ্চিন্তার চিকিৎসা",
  "Depression care": "বিষণ্নতার চিকিৎসা",
  "Sleep problems": "ঘুমের সমস্যা",
  Counselling: "কাউন্সেলিং",
  "Arrhythmia care": "অনিয়মিত হৃদ্‌স্পন্দনের চিকিৎসা",
  "Holter monitoring": "হল্টার মনিটরিং",
  "Heart failure clinic": "হার্ট ফেইলিউর চিকিৎসা",
  "Asthma care": "হাঁপানির চিকিৎসা",
  "Developmental checks": "শিশুর বিকাশ পরীক্ষা",
  "Allergy testing": "অ্যালার্জি পরীক্ষা",
  "Psoriasis care": "সোরিয়াসিসের চিকিৎসা",
  "Mole mapping": "তিল পরীক্ষা",
  "Spinal surgery": "মেরুদণ্ডের সার্জারি",
  "Trauma care": "আঘাতের চিকিৎসা",
  "Physiotherapy guidance": "ফিজিওথেরাপি পরামর্শ",
  "Childhood asthma": "শিশুর হাঁপানি",
  "Menopause care": "মেনোপজ সেবা",
  "Knee & hip pain": "হাঁটু ও কোমরের ব্যথা",
  "Stroke follow-up": "স্ট্রোক ফলো-আপ",
  "Nerve conduction study": "নার্ভ কন্ডাকশন পরীক্ষা",
  "Sinus treatment": "সাইনাসের চিকিৎসা",
  "Tonsil problems": "টনসিলের সমস্যা",
  "Gastric & acidity": "গ্যাস্ট্রিক ও অ্যাসিডিটি",
  "Vision testing": "দৃষ্টি পরীক্ষা",
  "Diabetic eye care": "ডায়াবেটিসজনিত চোখের চিকিৎসা",
};

const digits = ["০", "১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯"];

function toBanglaDigits(value: number) {
  return String(value).replace(/\d/g, (digit) => digits[Number(digit)]);
}

function translate(map: Record<string, string>, value: string) {
  return map[value.trim()] ?? value;
}

export type BanglaSource = Pick<
  Doctor,
  "title" | "firstName" | "lastName" | "specialties" | "yearsOfExperience" | "services"
>;

export function generateBanglaProfile(source: BanglaSource): DoctorLocalized {
  const fullName = [
    translate(titles, source.title),
    translate(names, source.firstName),
    translate(names, source.lastName),
  ]
    .filter(Boolean)
    .join(" ");
  const specialty = source.specialties.map((item) => translate(specialties, item)).join(" ও ");
  const headline = source.specialties.length === 1 ? headlines[source.specialties[0]] : undefined;

  return {
    fullName,
    headline: headline ?? `${specialty} বিশেষজ্ঞ`,
    bio: `${fullName} একজন ${specialty} বিশেষজ্ঞ, যাঁর ${toBanglaDigits(source.yearsOfExperience)} বছরের ক্লিনিক্যাল অভিজ্ঞতা রয়েছে। তিনি প্রমাণভিত্তিক আধুনিক চিকিৎসার সঙ্গে ধৈর্যশীল ও মনোযোগী পরামর্শ দেন এবং প্রতিটি রোগ নির্ণয় ও চিকিৎসা পদ্ধতি সহজ ভাষায় বুঝিয়ে বলেন, যাতে রোগীরা আত্মবিশ্বাসের সঙ্গে নিজের স্বাস্থ্য নিয়ে সিদ্ধান্ত নিতে পারেন।`,
    services: source.services.map((service) => translate(services, service)),
    faqs: [],
  };
}
