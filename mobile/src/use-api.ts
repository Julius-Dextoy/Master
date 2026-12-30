import { useIsFocused } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';

import { errorMessage } from '@/api';
import { usePendingPayments } from '@/pending-payments';
import { useSession } from '@/session';

export type ApiSource = {
  isReady: boolean;
  error: string | null;
  /** When the shown copy was saved on the phone, or null when it came from the server. */
  savedAt: string | null;
  reload: () => Promise<void>;
};

type Answer<Result> = { order: number; data: Result | null; savedAt: string | null; error: string | null };

let requestCount = 0;

/** Keeps the newest answer. A failed request keeps the data that is already shown. */
function newest<Result>(shown: Answer<Result>, answer: Answer<Result>): Answer<Result> {
  if (answer.order < shown.order) {
    return shown;
  }

  return answer.data === null ? { ...answer, data: shown.data, savedAt: shown.savedAt } : answer;
}

/** Loads a record from the server each time its screen is opened. */
export function useApi<Result>(path: string): ApiSource & { data: Result | null } {
  const { load: loadRecord } = useSession();
  /** Loads the record again after a waiting payment was sent. */
  const { sentCount } = usePendingPayments();
  /** useFocusEffect can miss the first focus right after a second login, which leaves the screen empty. */
  const isFocused = useIsFocused();
  const [shown, setShown] = useState<Answer<Result>>({
    order: 0,
    data: null,
    savedAt: null,
    error: null,
  });

  const load = useCallback(async (): Promise<Answer<Result>> => {
    const order = ++requestCount;

    try {
      return { order, ...(await loadRecord<Result>(path)), error: null };
    } catch (failure) {
      return { order, data: null, savedAt: null, error: errorMessage(failure) };
    }
  }, [path, loadRecord]);

  const reload = useCallback(async () => {
    const answer = await load();
    setShown((current) => newest(current, answer));
  }, [load]);

  useEffect(() => {
    if (!isFocused) {
      return;
    }

    let isActive = true;

    load().then((answer) => {
      if (isActive) {
        setShown((current) => newest(current, answer));
      }
    });

    return () => {
      isActive = false;
    };
  }, [isFocused, load, sentCount]);

  return { data: shown.data, isReady: shown.data !== null, error: shown.error, savedAt: shown.savedAt, reload };
}
