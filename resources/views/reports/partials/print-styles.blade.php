<style>
    .print-only { display: none; }

    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        html,
        body {
            background: #ffffff !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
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
        }

        .report-print .report-card,
        .report-print .print-card {
            background-color: #ffffff !important;
            border: 1px solid #64748b !important;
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
        }

        .report-print thead,
        .report-print thead tr {
            background-color: #e2e8f0 !important;
        }

        .report-print th,
        .report-print .print-table th {
            background-color: #e2e8f0 !important;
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

        .report-print tbody tr:nth-child(even),
        .report-print .print-table tbody tr:nth-child(even) {
            background-color: #f8fafc !important;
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
        }

        .report-print .toyota-letterhead table,
        .report-print .toyota-letterhead tr,
        .report-print .toyota-letterhead td {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
        }

        .report-print .toyota-letterhead .toyota-contact-table {
            width: auto !important;
        }

        .report-print .toyota-letterhead .toyota-brand-cell {
            border-bottom: 1.5px solid #1e293b !important;
            padding: 0 0 4px 0 !important;
            color: #EB0A1E !important;
        }

        .report-print .toyota-letterhead .toyota-brand-text {
            font-family: Calibri, 'Segoe UI', Arial, sans-serif !important;
            color: #EB0A1E !important;
            font-size: 100px !important;
            font-weight: 700 !important;
        }
    }
</style>
