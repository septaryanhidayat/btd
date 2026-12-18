<?php

namespace App\Http\Controllers;

use App\Helpers\InvoiceLocaleHelper;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Http\Request;

class InvoiceVerificationController extends Controller
{
    public function verify(Request $request, $invoice_number)
    {
        $invoice = Invoice::where('invoice_number', $invoice_number)
            ->orWhere('id', is_numeric($invoice_number) ? (int) $invoice_number : 0)
            ->first();

        if (!$invoice) {
            $msg = $request->query('lang') === 'en'
                ? "Invoice document #{$invoice_number} was not found in our official system."
                : "Dokumen invoice dengan nomor #{$invoice_number} tidak ditemukan di sistem resmi kami.";
            abort(404, $msg);
        }

        $settings = Setting::all()->keyBy('key')->map(fn($s) => $s->value);
        $lang = InvoiceLocaleHelper::resolveLanguage($invoice, $request->query('lang'));

        return view('public.invoices.verify', compact('invoice', 'settings', 'lang'));
    }

    public function print(Request $request, $invoice_number)
    {
        $invoice = Invoice::where('invoice_number', $invoice_number)
            ->orWhere('id', is_numeric($invoice_number) ? (int) $invoice_number : 0)
            ->first();

        if (!$invoice) {
            $msg = $request->query('lang') === 'en'
                ? "Invoice document #{$invoice_number} was not found in our official system."
                : "Dokumen invoice dengan nomor #{$invoice_number} tidak ditemukan di sistem resmi kami.";
            abort(404, $msg);
        }

        $settings = Setting::all()->keyBy('key')->map(fn($s) => $s->value);
        $lang = InvoiceLocaleHelper::resolveLanguage($invoice, $request->query('lang'));

        return view('admin.invoices.print', compact('invoice', 'settings', 'lang'));
    }
}
