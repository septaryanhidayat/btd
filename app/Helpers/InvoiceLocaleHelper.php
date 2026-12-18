<?php

namespace App\Helpers;

use App\Models\Invoice;
use Carbon\Carbon;

class InvoiceLocaleHelper
{
    public const SUPPORTED_LANGUAGES = ['id', 'en'];

    /**
     * Resolve effective display language from an optional query override or invoice record.
     */
    public static function resolveLanguage(?Invoice $invoice = null, ?string $override = null): string
    {
        $candidate = strtolower(trim((string) $override));
        if (in_array($candidate, self::SUPPORTED_LANGUAGES, true)) {
            return $candidate;
        }

        $saved = strtolower(trim((string) ($invoice->language ?? 'id')));
        return in_array($saved, self::SUPPORTED_LANGUAGES, true) ? $saved : 'id';
    }

    /**
     * Format monetary amount according to the invoice display language.
     */
    public static function formatCurrency(float|int|string|null $amount, string $lang = 'id'): string
    {
        $value = (float) ($amount ?? 0);
        if ($lang === 'en') {
            return 'IDR ' . number_format($value, 2, '.', ',');
        }

        return 'Rp ' . number_format($value, 2, ',', '.');
    }

    /**
     * Format a date cleanly for short (print/email) or long (verification page) contexts.
     */
    public static function formatDate(mixed $date, string $lang = 'id', string $style = 'short'): string
    {
        if (empty($date)) {
            return '-';
        }

        try {
            $carbon = $date instanceof \DateTimeInterface
                ? Carbon::instance($date)
                : Carbon::parse((string) $date);

            if ($style === 'long') {
                return $carbon->copy()->locale($lang === 'en' ? 'en' : 'id')->translatedFormat('d F Y');
            }

            return $lang === 'en'
                ? $carbon->copy()->locale('en')->translatedFormat('d M Y')
                : $carbon->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }

    /**
     * Translate stored Indonesian client type options when displaying in English.
     */
    public static function translateClientType(?string $clientType, string $lang = 'id'): string
    {
        $type = trim((string) ($clientType ?: 'Personal'));
        if ($lang !== 'en') {
            return $type;
        }

        return match ($type) {
            'Personal', 'Personal / Perorangan' => 'Personal',
            'Perusahaan / PT / CV', 'Perusahaan / Korporasi' => 'Corporate / Company',
            'Instansi Pemerintah / BUMN' => 'Government / State-Owned',
            'Institusi Pendidikan' => 'Educational Institution',
            default => $type,
        };
    }

    /**
     * Translate common Indonesian payment method names when displaying in English.
     */
    public static function translatePaymentMethod(?string $method, string $lang = 'id'): string
    {
        $value = trim((string) $method);
        if ($value === '') {
            return $lang === 'en' ? 'Bank Transfer' : 'Transfer Bank';
        }

        if ($lang !== 'en') {
            return $value;
        }

        return match (strtolower($value)) {
            'transfer bank' => 'Bank Transfer',
            'transfer bank / qris' => 'Bank Transfer / QRIS',
            'tunai' => 'Cash',
            default => $value,
        };
    }

    /**
     * Return status labels across print, verification, and email views.
     */
    public static function statusMeta(string $status, string $lang = 'id'): array
    {
        $isEn = $lang === 'en';

        return match ($status) {
            'paid' => [
                'ribbon' => 'PAID',
                'verify_pill' => $isEn ? '✓ Paid' : '✓ Lunas (Paid)',
                'email_badge' => $isEn ? 'PAID' : 'LUNAS (PAID)',
                'mail_subject_tag' => $isEn ? 'PAID' : 'LUNAS',
                'qr_tag' => $isEn ? '✓ VALID DOCUMENT' : '✓ DOKUMEN VALID',
            ],
            'partial' => [
                'ribbon' => 'PARTIAL',
                'verify_pill' => $isEn ? '◐ Partially Paid' : '◐ Sebagian (Partial)',
                'email_badge' => $isEn ? 'PARTIAL' : 'SEBAGIAN (PARTIAL)',
                'mail_subject_tag' => $isEn ? 'INVOICE' : 'TAGIHAN',
                'qr_tag' => $isEn ? '● PARTIAL PAYMENT' : '● MENUNGGU BAYAR',
            ],
            'cancelled' => [
                'ribbon' => 'VOID',
                'verify_pill' => $isEn ? '✕ Cancelled (Void)' : '✕ Batal (Void)',
                'email_badge' => $isEn ? 'CANCELLED (VOID)' : 'BATAL (VOID)',
                'mail_subject_tag' => $isEn ? 'VOID' : 'BATAL',
                'qr_tag' => $isEn ? '✕ VOID / CANCELLED' : '✕ DIBATALKAN',
            ],
            default => [
                'ribbon' => 'UNPAID',
                'verify_pill' => $isEn ? '● Unpaid' : '● Belum Lunas (Unpaid)',
                'email_badge' => $isEn ? 'UNPAID' : 'BELUM LUNAS (UNPAID)',
                'mail_subject_tag' => $isEn ? 'INVOICE' : 'TAGIHAN',
                'qr_tag' => $isEn ? '● AWAITING PAYMENT' : '● MENUNGGU BAYAR',
            ],
        };
    }

    /**
     * Return localized copy dictionary for print, verification, and email templates.
     */
    public static function labels(string $lang = 'id'): array
    {
        if ($lang === 'en') {
            return [
                'html_lang' => 'en',
                'back_to_list' => '← Back to Invoice List',
                'back_to_verify' => '← Official Verification',
                'send_email_confirm' => 'Send this invoice to client email :email?',
                'send_email_btn' => '✉️ Send to Client Email',
                'edit_invoice_btn' => '✏️ Edit Invoice',
                'print_btn' => '🖨️ Print / Save PDF',
                'company_country_line' => 'South Sumatra, Indonesia',
                'company_country_bottom' => 'Indonesia',
                'invoice_date' => 'Invoice Date:',
                'due_date' => 'Due Date:',
                'invoiced_to' => 'Invoiced To',
                'col_description' => 'Description',
                'col_total' => 'Total',
                'fallback_item_desc' => 'Application Development Payment',
                'row_paid' => 'Paid',
                'row_remaining' => 'Remaining Payment',
                'row_total' => 'Total',
                'transactions_heading' => 'Transactions',
                'col_tx_date' => 'Transaction Date',
                'col_tx_payment' => 'Payment Method',
                'col_tx_id' => 'Transaction ID',
                'col_tx_amount' => 'Amount',
                'fallback_tx_method' => 'Bank Transfer / QRIS',
                'row_balance' => 'Balance',
                'paid_box_title' => 'PAYMENT COMPLETED (PAID)',
                'paid_box_desc' => 'All payment obligations have been settled in full. This document serves as an official proof of transaction validly issued by',
                'void_box_title' => 'INVOICE CANCELLED (VOID)',
                'void_box_desc' => 'This invoice has been cancelled and is no longer active for payment.',
                'payment_box_title' => 'Payment Instructions / Transfer Channels',
                'payment_box_subtext' => 'Payment can be transferred to any of the following official bank accounts or e-wallets:',
                'ewallet_label' => 'E-Wallet (ShopeePay / DANA / OVO / GoPay)',
                'account_holder_prefix' => 'All bank accounts & e-wallets are under the name of',
                'wa_confirm_label' => 'WhatsApp Confirmation:',
                'doc_legal_note' => 'This document is officially generated by a computerized system and is valid without a wet signature.',
                'qr_title' => 'Digital Document Verification',
                'qr_desc' => 'Scan this QR Code to verify the authenticity of this invoice in our system.',
                'verify_page_title' => 'Invoice Verification',
                'verify_badge' => 'Official Verified Document',
                'verify_issuer' => 'Official Issuer',
                'verify_recipient' => 'Billed To',
                'verify_issue_date' => 'Issue Date',
                'verify_due_date' => 'Due Date',
                'verify_total_amount' => 'Total Amount',
                'verify_remaining_amount' => 'Remaining Balance',
                'verify_paid_desc' => 'Thank you, full payment has been received. This invoice document is a valid proof of transaction from',
                'verify_channel_title' => 'Official Payment & Transfer Channels:',
                'verify_channel_sub' => 'Payment can be transferred to one of the following bank accounts or e-wallets:',
                'copy_btn' => '📋 Copy',
                'copied_btn' => '✓ Copied!',
                'copy_toast_prefix' => 'Account number ',
                'copy_toast_suffix' => ' copied to clipboard!',
                'verify_account_holder_prefix' => 'All under the name of',
                'verify_view_print' => '🖨️ View / Print Official Invoice',
                'verify_wa_btn' => '💬 Confirm via WhatsApp',
                'verify_wa_text' => 'Hello CV. Beranda Teknologi Digital, I would like to confirm Invoice #:number for :client',
                'verify_home_btn' => '🌐 CV. Beranda Teknologi Digital Website',
                'verify_footer' => 'Digital Document Verification System',
                'email_greeting' => 'Dear',
                'email_intro' => 'Please find below the official invoice <strong>#:number</strong> for technology development services issued by CV. Beranda Teknologi Digital.',
                'email_invoice_num' => 'Invoice Number:',
                'email_issue_date' => 'Issue Date:',
                'email_due_date' => 'Due Date:',
                'email_status' => 'Payment Status:',
                'email_total' => 'Total Amount:',
                'email_items_heading' => 'Service Breakdown:',
                'email_paid_desc' => 'Thank you for your full payment. This invoice document serves as an official proof of transaction from',
                'email_wa_confirm' => 'WA Confirmation to',
                'email_cta' => '📄 View / Print Official Invoice Online →',
            ];
        }

        return [
            'html_lang' => 'id',
            'back_to_list' => '← Kembali ke Daftar Invoice',
            'back_to_verify' => '← Cek Status Validasi Resmi',
            'send_email_confirm' => 'Kirimkan invoice ini ke email klien :email?',
            'send_email_btn' => '✉️ Kirim ke Email Klien',
            'edit_invoice_btn' => '✏️ Edit Invoice',
            'print_btn' => '🖨️ Cetak / Simpan PDF',
            'company_country_line' => 'Sumatera Selatan, Indonesia',
            'company_country_bottom' => 'Indonesia',
            'invoice_date' => 'Invoice Date:',
            'due_date' => 'Due Date:',
            'invoiced_to' => 'Invoiced To',
            'col_description' => 'Description',
            'col_total' => 'Total',
            'fallback_item_desc' => 'Pelunasan Pembuatan Aplikasi',
            'row_paid' => 'Paid',
            'row_remaining' => 'Remaining Payment',
            'row_total' => 'Total',
            'transactions_heading' => 'Transactions',
            'col_tx_date' => 'Transaction Date',
            'col_tx_payment' => 'Payment',
            'col_tx_id' => 'Transaction ID',
            'col_tx_amount' => 'Amount',
            'fallback_tx_method' => 'Transfer Bank / QRIS',
            'row_balance' => 'Balance',
            'paid_box_title' => 'TAGIHAN TELAH LUNAS (PAID)',
            'paid_box_desc' => 'Seluruh kewajiban pembayaran telah diselesaikan dengan penuh. Dokumen ini adalah bukti transaksi resmi yang diterbitkan secara sah oleh',
            'void_box_title' => 'INVOICE DIBATALKAN (VOID)',
            'void_box_desc' => 'Dokumen invoice ini telah dibatalkan dan tidak lagi berlaku untuk penagihan.',
            'payment_box_title' => 'Petunjuk Pembayaran / Channel Transfer',
            'payment_box_subtext' => 'Pembayaran dapat ditransfer ke salah satu rekening atau e-wallet resmi berikut:',
            'ewallet_label' => 'E-Wallet (ShopeePay / DANA / OVO / GoPay)',
            'account_holder_prefix' => 'Semua rekening & e-wallet a.n.',
            'wa_confirm_label' => 'Konfirmasi WA:',
            'doc_legal_note' => 'Dokumen ini diterbitkan resmi melalui sistem komputerisasi dan sah tanpa tanda tangan basah.',
            'qr_title' => 'Validasi Dokumen Digital',
            'qr_desc' => 'Scan QR Code untuk verifikasi keabsahan dokumen invoice ini di sistem.',
            'verify_page_title' => 'Verifikasi Invoice',
            'verify_badge' => 'Dokumen Terverifikasi Resmi',
            'verify_issuer' => 'Penerbit Resmi',
            'verify_recipient' => 'Ditujukan Kepada',
            'verify_issue_date' => 'Tanggal Terbit',
            'verify_due_date' => 'Jatuh Tempo',
            'verify_total_amount' => 'Total Tagihan',
            'verify_remaining_amount' => 'Sisa Tagihan',
            'verify_paid_desc' => 'Terima kasih, seluruh pembayaran telah diterima dengan baik. Dokumen invoice ini merupakan bukti transaksi yang sah dari',
            'verify_channel_title' => 'Channel Pembayaran & Transfer Resmi:',
            'verify_channel_sub' => 'Pembayaran dapat ditransfer ke salah satu rekening bank atau e-wallet berikut:',
            'copy_btn' => '📋 Salin',
            'copied_btn' => '✓ Tersalin!',
            'copy_toast_prefix' => 'Nomor ',
            'copy_toast_suffix' => ' berhasil disalin!',
            'verify_account_holder_prefix' => 'Semua a.n.',
            'verify_view_print' => '🖨️ Lihat / Cetak Invoice Asli',
            'verify_wa_btn' => '💬 Konfirmasi via WhatsApp',
            'verify_wa_text' => 'Halo CV. Beranda Teknologi Digital, saya ingin konfirmasi perihal Invoice #:number atas nama :client',
            'verify_home_btn' => '🌐 Beranda CV. Beranda Teknologi Digital',
            'verify_footer' => 'Sistem Verifikasi Dokumen Digital',
            'email_greeting' => 'Yth.',
            'email_intro' => 'Berikut kami sampaikan dokumen invoice resmi <strong>#:number</strong> terkait layanan pengembangan teknologi yang telah diterbitkan oleh CV. Beranda Teknologi Digital.',
            'email_invoice_num' => 'Nomor Invoice:',
            'email_issue_date' => 'Tanggal Terbit:',
            'email_due_date' => 'Jatuh Tempo:',
            'email_status' => 'Status Pembayaran:',
            'email_total' => 'Total Tagihan:',
            'email_items_heading' => 'Rincian Layanan:',
            'email_paid_desc' => 'Terima kasih atas pembayaran penuh yang telah Anda lakukan. Dokumen invoice ini merupakan bukti transaksi yang sah dari',
            'email_wa_confirm' => 'Konfirmasi WA ke',
            'email_cta' => '📄 Buka / Cetak Invoice Resmi Online →',
        ];
    }
}
