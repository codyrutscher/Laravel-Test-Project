export function statusVariant(
    status: string,
): 'default' | 'destructive' | 'secondary' | 'outline' {
    switch (status) {
        case 'published':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'sold_out':
            return 'secondary';
        default:
            return 'outline';
    }
}

export function statusLabel(status: string): string {
    return status.replace('_', ' ');
}
