import { useIsFocused } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';

import { errorMessage } from '@/api';
import { useSession } from '@/session';

export type ApiSource = { isReady: boolean; error: string | null; reload: () => Promise<void> };

type Answer<Result> = { order: number; data: Result | null; error: string | null };

let requestCount = 0;

/** Keeps the newest answer. A failed request keeps the data that is already shown. */
function newest<Result>(shown: Answer<Result>, answer: Answer<Result>): Answer<Result> {
  return answer.order < shown.order ? shown : { ...answer, data: answer.data ?? shown.data };
}

/** Loads a record from the server each time its screen is opened. */
export function useApi<Result>(path: string): ApiSource & { data: Result | null } {
  const { request } = useSession();
  /** useFocusEffect can miss the first focus right after a second login, which leaves the screen empty. */
  const isFocused = useIsFocused();
  const [shown, setShown] = useState<Answer<Result>>({ order: 0, data: null, error: null });

  const load = useCallback(async (): Promise<Answer<Result>> => {
    const order = ++requestCount;

    try {
      return { order, data: await request<Result>(path), error: null };
    } catch (failure) {
      return { order, data: null, error: errorMessage(failure) };
    }
  }, [path, request]);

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
  }, [isFocused, load]);

  return { data: shown.data, isReady: shown.data !== null, error: shown.error, reload };
}
