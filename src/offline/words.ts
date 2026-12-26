/** What the server would say, for answers given without it: English, Bangla. */
const words: Record<string, [string, string]> = {
  name_needed: ["Write the name.", "নাম লিখুন।"],
  too_long: ["This is too long.", "লেখাটি বেশি বড়।"],
  gender_needed: ["Choose the gender.", "লিঙ্গ বাছুন।"],
  phone_wrong: ["Write a valid phone number.", "সঠিক ফোন নম্বর লিখুন।"],
  birth_future: ["The date of birth cannot be in the future.", "জন্ম তারিখ ভবিষ্যতের হতে পারে না।"],
  height_wrong: ["Write a height between 30 and 272 cm.", "৩০ থেকে ২৭২ সেমির মধ্যে উচ্চতা লিখুন।"],
  email_wrong: ["Write a valid email.", "সঠিক ইমেইল লিখুন।"],
  vitals_bp: ["Write the blood pressure like 120/80.", "রক্তচাপ ১২০/৮০ এভাবে লিখুন।"],
  vital_range: ["{name} must be between {low} and {high}.", "{name} {low} থেকে {high}-এর মধ্যে হতে হবে।"],
  vitals_empty: ["Write at least one value.", "অন্তত একটি মান লিখুন।"],
  pulse: ["Pulse", "পালস"],
  temperature: ["Temperature", "তাপমাত্রা"],
  spo2: ["SpO₂", "SpO₂"],
  rr: ["Breathing rate", "শ্বাসের হার"],
  weight: ["Weight", "ওজন"],
  height: ["Height", "উচ্চতা"],
  rbs: ["RBS (mmol/L)", "RBS (mmol/L)"],
  chamber_inactive: ["This chamber is not taking bookings.", "এই চেম্বারে এখন বুকিং নেওয়া হচ্ছে না।"],
  past_date: ["Choose today or a later day.", "আজ বা পরের কোনো দিন বাছুন।"],
  session_gone: ["This session is not available.", "এই সেশনটি নেই।"],
  already_booked: ["This phone number already has a booking for that day.", "এই ফোন নম্বরে ওই দিনের বুকিং আগেই আছে।"],
  cannot_call: ["This patient cannot be called now.", "এই রোগীকে এখন ডাকা যাবে না।"],
  which_chamber: ["Which chamber?", "কোন চেম্বার?"],
  rx_locked: ["This prescription can no longer be changed.", "প্রেসক্রিপশনটি আর বদলানো যাবে না।"],
  rx_locked_day: [
    "The day is over, so this prescription can no longer be changed. Amend it instead.",
    "দিন শেষ, তাই প্রেসক্রিপশনটি আর বদলানো যাবে না। সংশোধন করুন।",
  ],
  rx_conflict: ["This prescription was changed on another device.", "প্রেসক্রিপশনটি অন্য ডিভাইসে বদলানো হয়েছে।"],
  only_draft_submit: ["Only a draft can be sent to the doctor.", "শুধু খসড়া ডাক্তারকে পাঠানো যায়।"],
  rx_empty: ["Write something before saving.", "সেভ করার আগে কিছু লিখুন।"],
  only_saved_follow_up: ["Only a final prescription can have a follow-up.", "শুধু চূড়ান্ত প্রেসক্রিপশনের ফলো-আপ করা যায়।"],
  empty_dose: ["Write a dose first.", "আগে ডোজ লিখুন।"],
  allergy_alert: [
    "The patient is allergic to {allergy}. {drug} may not be safe.",
    "রোগীর {allergy}-এ অ্যালার্জি আছে। {drug} নিরাপদ নাও হতে পারে।",
  ],
  no_access_clinic: ["Your organization has not given you access to this.", "আপনার প্রতিষ্ঠান আপনাকে এটির অনুমতি দেয়নি।"],
  other_desk_books: [
    "Without internet, only the computer of {name} gives serials, so two patients never get the same one.",
    "ইন্টারনেট না থাকলে শুধু {name}-এর কম্পিউটার সিরিয়াল দেয়, যাতে দুজন রোগী একই সিরিয়াল না পান।",
  ],
  no_desk_books: [
    "No computer of your organization may take appointments without internet. It can be turned on under Devices.",
    "ইন্টারনেট ছাড়া অ্যাপয়েন্টমেন্ট নেওয়ার জন্য কোনো কম্পিউটার ঠিক করা নেই। Devices পাতা থেকে চালু করা যায়।",
  ],
  items_needed: ["Add at least one item.", "অন্তত একটি আইটেম যোগ করুন।"],
  item_wrong: ["Check the name, quantity and price of each item.", "প্রতিটি আইটেমের নাম, সংখ্যা ও দাম দেখে নিন।"],
  test_gone: ["This test is not in your list any more.", "এই টেস্টটি আপনার তালিকায় আর নেই।"],
  cash_only: ["Without internet, only cash can be taken.", "ইন্টারনেট না থাকলে শুধু নগদ টাকা নেওয়া যায়।"],
  no_discount: ["You are not allowed to give a discount.", "আপনার ছাড় দেওয়ার অনুমতি নেই।"],
  discount_wrong: ["The discount is more than the bill.", "ছাড় বিলের চেয়ে বেশি।"],
  paid_wrong: ["Only {due} taka is still due.", "বাকি আছে মাত্র {due} টাকা।"],
  fee_billed: ["The doctor's fee of this appointment is already on bill {number}.", "এই অ্যাপয়েন্টমেন্টের ডাক্তারের ফি {number} নম্বর বিলে আছে।"],
  no_access: ["The doctor has not given you access to this.", "ডাক্তার আপনাকে এটি দেখার অনুমতি দেননি।"],
  needs_connection: [
    "Connect to the internet once to continue. This computer was offline too long, or its clock is wrong.",
    "চালিয়ে যেতে একবার ইন্টারনেটে যুক্ত হোন। কম্পিউটারটি অনেক দিন অফলাইনে ছিল, অথবা এর ঘড়ির সময় ভুল।",
  ],
  needs_internet: ["This needs the internet. Connect and try again.", "এটির জন্য ইন্টারনেট লাগবে। যুক্ত হয়ে আবার চেষ্টা করুন।"],
  not_sent_yet: [
    "This is not on the server yet. Connect to the internet and try again.",
    "এটি এখনো সার্ভারে যায়নি। ইন্টারনেটে যুক্ত হয়ে আবার চেষ্টা করুন।",
  ],
  storage_full: ["Could not save on this computer. Its storage may be full.", "কম্পিউটারে সেভ হয়নি। জায়গা শেষ হয়ে থাকতে পারে।"],
};

export type Language = "en" | "bn";

export function say(key: string, language: Language, values: Record<string, string | number> = {}): string {
  const text = words[key]?.[language === "bn" ? 1 : 0] ?? key;
  return Object.entries(values).reduce((line, [name, value]) => line.replaceAll(`{${name}}`, String(value)), text);
}
