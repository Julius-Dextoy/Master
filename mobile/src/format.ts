export const money = (value: string | number) =>
  Number(value)
    .toFixed(2)
    .replace(/\B(?=(\d{3})+(?!\d))/g, ',');

/** Turns 2026-01-09 into 01/09/2026. */
export function shortDate(value: string): string {
  const [year, month, day] = value.split('-');

  return `${month}/${day}/${year}`;
}

/** The date on the phone, as 2026-01-09. */
export function phoneDate(): string {
  const now = new Date();

  return [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((part) => String(part).padStart(2, '0')).join('-');
}

/** Turns a saved moment into 01/09/2026 3:05 PM. */
export function shortDateTime(value: string): string {
  const moment = new Date(value);
  const [month, day, hours, minutes] = [moment.getMonth() + 1, moment.getDate(), moment.getHours(), moment.getMinutes()];
  const pad = (part: number) => String(part).padStart(2, '0');

  return `${pad(month)}/${pad(day)}/${moment.getFullYear()} ${hours % 12 || 12}:${pad(minutes)} ${hours < 12 ? 'AM' : 'PM'}`;
}

/** Returns what is wrong with an amount typed by the user, or null. */
export function amountError(value: string): string | null {
  if (!/^\d+(\.\d{1,2})?$/.test(value.trim()) || Number(value) <= 0) {
    return 'Enter an amount greater than zero, such as 500 or 500.50.';
  }

  return null;
}
