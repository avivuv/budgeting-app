import type { Component } from 'vue';
import {
    Banknote,
    CreditCard,
    Landmark,
    Smartphone,
    Wallet as WalletIcon,
} from '@lucide/vue';
import type { Wallet } from './api';

/** Icon per wallet type (docs/14 §4); the API only carries the type code. */
export const WALLET_ICONS: Record<Wallet['type'], Component> = {
    cash: Banknote,
    bank: Landmark,
    ewallet: Smartphone,
    credit_card: CreditCard,
    other: WalletIcon,
};

/** Text of the delete confirmation, with the wallet name. */
export function deleteConfirmText(name: string): string {
    return `Hapus dompet "${name}"? Dompet yang sudah punya transaksi tidak bisa dihapus.`;
}
