/** Width of a share/progress bar: the server percentage, kept within the bar. */
export function barWidth(percentage: number | null): number {
    return Math.min(Math.max(percentage ?? 0, 0), 100);
}

/** How many items a dashboard card shows before "see all". */
export const DASHBOARD_LIMITS = {
    budgets: 6,
    goals: 3,
} as const;
