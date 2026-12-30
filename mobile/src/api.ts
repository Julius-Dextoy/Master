import Constants from 'expo-constants';
import { Platform } from 'react-native';

export type Role = 'collector' | 'borrower';
export type LoginResult = { token: string; user: { id: number; type: Role } };
export type Payment = {
  id: string;
  loanId: number;
  loan: string;
  borrower: string;
  date: string;
  amount: string;
  by: string;
  method: string;
  status: string;
};
export type PaymentPage = { data: Payment[]; meta: { current_page: number; last_page: number } };
export type CollectorHome = {
  name: string;
  status: string;
  quota: string;
  collected: string;
  gcashPayments: number;
  loanRequests: { id: number; borrower: string; amount: string }[];
};
export type BorrowerHome = {
  name: string;
  status: string;
  unreadNotifications: number;
  balance: string;
  paid: string;
  nextPayment: { date: string; amount: string } | null;
  termWeeks: number | null;
  lastRequest: { amount: string; status: string; remarks: string | null } | null;
  payments: Payment[];
};
export type AssignedLoan = {
  id: number;
  number: string;
  borrower: string;
  weeklyFee: string;
  balance: string;
  isPaidThisWeek: boolean;
};
export type OwnLoan = {
  id: number;
  number: string;
  amount: string;
  interestRate: string;
  termWeeks: number;
  weeklyFee: string;
  balance: string;
  status: string;
  schedules: { date: string; isPaid: boolean }[];
};
export type Remittances = {
  unremitted: string;
  data: { id: number; date: string; amount: string; status: string; remarks: string | null }[];
};
export type LoanList<Loan> = { data: Loan[]; today: string };
export type AppNotification = { id: string; type: string; time: string; message: string; isUnread: boolean };
export type Profile = {
  userId: number;
  firstname: string;
  middlename: string | null;
  lastname: string;
  contact_no: string;
  email: string | null;
  birthdate: string;
  address: string;
};

const TIMEOUT_MS = 15_000;

/** The address set in .env, or port 8000 of the computer that runs the Expo development server. */
function findApiUrl(): string | null {
  if (process.env.EXPO_PUBLIC_API_URL) {
    return process.env.EXPO_PUBLIC_API_URL.replace(/\/+$/, '');
  }

  const host =
    Platform.OS === 'web' && typeof window !== 'undefined'
      ? window.location.hostname
      : Constants.expoConfig?.hostUri?.split(':')[0];

  return __DEV__ && host ? `http://${host}:8000/api` : null;
}

export class ApiError extends Error {
  constructor(
    message: string,
    /** Zero when the server gave no answer, so the request may or may not have arrived. */
    readonly status: number,
  ) {
    super(message);
  }
}

/** True when the server did not answer properly, so the request may or may not have been saved. */
export const isLost = (error: unknown) => error instanceof ApiError && (error.status === 0 || error.status >= 500);

export const errorMessage = (error: unknown) =>
  error instanceof ApiError ? error.message : 'Something went wrong. Please try again.';

type Options = { method?: 'GET' | 'POST' | 'PUT'; body?: Record<string, unknown>; token?: string | null };

export async function callApi<Result>(path: string, { method = 'GET', body, token }: Options = {}): Promise<Result> {
  const apiUrl = findApiUrl();

  if (!apiUrl) {
    throw new ApiError('The server address is not set. Add EXPO_PUBLIC_API_URL to the .env file of the app.', 0);
  }

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);
  let status = 0;
  let data = null;

  try {
    const response = await fetch(apiUrl + path, {
      method,
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    });
    const text = await response.text();
    status = response.status;
    data = text ? JSON.parse(text) : null;
  } catch {
    throw new ApiError('Cannot reach the server. Check your connection and try again.', 0);
  } finally {
    clearTimeout(timer);
  }

  if (status >= 200 && status < 300) {
    return data as Result;
  }

  if (status === 429) {
    throw new ApiError('Too many attempts. Please wait a minute and try again.', status);
  }

  const errors: string[][] = Object.values(data?.errors ?? {});
  throw new ApiError(errors[0]?.[0] ?? (status < 500 && data?.message ? data.message : 'The server had a problem. Please try again.'), status);
}

/** Identifies one payment form, so sending it again after a lost connection cannot record it twice. */
export function newSubmissionKey(): string {
  return 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, () => Math.floor(Math.random() * 16).toString(16));
}
