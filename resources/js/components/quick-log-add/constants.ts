/** The iOS Shortcut that scans a barcode and opens the confirmation page (docs/mobile-quick-log.md). */
export const SCAN_SHORTCUT_URL = 'shortcuts://run-shortcut?name=releia-livro';

export const READ_STATUS = 'read';

export const SCAN_STATUSES = ['want_to_read', 'reading', READ_STATUS] as const;
