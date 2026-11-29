import { Passkeys } from '@laravel/passkeys';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { api, ApiError, ensureCsrfCookie, readCookie } from '@/core/api';
import type { Appearance, Envelope, Me, Schemas } from '@/core/api';
import type { operations } from '@/core/api/schema';
import { useSession } from '@/core/stores/session';

/*
 * The signed-in user's own account (docs/api-contracts/settings.md): profile,
 * password, two-factor, passkeys and API tokens. Nothing here depends on the
 * active family.
 */
export type ApiToken = Schemas['ApiTokenResource'];
export type Passkey = Schemas['PasskeyResource'];
type Json<K extends keyof operations, S extends number> =
    operations[K]['responses'] extends Record<
        S,
        { content: { 'application/json': infer T } }
    >
        ? T
        : never;
export type TwoFactorSetup = Json<'v1.me.two-factor.enable', 200>['data'];
export type CreatedToken = Json<'v1.me.tokens.store', 201>;

const TOKENS = ['me-tokens'] as const;
const PASSKEYS = ['me-passkeys'] as const;

export type ProfileInput = {
    name?: string;
    email?: string;
    appearance?: Appearance;
};

/** PATCH /me; the session keeps the answer (it is the new /me). */
export async function updateProfile(input: ProfileInput): Promise<Me> {
    const response = await api.patch<Envelope<Me>>('/me', input);
    useSession().setUser(response.data);

    return response.data;
}

export function changePassword(input: {
    current_password: string;
    password: string;
    password_confirmation: string;
}): Promise<{ message: string }> {
    return api.put('/me/password', input);
}

/** DELETE /me: also ends the web session (BR-I01, BR-I04). */
export async function deleteAccount(password: string): Promise<void> {
    await api.delete('/me', { password });
    useSession().setUser(null);
}

// Two-factor: the flag lives on /me, so every change reloads the session.

export async function startTwoFactor(
    password: string,
): Promise<TwoFactorSetup> {
    const response = await api.post<Envelope<TwoFactorSetup>>(
        '/me/two-factor',
        { password },
    );

    return response.data;
}

export async function confirmTwoFactor(code: string): Promise<void> {
    await api.post('/me/two-factor/confirm', { code });
    await useSession().load();
}

export async function disableTwoFactor(password: string): Promise<void> {
    await api.delete('/me/two-factor', { password });
    await useSession().load();
}

export async function regenerateRecoveryCodes(
    password: string,
): Promise<string[]> {
    const response = await api.post<Envelope<string[]>>(
        '/me/two-factor/recovery-codes',
        { password },
    );

    return response.data;
}

// Passkeys.

export function usePasskeys() {
    return useQuery({
        queryKey: PASSKEYS,
        queryFn: () => api.get<{ data: Passkey[] }>('/me/passkeys'),
        select: (response) => response.data,
    });
}

export function useDeletePasskey() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (input: { id: number; password: string }) =>
            api.delete(`/me/passkeys/${input.id}`, {
                password: input.password,
            }),
        onSuccess: () => queryClient.invalidateQueries({ queryKey: PASSKEYS }),
    });
}

/**
 * A new passkey from this browser. WebAuthn keeps its challenge in the web
 * session, so this goes through the passkeys package endpoints (outside
 * /api/v1, see the contract) after confirming the password there.
 */
export function useRegisterPasskey() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (input: { name: string; password: string }) => {
            await confirmPassword(input.password);
            await Passkeys.register({ name: input.name });
        },
        onSuccess: () => queryClient.invalidateQueries({ queryKey: PASSKEYS }),
    });
}

/** Fortify's "confirm password" step of the web session (POST /user/confirm-password). */
async function confirmPassword(password: string): Promise<void> {
    await ensureCsrfCookie();
    const response = await fetch('/user/confirm-password', {
        method: 'POST',
        credentials: 'include',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': readCookie('XSRF-TOKEN') ?? '',
        },
        body: JSON.stringify({ password }),
    });

    if (!response.ok) {
        throw new ApiError(response.status, {
            message:
                response.status === 422
                    ? 'Password salah.'
                    : 'Passkey belum bisa ditambahkan. Coba lagi.',
        });
    }
}

// API tokens.

export function useTokens() {
    return useQuery({
        queryKey: TOKENS,
        queryFn: () => api.get<{ data: ApiToken[] }>('/me/tokens'),
        select: (response) => response.data,
    });
}

export async function createToken(input: {
    name: string;
    can_write: boolean;
}): Promise<CreatedToken> {
    return api.post('/me/tokens', input);
}

export function useRevokeToken() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (id: number) => api.delete(`/me/tokens/${id}`),
        onSuccess: () => queryClient.invalidateQueries({ queryKey: TOKENS }),
    });
}

export function useTokensRefresh() {
    const queryClient = useQueryClient();

    return () => queryClient.invalidateQueries({ queryKey: TOKENS });
}
