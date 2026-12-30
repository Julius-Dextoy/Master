import { createContext, type PropsWithChildren, use, useCallback, useEffect, useMemo, useSyncExternalStore } from 'react';
import { AppState } from 'react-native';

import { type PaymentQueue, type PendingPayment, queueOf, type QueueState } from '@/payment-queue';
import { useSession } from '@/session';

type PendingPayments = QueueState & Pick<PaymentQueue, 'add' | 'remove' | 'retry'>;

const RETRY_MS = 30_000;
/** Used while nobody is logged in. */
const NO_USER = 0;
const PendingPaymentsContext = createContext<PendingPayments | null>(null);

export function usePendingPayments(): PendingPayments {
  const pending = use(PendingPaymentsContext);

  if (!pending) {
    throw new Error('usePendingPayments must be used inside PendingPaymentsProvider.');
  }

  return pending;
}

/** Keeps trying to send the payments that were recorded without a connection. */
export function PendingPaymentsProvider({ children }: PropsWithChildren) {
  const { role, userId, request } = useSession();
  const queue = queueOf(userId ?? NO_USER);
  const state = useSyncExternalStore(queue.subscribe, queue.getState, queue.getState);
  const isCollector = role === 'collector';
  const hasWaiting = state.payments.some(({ problem }) => problem === null);

  const send = useCallback(
    () =>
      queue.send((payment: PendingPayment) =>
        request('/collector/payments', {
          method: 'POST',
          body: {
            loan_id: payment.loanId,
            amount: payment.amount,
            collected_on: payment.date,
            submission_key: payment.id,
          },
        }),
      ),
    [queue, request],
  );

  useEffect(() => {
    if (isCollector) {
      queue.load().catch(() => undefined);
    }
  }, [isCollector, queue]);

  useEffect(() => {
    if (!isCollector || !hasWaiting) {
      return;
    }

    send();
    const timer = setInterval(send, RETRY_MS);
    const subscription = AppState.addEventListener('change', (status) => {
      if (status === 'active') {
        send();
      }
    });

    return () => {
      clearInterval(timer);
      subscription.remove();
    };
  }, [isCollector, hasWaiting, send]);

  const pending = useMemo<PendingPayments>(
    () => ({
      ...state,
      add: (payment) => queue.add(payment),
      remove: (id) => queue.remove(id),
      retry: (id) => queue.retry(id),
    }),
    [state, queue],
  );

  return <PendingPaymentsContext value={pending}>{children}</PendingPaymentsContext>;
}
