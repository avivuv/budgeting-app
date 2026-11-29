/**
 * A suggested name for a new passkey from the browser and device, e.g.
 * "Chrome di Android", so the list stays recognisable.
 */
export function defaultPasskeyName(userAgent: string): string {
    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(userAgent))?.name;

    const device = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(userAgent))?.name;

    return [browser, device].filter(Boolean).join(' di ');
}
