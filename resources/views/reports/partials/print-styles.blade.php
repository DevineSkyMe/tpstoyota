<style>
    .print-only { display: none; }

    @media print {
        @page {
            size: A4 portrait;
            margin: 0;
        }

        html,
        body,
        html:not(.dark),
        html:not(.dark) body,
        html:not(.dark) body.bg-\[\#f4f7fc\],
        html:not(.dark) .bg-\[\#f4f7fc\],
        html:not(.dark) .bg-\[\#f8fafc\],
        html:not(.dark) .bg-white,
        html.dark,
        html.dark body,
        html.dark .bg-white,
        html.dark .bg-slate-50 {
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body,
        html:not(.dark) body,
        html.dark body {
            margin: 0 !important;
            padding: 10mm 12mm !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
        }

        html,
        html:not(.dark),
        html.dark {
            margin: 0 !important;
            padding: 0 !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
        }

        .h-screen,
        .min-h-screen,
        .min-h-full,
        .overflow-hidden,
        .overflow-x-auto,
        .overflow-y-auto,
        body > div.flex,
        body > div.flex > div {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            max-height: none !important;
            min-height: 0 !important;
            overflow: visible !important;
        }

        main,
        main > * {
            margin-top: 0 !important;
            padding-top: 0 !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
        }

        body,
        body * {
            background-color: #ffffff !important;
        }

        body * {
            box-shadow: none !important;
            text-shadow: none !important;
        }

        .no-print,
        .no-print *,
        nav,
        button {
            display: none !important;
        }

        .print-only {
            display: block !important;
        }

        .report-print {
            color: #0f172a !important;
            font-size: 10pt !important;
            background: #ffffff !important;
        }

        .report-print .report-card,
        .report-print .print-card {
            background-color: #ffffff !important;
            border: 1px solid #94a3b8 !important;
            border-radius: 4px !important;
            box-shadow: none !important;
        }

        .report-print .report-label {
            color: #334155 !important;
            font-size: 8pt !important;
            font-weight: 800 !important;
            letter-spacing: 0.4px !important;
        }

        .report-print .report-value {
            font-size: 15pt !important;
            font-weight: 900 !important;
        }

        .report-print table,
        .report-print .print-table {
            width: 100% !important;
            border-collapse: collapse !important;
            border: 1px solid #475569 !important;
            background: #ffffff !important;
        }

        .report-print thead,
        .report-print thead tr {
            background-color: #ffffff !important;
        }

        .report-print th,
        .report-print .print-table th {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #475569 !important;
            font-size: 8.5pt !important;
            font-weight: 800 !important;
            letter-spacing: 0.2px !important;
            text-transform: uppercase !important;
            padding: 6px 8px !important;
        }

        .report-print td,
        .report-print .print-table td {
            color: #0f172a !important;
            border: 1px solid #94a3b8 !important;
            padding: 6px 8px !important;
            font-size: 9pt !important;
            line-height: 1.35 !important;
            vertical-align: top !important;
            background-color: #ffffff !important;
        }

        .report-print td p,
        .report-print td .report-note {
            color: #475569 !important;
            font-size: 8pt !important;
        }

        .report-print td a {
            color: #0f172a !important;
            text-decoration: none !important;
        }

        .report-print tbody tr,
        .report-print tbody tr:nth-child(even),
        .report-print .print-table tbody tr,
        .report-print .print-table tbody tr:nth-child(even) {
            background-color: #ffffff !important;
        }

        .report-print tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .report-print .status-badge,
        .report-print .print-badge-pass,
        .report-print .print-badge-fail {
            display: inline-block !important;
            background-color: #ffffff !important;
            border: 1px solid currentColor !important;
            border-radius: 4px !important;
            padding: 2px 6px !important;
            font-size: 8pt !important;
            font-weight: 800 !important;
        }

        .report-print .status-completed,
        .report-print .print-badge-pass {
            color: #047857 !important;
        }

        .report-print .status-in-progress {
            color: #1d4ed8 !important;
        }

        .report-print .status-delay,
        .report-print .print-badge-fail {
            color: #b91c1c !important;
        }

        .report-print .status-not-started {
            color: #475569 !important;
        }

        .toyota-letterhead {
            margin-bottom: 12px !important;
            font-family: Calibri, 'Segoe UI', Arial, sans-serif !important;
            background: #ffffff !important;
        }

        .report-print .toyota-letterhead table,
        .report-print .toyota-letterhead tr,
        .report-print .toyota-letterhead td,
        .report-print .toyota-letterhead th {
            border: none !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            padding: 0 !important;
        }

        .report-print .toyota-letterhead .toyota-contact-table {
            width: auto !important;
        }

        .report-print .toyota-letterhead .toyota-brand-cell {
            border-bottom: 1.5px solid #1e293b !important;
            padding: 0 0 4px 0 !important;
            color: #EB0A1E !important;
            background: #ffffff !important;
        }

        .report-print .toyota-letterhead .toyota-brand-text {
            font-family: Calibri, 'Segoe UI', Arial, sans-serif !important;
            color: #EB0A1E !important;
            font-size: 30px !important;
            font-weight: 700 !important;
        }
    }
</style>
