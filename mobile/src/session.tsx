import { createContext, type PropsWithChildren, use, useCallback, useEffect, useMemo, useRef, useState } from 'react';

import { ApiError, callApi, isLost, type LoginResult, type Role } from '@/api';
import { MessageLayer } from '@/components/dialog';
import { clearAnswers, readAnswer, saveAnswer } from '@/saved-answers';
import { readStored, writeStored } from '@/storage';

export type { Role };

type Account = { token: string; role: Role; userId: number };
type RequestOptions = { method?: 'POST' | 'PUT'; body?: Record<string, unknown> };

type Session = {
  /** True until the saved login is read from the phone. */
  isLoading: boolean;
  role: Role | null;
  userId: number | null;
  signIn: (username: string, password: string) => Promise<void>;
  signOut: () => void;
  /** Calls the server as the logged-in user. */
  request: <Result>(path: string, options?: RequestOptions) => Promise<Result>;
  /** Loads a record, or the copy saved on the phone when the server cannot be reached. */
  load: <Result>(path: string) => Promise<{ data: Result; savedAt: string | null }>;
  /** Shows a short message with an OK button. Close any open Dialog first. */
  notify: (message: string) => void;
};

const STORAGE_KEY = 'lian-keona-session';
const SessionContext = createContext<Session | null>(null);

function parseAccount(value: string | null): Account | null {
  try {
    const account = JSON.parse(value ?? 'null');

    return account?.token && account.userId && ['collector', 'borrower'].includes(account.role) ? account : null;
  } catch {
    return null;
  }
}

export function useSession(): Session {
  const session = use(SessionContext);

  if (!session) {
    throw new Error('useSession must be used inside SessionProvider.');
  }

  return session;
}

export function SessionProvider({ children }: PropsWithChildren) {
  const [isLoading, setIsLoading] = useState(true);
  const [account, setAccount] = useState<Account | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  /** Lets a late answer for an earlier login be ignored. */
  const currentToken = useRef<string | null>(null);

  useEffect(() => {
    readStored(STORAGE_KEY).then((value) => {
      const saved = parseAccount(value);
      currentToken.current = saved?.token ?? null;
      setAccount(saved);
      setIsLoading(false);
    });
  }, []);

  const save = useCallback((next: Account | null) => {
    currentToken.current = next?.token ?? null;
    setAccount(next);
    writeStored(STORAGE_KEY, next && JSON.stringify(next));

    if (!next) {
      clearAnswers();
    }
  }, []);

  const signIn = useCallback(
    async (username: string, password: string) => {
      const { token, user } = await callApi<LoginResult>('/login', { method: 'POST', body: { username, password } });
      save({ token, role: user.type, userId: user.id });
    },
    [save],
  );

  const signOut = useCallback(() => {
    if (account) {
      callApi('/logout', { method: 'POST', token: account.token }).catch(() => undefined);
    }

    save(null);
  }, [account, save]);

  const request = useCallback(
    async <Result,>(path: string, options: RequestOptions = {}) => {
      try {
        return await callApi<Result>(path, { ...options, token: account?.token });
      } catch (error) {
        const isCurrent = account !== null && account.token === currentToken.current;

        if (error instanceof ApiError && error.status === 401 && isCurrent) {
          save(null);
          setMessage('Your session has ended. Please log in again.');
        }

        throw error;
      }
    },
    [account, save],
  );

  const load = useCallback(
    async <Result,>(path: string) => {
      const isCurrent = () => account !== null && account.token === currentToken.current;

      try {
        const data = await request<Result>(path);

        if (account && isCurrent()) {
          saveAnswer(account.userId, path, data);
        }

        return { data, savedAt: null };
      } catch (error) {
        const saved = account && isCurrent() && isLost(error) ? await readAnswer<Result>(account.userId, path) : null;

        if (saved) {
          return saved;
        }

        throw error;
      }
    },
    [account, request],
  );

  const session = useMemo<Session>(
    () => ({
      isLoading,
      role: account?.role ?? null,
      userId: account?.userId ?? null,
      signIn,
      signOut,
      request,
      load,
      notify: setMessage,
    }),
    [isLoading, account, signIn, signOut, request, load],
  );

  return (
    <SessionContext value={session}>
      {children}
      {message ? <MessageLayer message={message} onClose={() => setMessage(null)} /> : null}
    </SessionContext>
  );
}
