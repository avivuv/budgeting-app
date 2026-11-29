import { describe, expect, it } from 'vite-plus/test';
import { defaultPasskeyName } from './passkey-name';

describe('defaultPasskeyName', () => {
    it('names the browser and the device', () => {
        expect(
            defaultPasskeyName(
                'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36',
            ),
        ).toBe('Chrome di Android');
        expect(
            defaultPasskeyName(
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0',
            ),
        ).toBe('Edge di Windows');
        expect(
            defaultPasskeyName(
                'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1',
            ),
        ).toBe('Safari di iPhone');
    });

    it('leaves the name empty for an unknown browser', () => {
        expect(defaultPasskeyName('curl/8.0')).toBe('');
    });
});
