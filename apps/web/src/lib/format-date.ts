export function formatDeDate(value: string | null | undefined): string {
  if (!value) {
    return "—";
  }

  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);

  if (match) {
    return `${match[3]}.${match[2]}.${match[1]}`;
  }

  return value;
}
