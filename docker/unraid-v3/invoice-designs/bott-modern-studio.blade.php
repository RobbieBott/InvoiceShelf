{{-- Bott Billing: Modern Studio.
     The sidebar is fixed so it repeats on page continuations; the content
     remains a normal flow, not a single unpageable outer table row.
     A wide header variant protects the readability of extra item columns. --}}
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


    .rail { background:#0b1b37; color:#fff; border-top:4px solid #39a4ff; padding:24px 15px; }
    .rail .logo-tile { padding:7px 8px; }
    .rail .logo-tile img { max-width:114px; max-height:46px; }
    .rail .brand-name { font-size:14px; }
    .rail .amount-panel { padding:12px 9px; }
    .rail .amount { font-size:21px; }
    .rail-label { color:#c3d6f4; text-transform:uppercase; font-weight:bold; font-size:8px; letter-spacing:0.7px; margin-bottom:5px; }
    .rail-value { color:#fff; font-weight:bold; font-size:11px; word-wrap:break-word; }
    .rail-docno { color:#fff; font-weight:bold; font-size:14px; word-wrap:break-word; }
    .rail-rule { border-top:1px solid #29446c; margin:20px 0; }
    .rail-block { margin-bottom:17px; }
    .side { position:fixed; left:0; top:0; width:28%; height:100%; padding:0; }
    .rail-inner { padding:24px 13px; }
    .main-content { margin-left:31%; margin-right:24px; padding-top:26px; padding-bottom:25px; }
    .modern-title { color:#0b1b37; font-size:28px; line-height:1.1; font-weight:bold; margin-bottom:9px; overflow-wrap:break-word; }
    .title-rule { width:40px; height:3px; background:#1551e8; margin-bottom:20px; }
    .info td { padding-right:9px; }
    .items-table th { background:#eff4fa; color:#475b79; }
    .items-table td { font-size:9px; }
    .items-table .item-row:nth-child(odd) td { background:#fff; }
    .items-table th:first-child { width:5% !important; padding-left:4px; padding-right:4px; }
    .item-description { font-size:8px; }
    .total-display-table { width:72%; }
    .document-end { background:#eff4fa; border:0; padding:12px 14px; border-radius:4px; color:#14243a; font-weight:bold; }
    /* Long, complex invoices with extra item-level tax/discount/custom columns
       receive a wide-body variant. Never squeeze financial fields into a rail. */
    .wide .main-content { margin:0; padding:15px 30px 28px; }
    .wide .rail { position:static; width:auto; padding:24px 30px; }
    .wide .rail .logo-tile img { max-width:155px; }
    .wide .rail .amount { font-size:25px; }
    .wide .total-display-table { width:52%; }

    </style>
</head>
@php
    $wide = count($customFields) > 0 || $invoice->discount_per_item === 'YES' || $invoice->tax_per_item === 'YES';
@endphp
<body class="{{ $wide ? 'wide' : 'studio' }}">
    @if ($wide)
        <div class="rail">
            <table role="presentation" style="table-layout:fixed">
                <tr>
                    <td style="width:60%;padding-right:16px">
                        @if ($logo)
    <div class="logo-tile">
        <img src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="">
    </div>
@else
    <div class="brand-name">{{ $invoice->customer->company->name ?? '' }}</div>
@endif
                        <div style="margin-top:14px;font-size:26px;color:#fff;font-weight:bold">@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label')</div>
                        <div class="doc-number">{{ $invoice->invoice_number }}</div>
                    </td>
                    <td style="width:40%;vertical-align:middle">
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
    @else
        <div class="rail side">
          <div class="rail-inner">
            @if ($logo)
    <div class="logo-tile">
        <img src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="">
    </div>
@else
    <div class="brand-name">{{ $invoice->customer->company->name ?? '' }}</div>
@endif
            <div class="rail-rule"></div>
            <div class="rail-block">
                <div class="rail-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_number' : 'pdf_invoice_number')</div>
                <div class="rail-docno">{{ $invoice->invoice_number }}</div>
            </div>
            <div class="rail-block">
                <div class="rail-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_date' : 'pdf_invoice_date')</div>
                <div class="rail-value">{{ $invoice->formattedInvoiceDate }}</div>
            </div>
            @unless ($invoice->isCreditNote())
                <div class="rail-block">
                    <div class="rail-label">@lang('pdf_invoice_due_date')</div>
                    <div class="rail-value">{{ $invoice->formattedDueDate }}</div>
                </div>
            @endunless
            <div class="amount-panel">
    <div class="amount-label">@lang($invoice->isCreditNote() ? 'pdf_total' : 'pdf_amount_due')</div>
    <div class="amount">{!! format_money_pdf($invoice->isCreditNote() ? $invoice->total : $invoice->due_amount, $invoice->customer->currency) !!}</div>
    @unless ($invoice->isCreditNote())
        <div class="panel-date">@lang('pdf_invoice_due_date'): {{ $invoice->formattedDueDate }}</div>
    @endunless
</div>
          </div>
        </div>
    @endif
    <div class="main-content">
        @unless ($wide)
            <h1 class="modern-title">@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label')</h1>
            <div class="title-rule"></div>
        @endunless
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
        @if ($wide)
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
        @else
            @if (count($documentFields) > 0)
    <table class="details">
        @include('app.pdf.partials.document-custom-fields', ['document' => $invoice])
    </table>
@endif
        @endif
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
