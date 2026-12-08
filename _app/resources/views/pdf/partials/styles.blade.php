<style>
@page { margin: {{ $margin ?? '18mm 16mm' }}; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ $size ?? '10pt' }}; color: #171717; margin: 0; line-height: 1.15; }
h1 { font-size: 16pt; margin: 0 0 4mm; }
h2 { font-size: 11pt; margin: 4mm 0 1mm; }
.mono { font-family: 'DejaVu Sans Mono', monospace; }
table { width: 100%; border-collapse: collapse; margin-top: 4mm; table-layout: auto; }
thead { display: table-header-group; }
tr { page-break-inside: avoid; }
th, td { border: 1px solid #d4d4d4; padding: 2mm 3mm; text-align: left; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
th { background: #f5f5f5; font-weight: bold; }
/* A block that must not be cut by a page break: the next page takes it whole. */
.keep-together { page-break-inside: avoid; }
p, li { word-wrap: break-word; overflow-wrap: break-word; }
.muted { color: #525252; }
.small { font-size: 8.5pt; }
.right { text-align: right; }
.brand { font-weight: bold; letter-spacing: 1px; margin-bottom: 5mm; }
.plain td { border: 0; padding: 0.5mm 0; }
.totals { width: 55%; margin-left: 45%; }
.totals td { border: 0; border-bottom: 1px solid #d4d4d4; padding: 1mm 3mm; }
.footer { margin-top: 5mm; border-top: 1px solid #d4d4d4; padding-top: 3mm; }
@media print { .no-print { display: none; } }
</style>
