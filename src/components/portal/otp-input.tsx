import { Fragment, useRef } from "react";

export function OtpInput({ value, onChange, onComplete, invalid, words }: { value: string; onChange: (code: string) => void; onComplete?: (code: string) => void; invalid?: boolean; words: { code_label: string; digit: string } }) {
  const boxes = useRef<(HTMLInputElement | null)[]>([]);
  const digits = Array.from({ length: 6 }, (_, index) => value[index] ?? "");

  const fill = (start: number, raw: string) => {
    const chars = raw.replace(/\D/g, "").slice(0, 6 - start);
    if (chars === "") return;
    const next = digits.slice();
    chars.split("").forEach((char, offset) => (next[start + offset] = char));
    const code = next.join("");
    onChange(code);
    boxes.current[Math.min(start + chars.length, 5)]?.focus();
    if (code.length === 6) onComplete?.(code);
  };

  return (
    <div className="flex w-full items-center justify-center gap-1.5 sm:gap-2" role="group" aria-label={words.code_label} onPaste={(event) => {
      event.preventDefault();
      fill(0, event.clipboardData.getData("text"));
    }}>
      {digits.map((digit, index) => (
        <Fragment key={index}>
          <input
            ref={(element) => {
              boxes.current[index] = element;
            }}
            type="text"
            inputMode="numeric"
            autoComplete={index === 0 ? "one-time-code" : "off"}
            autoFocus={index === 0}
            maxLength={6}
            value={digit}
            aria-label={`${words.digit} ${index + 1}`}
            aria-invalid={invalid}
            onFocus={(event) => event.target.select()}
            onChange={(event) => {
              const text = event.target.value.replace(/\D/g, "");
              if (text === "") {
                const next = digits.slice();
                next[index] = "";
                onChange(next.join(""));
                return;
              }
              fill(index, text);
            }}
            onKeyDown={(event) => {
              if (event.key === "Backspace" && digit === "" && index > 0) {
                event.preventDefault();
                const next = digits.slice();
                next[index - 1] = "";
                onChange(next.join(""));
                boxes.current[index - 1]?.focus();
              } else if (event.key === "ArrowLeft" && index > 0) boxes.current[index - 1]?.focus();
              else if (event.key === "ArrowRight" && index < 5) boxes.current[index + 1]?.focus();
            }}
            className={`h-14 w-0 min-w-0 max-w-12 flex-1 rounded-xl border bg-white text-center text-xl font-bold text-slate-900 focus:outline-none focus:ring-4 focus:ring-[#0A5BD3]/15 ${invalid ? "border-rose-400" : "border-slate-300 focus:border-[#0A5BD3]"}`}
          />
          {index % 2 === 1 && index < 5 ? <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300" aria-hidden /> : null}
        </Fragment>
      ))}
    </div>
  );
}
