@php
    $compact = (bool) ($compact ?? false);
    $forPdf = (bool) ($pdf ?? false);

    $logoWidth = $compact ? 48 : ($forPdf ? 92 : 84);
    $logoHeight = (int) round($logoWidth * 0.58);
    $toyotaSize = $compact ? 11 : ($forPdf ? 17 : 15);
    $companySize = $compact ? 9 : ($forPdf ? 13 : 12);
    $metaSize = $compact ? 8 : ($forPdf ? 9 : 9);

    // Kop Toyota dibuat hardcoded sebagai SVG inline (bukan file gambar).
    $toyotaSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="128" viewBox="0 0 100 58">'
        .'<ellipse cx="50" cy="29" rx="46" ry="25" fill="none" stroke="#EB0A1E" stroke-width="4.5"/>'
        .'<ellipse cx="50" cy="29" rx="17" ry="25" fill="none" stroke="#EB0A1E" stroke-width="4.5"/>'
        .'<ellipse cx="50" cy="29" rx="27" ry="9.5" fill="none" stroke="#EB0A1E" stroke-width="4.5"/>'
        .'</svg>';
    $toyotaLogo = 'data:image/svg+xml;base64,'.base64_encode($toyotaSvg);
@endphp

<table role="presentation" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse;">
    <tr>
        <td style="width: {{ $logoWidth + 12 }}px; vertical-align: middle; text-align: left;">
            <img src="{{ $toyotaLogo }}"
                 width="{{ $logoWidth }}"
                 height="{{ $logoHeight }}"
                 alt="Toyota"
                 style="display: block; border: 0;">
        </td>

        <td style="vertical-align: middle; text-align: left;">
            <div style="font-family: Helvetica, sans-serif; font-size: {{ $toyotaSize }}px; line-height: 1; font-weight: 800; letter-spacing: 2px; color: #EB0A1E;">
                TOYOTA
            </div>
            <div style="font-family: Helvetica, sans-serif; font-size: {{ $companySize }}px; line-height: 1.15; font-weight: 700; letter-spacing: 0.7px; color: #0F172A; margin-top: 5px;">
                PT. TOYOTA MOTOR MANUFACTURING INDONESIA
            </div>
            <div style="font-family: Helvetica, sans-serif; font-size: {{ $metaSize }}px; line-height: 1.2; font-weight: 700; letter-spacing: 1.4px; color: #475569; margin-top: 4px;">
                TOYOTA PRODUCTION SYSTEM &middot; TMMIN
            </div>
        </td>
    </tr>
</table>
