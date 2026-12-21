{{-- Bott Billing: Signature. Uses InvoiceShelf's actual invoice data and stock monetary/tax partial. --}}
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label') - {{ $invoice->invoice_number }}</title>
    @include('app.pdf.partials.fonts')
    <style type="text/css">

    * { box-sizing: border-box; }
    body { margin: 0; color: #192638; font-size: 10px; line-height: 1.45; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; }
    h1,h2,h3,p { margin: 0; }
    .navy { color:#0b1b37; }
    .muted { color:#56657d; }
    .label { text-transform:uppercase; font-size:8px; letter-spacing:0.8px; font-weight:bold; color:#56657d; margin-bottom:6px; }
    .logo-tile { display:inline-block; background:#ffffff; padding:9px 12px; border-radius:4px; }
    .logo-tile img { display:block; max-width:155px; max-height:50px; }
    .brand-name { color:#ffffff; font-size:17px; font-weight:bold; letter-spacing:0.5px; overflow-wrap:break-word; }
    .doc-number { color:#b9c9e9; font-size:12px; font-weight:bold; overflow-wrap:break-word; }
    .amount-panel { background:#14294f; color:#fff; padding:12px 15px; border-radius:5px; }
    .amount-label { color:#c3d6f4; text-transform:uppercase; font-weight:bold; font-size:8px; letter-spacing:0.7px; }
    .amount { font-size:25px; line-height:1.2; font-weight:bold; padding-top:6px; overflow-wrap:break-word; }
    .panel-date { color:#87c8ff; font-size:9px; margin-top:7px; }
    .info { margin-top:16px; margin-bottom:12px; }
    .address { color:#344256; font-size:10px; line-height:1.45; overflow-wrap:break-word; word-wrap:break-word; }
    .address h3 { font-size:12px; color:#14243a; font-weight:bold; line-height:1.35; margin:0 0 4px; }
    .address p { margin:0 0 4px; }
    .info td { padding:0 10px 10px 0; }
    .info td:last-child { padding-right:0; }
    .details { width:100%; margin:0 0 10px; page-break-inside:avoid; }
    .details td { padding:3px 0; vertical-align:top; }
    .attribute-label { color:#56657d; font-size:9px; padding-right:10px !important; }
    .attribute-value { color:#192638; font-size:10px; font-weight:bold; text-align:right; overflow-wrap:break-word; }
    .items-table-wrapper { margin:14px 0 0; clear:both; }
    .items-table-inset { padding:0; }
    .items-table { width:100%; border-collapse:collapse; page-break-after:auto; table-layout:auto; }
    .items-table th { background:#0b1b37; color:#fff; border:0; padding:8px 6px; text-transform:uppercase; font-size:8px; line-height:1.3; font-weight:bold; }
    .items-table td { border-bottom:1px solid #dbe4f0; padding:10px 6px; font-size:9.5px; line-height:1.45; color:#192638; overflow-wrap:break-word; word-wrap:break-word; }
    .items-table .item-row:nth-child(odd) td { background:#f0f4fa; }
    .item-description { display:block; color:#56657d; font-size:8.5px; line-height:1.4; word-wrap:break-word; }
    .items-table td.text-left span:first-child { font-weight:bold; }
    .text-right { text-align:right; }
    .text-left { text-align:left; }
    .item-cell-table-hr { display:none; }
    hr { border:0; border-top:1px solid #dbe4f0; }
    .total-display-container { margin-top:14px; clear:both; }
    .total-display-table { width:54%; float:right; margin-left:auto; page-break-inside:avoid; }
    .total-display-table td { padding:5px 9px; font-size:10px; border:0; }
    .total-table-attribute-label { color:#56657d; text-align:left; }
    .total-table-attribute-value { color:#192638; text-align:right; font-weight:bold; }
    .total-border-left, .total-border-right { color:#fff !important; background:#0b1b37; padding:9px !important; font-weight:bold; }
    .total-border-right { color:#fff !important; font-size:12px !important; white-space:nowrap; }
    .py-3 { height:4px; padding:0 !important; }
    .notes { clear:both; margin-top:22px; font-size:10px; line-height:1.5; color:#344256; overflow-wrap:break-word; word-wrap:break-word; }
    .notes-label { font-size:9px; font-weight:bold; text-transform:uppercase; letter-spacing:0.7px; margin-bottom:6px; color:#0b1b37; }
    .notes p { margin:0 0 5px; }
    .notes a { color:#1551e8 !important; }
    .document-end { margin-top:20px; padding:12px 0 0; border-top:1px solid #dbe4f0; color:#56657d; font-size:9px; page-break-inside:avoid; }


    .header { background:#0b1b37; padding:28px 32px 23px; border-bottom:3px solid #39a4ff; }
    .header-grid { table-layout:fixed; }
    .header-grid td { vertical-align:middle; }
    .invoice-title { color:#fff; font-weight:bold; font-size:30px; text-transform:uppercase; line-height:1.1; margin:18px 0 5px; overflow-wrap:break-word; }
    .main-content { padding:14px 32px 30px; }
    .meta { width:100%; margin-top:7px; border-bottom:1px solid #dbe4f0; padding-bottom:8px; }
    .meta .details { width:60%; margin-left:auto; }
    .meta .label { font-size:9px; }

    </style>
</head>
<body>
    <div class="header">
        <table class="header-grid" role="presentation">
            <tr>
                <td style="width:62%;padding-right:14px">
                    @if ($logo)
    <div class="logo-tile">
        <img src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="">
    </div>
@else
    <div class="brand-name">{{ $invoice->customer->company->name ?? '' }}</div>
@endif
                    <h1 class="invoice-title">@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label')</h1>
                    <div class="doc-number">{{ $invoice->invoice_number }}</div>
                </td>
                <td style="width:38%">
                    <div class="amount-panel">
    <div class="amount-label">@lang($invoice->isCreditNote() ? 'pdf_total' : 'pdf_amount_due')</div>
    <div class="amount">{!! format_money_pdf($invoice->isCreditNote() ? $invoice->total : $invoice->due_amount, $invoice->customer->currency) !!}</div>
    @unless ($invoice->isCreditNote())
        <div class="panel-date">@lang('pdf_invoice_due_date'): {{ $invoice->formattedDueDate }}</div>
    @endunless
</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="main-content">
        <table class="info">
    <tr>
        <td class="address" style="width:35%">
            <div class="label">From</div>
            {!! $company_address !!}
        </td>
        <td class="address" style="width:{{ $shipping_address && trim(strip_tags($shipping_address)) !== '' ? '34%' : '65%' }}">
            @if ($billing_address && trim(strip_tags($billing_address)) !== '')
                <div class="label">@lang('pdf_bill_to')</div>
                {!! $billing_address !!}
            @endif
        </td>
        @if ($shipping_address && trim(strip_tags($shipping_address)) !== '')
            <td class="address" style="width:31%">
                <div class="label">@lang('pdf_ship_to')</div>
                {!! $shipping_address !!}
            </td>
        @endif
    </tr>
</table>
        <div class="meta">
            <table class="details">
    <tr>
        <td class="attribute-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_number' : 'pdf_invoice_number')</td>
        <td class="attribute-value">{{ $invoice->invoice_number }}</td>
    </tr>
    <tr>
        <td class="attribute-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_date' : 'pdf_invoice_date')</td>
        <td class="attribute-value">{{ $invoice->formattedInvoiceDate }}</td>
    </tr>
    @unless ($invoice->isCreditNote())
        <tr>
            <td class="attribute-label">@lang('pdf_invoice_due_date')</td>
            <td class="attribute-value">{{ $invoice->formattedDueDate }}</td>
        </tr>
    @endunless
    @include('app.pdf.partials.document-custom-fields', ['document' => $invoice])
</table>
        </div>
        @include('app.pdf.partials.credit-note-banner')
<div class="items-table-wrapper">
    @include('app.pdf.invoice.partials.table')
</div>
<div class="notes">
    @if ($notes)
        <div class="notes-label">@lang('pdf_notes')</div>
        {!! $notes !!}
    @endif
    @include('app.pdf.partials.payment-link')
</div>
@if (!$invoice->isCreditNote())
    <div class="document-end">Thank you for your business.</div>
@endif
    </div>
</body>
</html>
