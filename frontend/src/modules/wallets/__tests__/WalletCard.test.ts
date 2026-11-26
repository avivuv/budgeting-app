import { describe, expect, it } from 'vite-plus/test';
import { mount } from '@vue/test-utils';
import WalletCard from '../components/WalletCard.vue';
import type { Wallet } from '../api';

/*
 * Display rules of one wallet card (docs/test-cases/wallets.md): the balance
 * is shown as formatted by the server, a negative balance keeps its minus
 * sign (BR-C06) and archived wallets are labelled and take no new entries.
 */
function wallet(overrides: Partial<Wallet> = {}): Wallet {
    return {
        id: 7,
        name: 'Tabungan Agus',
        type: 'bank',
        type_label: 'Bank',
        initial_balance: 1_500_000,
        balance: 1_500_000,
        balance_formatted: 'Rp 1.500.000',
        color: null,
        icon: null,
        is_archived: false,
        ...overrides,
    };
}

describe('WalletCard', () => {
    it('shows the name, type label and formatted balance', () => {
        const wrapper = mount(WalletCard, {
            props: { wallet: wallet(), canManage: true },
        });

        expect(wrapper.text()).toContain('Tabungan Agus');
        expect(wrapper.text()).toContain('Bank');
        expect(wrapper.get('[data-test="wallet-balance-7"]').text()).toBe(
            'Rp 1.500.000',
        );
    });

    it('marks a negative balance with the expense colour', () => {
        const wrapper = mount(WalletCard, {
            props: {
                wallet: wallet({
                    type: 'credit_card',
                    type_label: 'Kartu kredit',
                    balance: -2_000_000,
                    balance_formatted: '-Rp 2.000.000',
                }),
                canManage: true,
            },
        });

        const balance = wrapper.get('[data-test="wallet-balance-7"]');
        expect(balance.text()).toBe('-Rp 2.000.000');
        expect(balance.classes()).toContain('text-expense');
    });

    it('labels an archived wallet and offers to restore it', () => {
        const wrapper = mount(WalletCard, {
            props: {
                wallet: wallet({ is_archived: true }),
                canManage: true,
            },
        });

        expect(wrapper.text()).toContain('Diarsipkan');
        expect(wrapper.get('button').attributes('aria-label')).toBe(
            'Aktifkan dompet Tabungan Agus',
        );
    });

    it('shows no manage action to a member who cannot manage', () => {
        const wrapper = mount(WalletCard, {
            props: { wallet: wallet(), canManage: false },
        });

        expect(wrapper.find('button').exists()).toBe(false);
    });
});
