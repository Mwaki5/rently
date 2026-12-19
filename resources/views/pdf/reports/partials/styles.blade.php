<style>
    @page {
        margin: 30px 32px;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: "DejaVu Sans", sans-serif;
        font-size: 9.5px;
        color: #1f2937;
        line-height: 1.45;
    }

    table {
        border-collapse: collapse;
    }

    .report-header {
        width: 100%;
        border-bottom: 2px solid #4f46e5;
        padding-bottom: 10px;
        margin-bottom: 12px;
    }

    .report-header td {
        vertical-align: top;
    }

    .logo {
        max-height: 40px;
        max-width: 130px;
        margin-bottom: 4px;
    }

    .brand {
        font-size: 16px;
        font-weight: bold;
        color: #4f46e5;
    }

    .muted {
        color: #6b7280;
        font-size: 8.5px;
    }

    .report-title {
        text-align: right;
        font-size: 17px;
        font-weight: bold;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #111827;
    }

    .report-meta {
        text-align: right;
        font-size: 8.5px;
        color: #6b7280;
        margin-top: 2px;
    }

    .filters {
        margin: 0 0 12px;
    }

    .filter {
        display: inline-block;
        margin-right: 10px;
        padding: 2px 7px;
        border-radius: 8px;
        background: #eef2ff;
        color: #3730a3;
        font-size: 8.5px;
    }

    table.summary {
        width: 100%;
        margin-bottom: 14px;
    }

    table.summary td {
        width: 1%;
        padding: 8px 10px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        vertical-align: top;
    }

    .summary-label {
        font-size: 7.5px;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #6b7280;
    }

    .summary-value {
        font-size: 13px;
        font-weight: bold;
        color: #111827;
        margin-top: 1px;
    }

    table.data {
        width: 100%;
    }

    table.data th {
        background: #f3f4f6;
        text-align: left;
        font-size: 7.5px;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        color: #4b5563;
        padding: 6px 7px;
        border-bottom: 1px solid #d1d5db;
    }

    table.data td {
        padding: 6px 7px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 9px;
        vertical-align: top;
    }

    table.data tr.total td {
        font-weight: bold;
        border-top: 2px solid #4f46e5;
        background: #f9fafb;
    }

    .nowrap {
        white-space: nowrap;
    }

    .sub {
        color: #6b7280;
        font-size: 8px;
        margin-top: 1px;
    }

    .badge {
        display: inline-block;
        padding: 2px 6px;
        border-radius: 8px;
        font-size: 7px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: #e0e7ff;
        color: #3730a3;
    }

    .badge.green {
        background: #d1fae5;
        color: #065f46;
    }

    .badge.amber {
        background: #fef3c7;
        color: #92400e;
    }

    .badge.red {
        background: #ffe4e6;
        color: #9f1239;
    }

    .badge.gray {
        background: #e5e7eb;
        color: #4b5563;
    }

    .empty {
        padding: 28px;
        text-align: center;
        color: #6b7280;
        border: 1px dashed #d1d5db;
        border-radius: 8px;
    }

    .footer {
        margin-top: 18px;
        border-top: 1px solid #e5e7eb;
        padding-top: 8px;
        text-align: center;
        font-size: 8px;
        color: #9ca3af;
    }
</style>
