/** Returns an id like `prefix-3` that is not yet in `existing`. */
export function makeId(prefix: string, existing: string[]): string {
  let counter = existing.length + 1
  let candidate = `${prefix}-${counter}`
  while (existing.includes(candidate)) {
    counter += 1
    candidate = `${prefix}-${counter}`
  }
  return candidate
}

/** Lowercases and converts free text into a hyphenated id. */
export function slugifyId(value: string): string {
  return value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}
