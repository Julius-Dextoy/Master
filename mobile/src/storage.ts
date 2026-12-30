import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

/** Some phones refuse encrypted values above 2048 bytes, so longer ones are saved in parts. */
const PART_LENGTH = 2000;
const PARTS = /^parts:([ab]):(\d+)$/;

/** Every read and write waits for the one before it, so parts of two writes cannot mix. */
let lastTask: Promise<unknown> = Promise.resolve();

function inOrder<Result>(task: () => Promise<Result>): Promise<Result> {
  const result = lastTask.then(task);
  lastTask = result.catch(() => undefined);

  return result;
}

const partKeys = (key: string, head: string | null): string[] => {
  const [, version, count] = head?.match(PARTS) ?? [];

  return Array.from({ length: Number(count ?? 0) }, (_, index) => `${key}.${version}.${index}`);
};

async function readParts(key: string): Promise<string | null> {
  const head = await SecureStore.getItemAsync(key);

  if (!head || !PARTS.test(head)) {
    return head;
  }

  const parts = await Promise.all(partKeys(key, head).map((part) => SecureStore.getItemAsync(part)));

  if (parts.includes(null)) {
    throw new Error(`A part of ${key} is missing.`);
  }

  return parts.join('');
}

/** The first key changes last, so a write that is cut off leaves the earlier value in place. */
async function writeParts(key: string, value: string | null): Promise<void> {
  const oldHead = await SecureStore.getItemAsync(key);

  if (value === null) {
    await SecureStore.deleteItemAsync(key);
  } else if (value.length <= PART_LENGTH) {
    await SecureStore.setItemAsync(key, value);
  } else {
    const version = oldHead?.match(PARTS)?.[1] === 'a' ? 'b' : 'a';
    const head = `parts:${version}:${Math.ceil(value.length / PART_LENGTH)}`;

    for (const [index, part] of partKeys(key, head).entries()) {
      await SecureStore.setItemAsync(part, value.slice(index * PART_LENGTH, (index + 1) * PART_LENGTH));
    }

    await SecureStore.setItemAsync(key, head);
  }

  // The new value is already saved, so a part that cannot be deleted is only left over.
  await Promise.all(partKeys(key, oldHead).map((part) => SecureStore.deleteItemAsync(part))).catch(() => undefined);
}

/** JSON without accents or symbols, so its length is also its size in bytes. */
export const toStoredJson = (value: unknown) =>
  JSON.stringify(value).replace(/[\u0080-\uffff]/g, (letter) => `\\u${letter.charCodeAt(0).toString(16).padStart(4, '0')}`);

/** Encrypted storage on phones. The web preview has none, so it uses the browser's storage. Fails when it cannot be read. */
export const readStoredStrictly = (key: string): Promise<string | null> =>
  inOrder(async () => (Platform.OS === 'web' ? localStorage.getItem(key) : readParts(key)));

export const readStored = (key: string): Promise<string | null> => readStoredStrictly(key).catch(() => null);

/** Tells whether the value was saved. */
export const writeStored = (key: string, value: string | null): Promise<boolean> =>
  inOrder(async () => {
    if (Platform.OS !== 'web') {
      await writeParts(key, value);
    } else if (value === null) {
      localStorage.removeItem(key);
    } else {
      localStorage.setItem(key, value);
    }

    return true;
  }).catch(() => false);
