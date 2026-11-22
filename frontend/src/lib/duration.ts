/** Contact time is stored as whole minutes; forms edit it as hours. */
export const hoursToMinutes = (hours: number) => Math.round(hours * 60)

export const minutesToHours = (minutes: number) => Math.round((minutes / 60) * 100) / 100

/** 90 → "1h 30m", 180 → "3h", 45 → "45m", 0 → "0h". */
export function formatMinutes(minutes: number) {
  const hours = Math.floor(minutes / 60)
  const rest = minutes % 60
  if (hours && rest) return `${hours}h ${rest}m`
  if (rest) return `${rest}m`
  return `${hours}h`
}
