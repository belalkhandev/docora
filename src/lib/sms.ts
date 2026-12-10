const GSM = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
const GSM_EXTENDED = "^{}\\[~]|€\f";

export function isUnicodeSms(body: string) {
  for (const char of body) {
    if (!GSM.includes(char) && !GSM_EXTENDED.includes(char)) return true;
  }
  return false;
}

export function smsLength(body: string) {
  if (isUnicodeSms(body)) return body.length;

  let length = 0;
  for (const char of body) length += GSM_EXTENDED.includes(char) ? 2 : 1;
  return length;
}

export function smsSegments(body: string) {
  if (body === "") return 0;

  const length = smsLength(body);
  const [single, part] = isUnicodeSms(body) ? [70, 67] : [160, 153];
  return length <= single ? 1 : Math.ceil(length / part);
}

export function smsCost(body: string, rate: number) {
  return Math.round(smsSegments(body) * rate * 100) / 100;
}

export function fillSms(body: string, variables: Record<string, string>) {
  return Object.entries(variables)
    .reduce((text, [key, value]) => text.split(`{${key}}`).join(value), body)
    .replace(/ {2,}/g, " ")
    .trim();
}

export function formatTaka(amount: number) {
  return `৳${new Intl.NumberFormat("en", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount)}`;
}

export function formatSmsTime(iso: string) {
  return new Intl.DateTimeFormat("en", {
    day: "numeric",
    month: "short",
    hour: "numeric",
    minute: "2-digit",
  }).format(new Date(iso));
}

export const smsTypeLabel: Record<string, string> = {
  masking: "Masking",
  non_masking: "Non-masking",
};

export const smsKindLabel: Record<string, string> = {
  received: "Request received",
  confirmed: "Confirmed",
  rescheduled: "Rescheduled",
  cancelled: "Cancelled",
  reminder: "Appointment reminder",
  prescription: "Prescription ready",
  follow_up: "Follow-up reminder",
  custom: "Direct message",
  invitation: "Invitation",
  verification: "Verification",
};

export function normalizeSmsNumber(input: string) {
  let digits = input.replace(/\D+/g, "");
  if (digits.length === 13 && digits.startsWith("880")) digits = `0${digits.slice(3)}`;
  else if (digits.length === 10 && digits.startsWith("1")) digits = `0${digits}`;
  return /^01[3-9]\d{8}$/.test(digits) ? digits : null;
}

export function parseSmsNumbers(text: string) {
  const valid = new Set<string>();
  const invalid: string[] = [];
  let duplicates = 0;

  for (const token of text.split(/[\s,;]+/)) {
    if (!/\d/.test(token)) continue;
    const number = normalizeSmsNumber(token);
    if (number === null) invalid.push(token);
    else if (valid.has(number)) duplicates += 1;
    else valid.add(number);
  }

  return { valid: [...valid], invalid, duplicates };
}
