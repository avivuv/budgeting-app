import { createHmac } from 'node:crypto';

/*
 * The 6-digit code an authenticator app shows for a base32 secret
 * (RFC 6238: SHA-1, 30 s), so a spec can turn two-factor on like a person.
 */
export function totp(secret: string, at: number = Date.now()): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const char of secret.replace(/[\s=]/g, '').toUpperCase()) {
        const value = alphabet.indexOf(char);
        if (value < 0) {
            throw new Error(`Not base32: ${char}`);
        }
        bits += value.toString(2).padStart(5, '0');
    }
    const key = Buffer.from(
        (bits.match(/.{8}/g) ?? []).map((byte) => parseInt(byte, 2)),
    );

    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(at / 1000 / 30)));

    const hmac = createHmac('sha1', key).update(counter).digest();
    const offset = (hmac[hmac.length - 1] ?? 0) & 0x0f;
    const code = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;

    return String(code).padStart(6, '0');
}
