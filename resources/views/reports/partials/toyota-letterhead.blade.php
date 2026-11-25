@php
    $forPdf = (bool) ($pdf ?? false);
    $forEmail = (bool) ($email ?? false);
    $brandSize = ($forPdf || $forEmail) ? '35px' : '26pt';
    $companySize = $forPdf ? '10.5px' : ($forEmail ? '11px' : '10pt');
    $detailSize = $forPdf ? '9px' : ($forEmail ? '10px' : '9pt');
    $labelWidth = $forPdf ? '64px' : ($forEmail ? '68px' : '72px');
    $fontFamily = "Calibri, 'Segoe UI', Arial, sans-serif";
@endphp

<div class="toyota-letterhead" style="width: 100%; margin-bottom: 14px; font-family: {{ $fontFamily }};">
    {{-- Kop resmi TMMIN dibuat hardcoded sesuai format blanko resmi --}}
    <table role="presentation" cellpadding="0" cellspacing="0"
           style="width: 100%; border-collapse: collapse; border: 0;">
        <tr>
            <td class="toyota-brand-cell"
                style="border: 0; border-bottom: 1.5px solid #1e293b; padding: 0 0 4px 0; text-align: left; vertical-align: bottom;">
                <span class="toyota-brand-text"
                      style="font-family: {{ $fontFamily }}; font-size: {{ $brandSize }}; line-height: 1; font-weight: 700; letter-spacing: 0.6px; color: #EB0A1E;">TOYOTA</span>
            </td>
            <td class="toyota-brand-cell"
                style="border: 0; border-bottom: 1.5px solid #1e293b; padding: 0 0 4px 0; text-align: right; vertical-align: bottom;">
                <span class="toyota-brand-text"
                      style="font-family: {{ $fontFamily }}; font-size: {{ $brandSize }}; line-height: 1; font-weight: 700; letter-spacing: 0.6px; color: #EB0A1E;">TMMIN</span>
            </td>
        </tr>
    </table>

    <div style="font-family: {{ $fontFamily }}; color: #1e293b; text-align: left; padding-top: 6px;">
        <div style="font-size: {{ $companySize }}; line-height: 1.3; font-weight: 700; color: #0f172a;">
            PT. TOYOTA MOTOR MANUFACTURING INDONESIA
        </div>
        <div style="font-size: {{ $detailSize }}; line-height: 1.35; font-weight: 400; color: #1e293b; margin-top: 1px;">
            Head Office, Jl. Laks. Yos Sudarso, Sunter II
        </div>
        <div style="font-size: {{ $detailSize }}; line-height: 1.35; font-weight: 400; color: #1e293b;">
            Jakarta 14330 - Indonesia
        </div>

        <table role="presentation" cellpadding="0" cellspacing="0" class="toyota-contact-table"
               style="width: auto; border-collapse: collapse; border: 0; margin-top: 1px;">
            <tr>
                <td style="border: 0; padding: 0; width: {{ $labelWidth }}; font-family: {{ $fontFamily }}; font-size: {{ $detailSize }}; line-height: 1.35; color: #1e293b; text-align: left;">
                    Phone
                </td>
                <td style="border: 0; padding: 0; font-family: {{ $fontFamily }}; font-size: {{ $detailSize }}; line-height: 1.35; color: #1e293b; text-align: left;">
                    : 62-021-651.5551 (Hunting)
                </td>
            </tr>
            <tr>
                <td style="border: 0; padding: 0; width: {{ $labelWidth }}; font-family: {{ $fontFamily }}; font-size: {{ $detailSize }}; line-height: 1.35; color: #1e293b; text-align: left;">
                    Facsimile
                </td>
                <td style="border: 0; padding: 0; font-family: {{ $fontFamily }}; font-size: {{ $detailSize }}; line-height: 1.35; color: #1e293b; text-align: left;">
                    : 62-021-651.5327
                </td>
            </tr>
        </table>
    </div>
</div>
