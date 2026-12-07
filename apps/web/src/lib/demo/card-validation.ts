/**
 * Client-side validation for the demo payment form.
 *
 * Card data entered in the demo form never leaves the browser: these helpers
 * only check the format locally. Nothing here stores or transmits anything.
 */

export type DemoCardInput = {
  holder: string;
  number: string;
  expiry: string;
  cvc: string;
};

export type DemoCardErrors = Partial<Record<keyof DemoCardInput, string>>;

export const EMPTY_DEMO_CARD: DemoCardInput = { holder: "", number: "", expiry: "", cvc: "" };

export function digitsOnly(value: string): string {
  return value.replace(/\D+/g, "");
}

/** Luhn (mod 10) checksum. */
export function isLuhnValid(value: string): boolean {
  const digits = digitsOnly(value);

  if (digits.length < 12 || digits.length > 19) {
    return false;
  }

  let sum = 0;
  let double = false;

  for (let i = digits.length - 1; i >= 0; i -= 1) {
    let digit = Number(digits[i]);

    if (double) {
      digit *= 2;
      if (digit > 9) {
        digit -= 9;
      }
    }

    sum += digit;
    double = !double;
  }

  return sum % 10 === 0;
}

/** "4242424242424242" → "4242 4242 4242 4242" (max. 19 digits). */
export function formatCardNumber(value: string): string {
  return digitsOnly(value)
    .slice(0, 19)
    .replace(/(\d{4})(?=\d)/g, "$1 ");
}

/** "1230" → "12/30". */
export function formatExpiry(value: string): string {
  const digits = digitsOnly(value).slice(0, 4);

  return digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits;
}

/** True when MM/YY is a real month that has not ended yet. */
export function isExpiryInFuture(value: string, now: Date = new Date()): boolean {
  const match = /^(\d{2})\s*\/\s*(\d{2})$/.exec(value.trim());

  if (!match) {
    return false;
  }

  const month = Number(match[1]);
  const year = 2000 + Number(match[2]);

  if (month < 1 || month > 12) {
    return false;
  }

  // A card is valid through the last day of its expiry month.
  const firstOfNextMonth = new Date(year, month, 1);

  return firstOfNextMonth.getTime() > now.getTime();
}

export function validateDemoCard(input: DemoCardInput, now: Date = new Date()): DemoCardErrors {
  const errors: DemoCardErrors = {};

  if (input.holder.trim().length < 2) {
    errors.holder = "Bitte den Namen des Karteninhabers eingeben.";
  }

  const digits = digitsOnly(input.number);

  if (digits.length === 0) {
    errors.number = "Bitte eine Kartennummer eingeben.";
  } else if (!/^[\d ]+$/.test(input.number) || digits.length < 12 || digits.length > 19) {
    errors.number = "Die Kartennummer hat ein ungültiges Format.";
  } else if (!isLuhnValid(digits)) {
    errors.number = "Die Kartennummer ist ungültig (Prüfziffer).";
  }

  if (!/^\d{2}\s*\/\s*\d{2}$/.test(input.expiry.trim())) {
    errors.expiry = "Bitte im Format MM/JJ eingeben.";
  } else if (!isExpiryInFuture(input.expiry, now)) {
    errors.expiry = "Die Karte ist abgelaufen oder das Datum ist ungültig.";
  }

  if (!/^\d{3,4}$/.test(input.cvc.trim())) {
    errors.cvc = "Die Prüfnummer hat 3 oder 4 Ziffern.";
  }

  return errors;
}

export function hasErrors(errors: DemoCardErrors): boolean {
  return Object.keys(errors).length > 0;
}
