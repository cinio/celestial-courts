import { MAX_SLOTS } from './config';
import type { CourtAvailability, Slot } from './types';

/** Contiguous slots on one court; start and end are inclusive slot indexes. */
export interface SlotSelection {
  courtId: number;
  start: number;
  end: number;
}

/**
 * Tapping a free slot starts a new selection, or extends the current one
 * when it is right before or after it (up to MAX_SLOTS). Tapping inside
 * the selection shrinks it to that slot; tapping a lone selected slot clears it.
 */
export function nextSelection(current: SlotSelection | null, courtId: number, index: number, slots: Slot[]): SlotSelection | null {
  if (!slots[index]?.available) return current;

  if (!current || current.courtId !== courtId) return { courtId, start: index, end: index };

  const size = current.end - current.start + 1;

  if (index >= current.start && index <= current.end) {
    return size === 1 ? null : { courtId, start: index, end: index };
  }

  if (index === current.end + 1 && size < MAX_SLOTS) return { ...current, end: index };
  if (index === current.start - 1 && size < MAX_SLOTS) return { ...current, start: index };

  return { courtId, start: index, end: index };
}

export function selectedSlots(courts: CourtAvailability[], selection: SlotSelection | null): { court: CourtAvailability; slots: Slot[] } | null {
  const court = selection && courts.find((c) => c.id === selection.courtId);

  if (!selection || !court) return null;

  const slots = court.slots.slice(selection.start, selection.end + 1);

  // The selection is stale if availability changed underneath it.
  return slots.length && slots.every((slot) => slot.available) ? { court, slots } : null;
}

export function slotsTotal(slots: Slot[]): number {
  return slots.reduce((sum, slot) => sum + Number(slot.price ?? 0), 0);
}
