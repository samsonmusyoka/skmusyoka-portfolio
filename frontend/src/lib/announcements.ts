import type { IconName } from '../data/icons'

export type AnnouncementType = 'holiday' | 'maintenance' | 'outage' | 'event' | 'update'
export type AnnouncementTone = 'info' | 'warning' | 'critical'
export type AnnouncementDisplay = 'banner' | 'bar' | 'popup'

export const ANNOUNCEMENT_TYPES: Array<{ value: AnnouncementType; label: string; tone: AnnouncementTone }> = [
  { value: 'holiday', label: 'Public holiday', tone: 'info' },
  { value: 'maintenance', label: 'Maintenance', tone: 'warning' },
  { value: 'outage', label: 'Service interruption', tone: 'critical' },
  { value: 'event', label: 'Special event', tone: 'info' },
  { value: 'update', label: 'Important update', tone: 'info' },
]

export const ANNOUNCEMENT_TONES: Array<{ value: AnnouncementTone; label: string }> = [
  { value: 'info', label: 'Info' },
  { value: 'warning', label: 'Warning' },
  { value: 'critical', label: 'Critical' },
]

export const ANNOUNCEMENT_DISPLAYS: Array<{ value: AnnouncementDisplay; label: string }> = [
  { value: 'banner', label: 'Banner' },
  { value: 'bar', label: 'Notification bar' },
  { value: 'popup', label: 'Popup' },
]

export const ANNOUNCEMENT_DISPLAY_HINT: Record<AnnouncementDisplay, string> = {
  banner: 'Full-width alert at the top of every page, with the title and message.',
  bar: 'Slim single-line strip at the top of every page.',
  popup: 'Modal dialog shown once when a visitor opens the site.',
}

export const ANNOUNCEMENT_TYPE_LABEL: Record<AnnouncementType, string> = {
  holiday: 'Public holiday',
  maintenance: 'Maintenance',
  outage: 'Service interruption',
  event: 'Special event',
  update: 'Important update',
}

export const ANNOUNCEMENT_TONE_LABEL: Record<AnnouncementTone, string> = {
  info: 'Info',
  warning: 'Warning',
  critical: 'Critical',
}

export const ANNOUNCEMENT_DISPLAY_LABEL: Record<AnnouncementDisplay, string> = {
  banner: 'Banner',
  bar: 'Notification bar',
  popup: 'Popup',
}

export const ANNOUNCEMENT_TYPE_ICON: Record<AnnouncementType, IconName> = {
  holiday: 'calendar',
  maintenance: 'clock',
  outage: 'activity',
  event: 'spark',
  update: 'systems',
}

/** localStorage key remembering that a visitor dismissed this version of a notice. */
export function announcementDismissKey(id: number, updatedAt: string): string {
  return `skm-ann-dismissed:${id}:${updatedAt}`
}

export function isAnnouncementType(value: unknown): value is AnnouncementType {
  return typeof value === 'string' && value in ANNOUNCEMENT_TYPE_LABEL
}

export function isAnnouncementTone(value: unknown): value is AnnouncementTone {
  return typeof value === 'string' && value in ANNOUNCEMENT_TONE_LABEL
}

export function isAnnouncementDisplay(value: unknown): value is AnnouncementDisplay {
  return typeof value === 'string' && value in ANNOUNCEMENT_DISPLAY_LABEL
}
