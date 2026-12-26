export const money = (value: string | number) =>
  Number(value)
    .toFixed(2)
    .replace(/\B(?=(\d{3})+(?!\d))/g, ',');

/** Turns 2026-01-09 into 01/09/2026. */
export function shortDate(value: string): string {
  const [year, month, day] = value.split('-');

  return `${month}/${day}/${year}`;
}

/** Returns what is wrong with an amount typed by the user, or null. */
export function amountError(value: string): string | null {
  if (!/^\d+(\.\d{1,2})?$/.test(value.trim()) || Number(value) <= 0) {
    return 'Enter an amount greater than zero, such as 500 or 500.50.';
  }

  return null;
}
