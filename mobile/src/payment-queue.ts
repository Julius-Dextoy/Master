import { ApiError } from '@/api';
import { readStoredStrictly, toStoredJson, writeStored } from '@/storage';

export type PendingPayment = {
  /** The submission key, which keeps the server from recording the payment twice. */
  id: string;
  loanId: number;
  borrower: string;
  amount: string;
  date: string;
  /** Why the server refused the payment, or null while it waits for a connection. */
  problem: string | null;
};

export type QueueState = { payments: readonly PendingPayment[]; sentCount: number };

/** Payments of one collector that the server has not confirmed yet (SRS 3.5.2). They stay on the phone after a logout. */
export class PaymentQueue {
  private state: QueueState = { payments: [], sentCount: 0 };
  private listeners = new Set<() => void>();
  private loading: Promise<void> | null = null;
  private sending: Promise<void> | null = null;

  constructor(private readonly storageKey: string) {}

  getState = () => this.state;

  subscribe = (listener: () => void) => {
    this.listeners.add(listener);

    return () => {
      this.listeners.delete(listener);
    };
  };

  /** Fails when the phone cannot read the saved payments, so they are never overwritten by an empty list. */
  load(): Promise<void> {
    this.loading ??= readStoredStrictly(this.storageKey)
      .then((value) => this.change({ payments: JSON.parse(value ?? '[]') }))
      .catch((error) => {
        this.loading = null;
        throw error;
      });

    return this.loading;
  }

  /** Tells whether the payment is safely saved on the phone. */
  async add(payment: PendingPayment): Promise<boolean> {
    try {
      await this.load();
    } catch {
      return false;
    }

    this.change({ payments: [...this.state.payments.filter(({ id }) => id !== payment.id), payment] });

    if (await this.save()) {
      return true;
    }

    this.change({ payments: this.state.payments.filter(({ id }) => id !== payment.id) });

    return false;
  }

  async remove(id: string): Promise<void> {
    this.change({ payments: this.state.payments.filter((payment) => payment.id !== id) });
    await this.save();
  }

  async retry(id: string): Promise<void> {
    await this.setProblem(id, null);
  }

  /** Sends the waiting payments in order and stops when the connection is lost again. */
  send(post: (payment: PendingPayment) => Promise<unknown>): Promise<void> {
    this.sending ??= this.sendAll(post).finally(() => {
      this.sending = null;
    });

    return this.sending;
  }

  private async sendAll(post: (payment: PendingPayment) => Promise<unknown>): Promise<void> {
    try {
      await this.load();
    } catch {
      return;
    }

    for (const payment of this.state.payments.filter(({ problem }) => problem === null)) {
      try {
        await post(payment);
      } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
          await this.setProblem(payment.id, error.message);
          continue;
        }

        return;
      }

      await this.remove(payment.id);
      this.change({ sentCount: this.state.sentCount + 1 });
    }
  }

  private async setProblem(id: string, problem: string | null): Promise<void> {
    this.change({ payments: this.state.payments.map((payment) => (payment.id === id ? { ...payment, problem } : payment)) });
    await this.save();
  }

  private save = () =>
    writeStored(this.storageKey, this.state.payments.length > 0 ? toStoredJson(this.state.payments) : null);

  private change(next: Partial<QueueState>): void {
    this.state = { ...this.state, ...next };
    this.listeners.forEach((listener) => listener());
  }
}

const queues = new Map<number, PaymentQueue>();

/** One queue per user, so a login during a send continues with the same list. */
export function queueOf(userId: number): PaymentQueue {
  const queue = queues.get(userId) ?? new PaymentQueue(`lian-keona-payments-${userId}`);
  queues.set(userId, queue);

  return queue;
}
