import { readStored, toStoredJson, writeStored } from '@/storage';

/** The screens that can still be viewed without a connection (SRS 2.4 and 3.5.2). */
const SAVED_PATHS = [
  '/home',
  '/collector/loans',
  '/collector/remittances',
  '/borrower/loans',
  '/transactions?page=1',
  '/notifications',
  '/profile',
];

export type SavedAnswer<Result> = { data: Result; savedAt: string };

const keyOf = (path: string) => `lian-keona-saved${path.replace(/\W+/g, '-')}`;

export async function saveAnswer(userId: number, path: string, data: unknown): Promise<void> {
  if (SAVED_PATHS.includes(path)) {
    await writeStored(keyOf(path), toStoredJson({ userId, data, savedAt: new Date().toISOString() }));
  }
}

/** Returns only what was saved for the same user. */
export async function readAnswer<Result>(userId: number, path: string): Promise<SavedAnswer<Result> | null> {
  if (!SAVED_PATHS.includes(path)) {
    return null;
  }

  try {
    const saved = JSON.parse((await readStored(keyOf(path))) ?? 'null');

    return saved?.userId === userId ? { data: saved.data, savedAt: saved.savedAt } : null;
  } catch {
    return null;
  }
}

export function clearAnswers(): void {
  SAVED_PATHS.forEach((path) => writeStored(keyOf(path), null));
}
