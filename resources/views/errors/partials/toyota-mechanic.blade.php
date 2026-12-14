@php
    $mode = (string) ($variant ?? '500');
    $andonColor = match ($mode) {
        '500' => '#eb0a1e',
        '503' => '#1d63ed',
        default => '#f59e0b',
    };
    $andonLabel = match ($mode) {
        '404' => 'INSPECTION • 404',
        '419' => 'SESSION • 419',
        '429' => 'LIMIT • 429',
        '503' => 'MAINTENANCE • 503',
        default => 'ANDON • 500',
    };
@endphp

<div class="tps-mech-stage mx-auto w-full max-w-[390px] select-none" aria-hidden="true">
    <style>
        .tps-mech-stage svg { display: block; width: 100%; height: auto; overflow: visible; }
        .tps-gear-cw { transform-box: fill-box; transform-origin: center; animation: tpsSpinCw 7.5s linear infinite; }
        .tps-gear-ccw { transform-box: fill-box; transform-origin: center; animation: tpsSpinCcw 5.5s linear infinite; }
        .tps-arm-wrench { transform-box: fill-box; transform-origin: 90% 26%; animation: tpsWrenchTurn 2.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite; }
        .tps-arm-scan { transform-box: fill-box; transform-origin: 94% 38%; animation: tpsScanSweep 2.8s ease-in-out infinite; }
        .tps-head-nod { transform-box: fill-box; transform-origin: 50% 85%; animation: tpsHeadNod 3.6s ease-in-out infinite; }
        .tps-andon-pulse { transform-box: fill-box; transform-origin: center; animation: tpsAndonPulse 1.8s ease-in-out infinite; }
        .tps-steam-1 { transform-box: fill-box; transform-origin: center; animation: tpsSteamRise 2.4s ease-out infinite; }
        .tps-steam-2 { transform-box: fill-box; transform-origin: center; animation: tpsSteamRise 2.4s ease-out 0.9s infinite; }
        .tps-steam-3 { transform-box: fill-box; transform-origin: center; animation: tpsSteamRise 2.4s ease-out 1.6s infinite; }
        .tps-spark { transform-box: fill-box; transform-origin: center; animation: tpsSparkBlink 2.2s ease-in-out infinite; }
        .tps-beam { transform-box: fill-box; transform-origin: 100% 50%; animation: tpsBeamPulse 2.8s ease-in-out infinite; }
        .tps-clock-hand { transform-box: fill-box; transform-origin: 50% 85%; animation: tpsClockTick 3.2s linear infinite; }
        .tps-needle { transform-box: fill-box; transform-origin: 50% 85%; animation: tpsGaugeEase 2.4s ease-in-out infinite; }
        .tps-float-tag { transform-box: fill-box; transform-origin: center; animation: tpsFloatGentle 2.8s ease-in-out infinite; }

        @keyframes tpsSpinCw { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes tpsSpinCcw { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes tpsWrenchTurn {
            0%, 100% { transform: rotate(0deg); }
            35% { transform: rotate(-22deg); }
            65% { transform: rotate(8deg); }
        }
        @keyframes tpsScanSweep {
            0%, 100% { transform: rotate(-10deg); }
            50% { transform: rotate(14deg); }
        }
        @keyframes tpsHeadNod {
            0%, 100% { transform: rotate(0deg); }
            45% { transform: rotate(-4deg); }
            75% { transform: rotate(2deg); }
        }
        @keyframes tpsAndonPulse {
            0%, 100% { opacity: 0.95; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(1.22); }
        }
        @keyframes tpsSteamRise {
            0% { opacity: 0; transform: translateY(6px) scale(0.75); }
            35% { opacity: 0.72; }
            100% { opacity: 0; transform: translateY(-24px) scale(1.25); }
        }
        @keyframes tpsSparkBlink {
            0%, 28%, 55%, 100% { opacity: 0; transform: scale(0.6); }
            38% { opacity: 1; transform: scale(1.1); }
        }
        @keyframes tpsBeamPulse {
            0%, 100% { opacity: 0.22; }
            50% { opacity: 0.48; }
        }
        @keyframes tpsClockTick {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        @keyframes tpsGaugeEase {
            0%, 100% { transform: rotate(42deg); }
            50% { transform: rotate(-18deg); }
        }
        @keyframes tpsFloatGentle {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }

        @media (prefers-reduced-motion: reduce) {
            .tps-gear-cw, .tps-gear-ccw, .tps-arm-wrench, .tps-arm-scan,
            .tps-head-nod, .tps-steam-1, .tps-steam-2, .tps-steam-3,
            .tps-spark, .tps-clock-hand, .tps-needle, .tps-float-tag {
                animation: none !important;
            }
            .tps-andon-pulse {
                animation: tpsAndonPulse 3.2s ease-in-out infinite;
            }
        }
    </style>

    <svg viewBox="0 0 420 228" fill="none" xmlns="http://www.w3.org/2000/svg" role="presentation">
        {{-- Workshop bay backdrop --}}
        <rect x="14" y="14" width="392" height="196" rx="18" class="fill-slate-100/90 dark:fill-slate-800/70 stroke-slate-200 dark:stroke-slate-700" stroke-width="1.5"/>

        {{-- Subtle workshop wall panel & overhead gantry rail --}}
        <line x1="14" y1="54" x2="406" y2="54" class="stroke-slate-200 dark:stroke-slate-700" stroke-width="1.5"/>
        <rect x="30" y="25" width="118" height="18" rx="6" fill="#0f172a"/>
        <circle cx="42" cy="34" r="3.5" fill="{{ $andonColor }}" class="tps-andon-pulse"/>
        <text x="51" y="37.5" fill="#f8fafc" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="8.5" font-weight="800" letter-spacing="0.7">{{ $andonLabel }}</text>

        {{-- Hanging Andon Signal Tower (Top Right) --}}
        <g transform="translate(348, 14)">
            <rect x="15" y="0" width="6" height="16" fill="#64748b"/>
            <rect x="6" y="16" width="24" height="32" rx="5" fill="#1e293b"/>
            <circle cx="18" cy="26" r="6" fill="{{ $andonColor }}" opacity="0.28" class="tps-andon-pulse"/>
            <circle cx="18" cy="26" r="4" fill="{{ $andonColor }}"/>
            <circle cx="18" cy="39" r="3.5" fill="#334155"/>
        </g>

        {{-- Floor line & ground shadows --}}
        <line x1="34" y1="194" x2="386" y2="194" class="stroke-slate-300 dark:stroke-slate-600" stroke-width="2" stroke-linecap="round"/>
        <ellipse cx="144" cy="194" rx="94" ry="5" fill="#0f172a" opacity="0.10"/>
        <ellipse cx="294" cy="194" rx="42" ry="4.5" fill="#0f172a" opacity="0.12"/>

        {{-- Background Precision Gears (TPS Kaizen / Engineering motif) --}}
        <g class="tps-gear-cw" transform="translate(208, 92)">
            <circle cx="0" cy="0" r="14" class="fill-slate-200 dark:fill-slate-700 stroke-slate-400 dark:stroke-slate-500" stroke-width="2"/>
            <g class="fill-slate-400 dark:fill-slate-500">
                <rect x="-2.5" y="-19" width="5" height="6" rx="1"/>
                <rect x="-2.5" y="13" width="5" height="6" rx="1"/>
                <rect x="-19" y="-2.5" width="6" height="5" rx="1"/>
                <rect x="13" y="-2.5" width="6" height="5" rx="1"/>
                <rect x="-2.5" y="-19" width="5" height="6" rx="1" transform="rotate(45)"/>
                <rect x="-2.5" y="-19" width="5" height="6" rx="1" transform="rotate(135)"/>
                <rect x="-2.5" y="-19" width="5" height="6" rx="1" transform="rotate(225)"/>
                <rect x="-2.5" y="-19" width="5" height="6" rx="1" transform="rotate(315)"/>
            </g>
            <circle cx="0" cy="0" r="5" class="fill-slate-100 dark:fill-slate-800"/>
        </g>

        <g class="tps-gear-ccw" transform="translate(233, 110)">
            <circle cx="0" cy="0" r="9.5" fill="#eb0a1e" opacity="0.16" stroke="#eb0a1e" stroke-width="1.8"/>
            <g fill="#eb0a1e">
                <rect x="-2" y="-13" width="4" height="4.5" rx="1"/>
                <rect x="-2" y="8.5" width="4" height="4.5" rx="1"/>
                <rect x="-13" y="-2" width="4.5" height="4" rx="1"/>
                <rect x="8.5" y="-2" width="4.5" height="4" rx="1"/>
                <rect x="-2" y="-13" width="4" height="4.5" rx="1" transform="rotate(45)"/>
                <rect x="-2" y="-13" width="4" height="4.5" rx="1" transform="rotate(135)"/>
                <rect x="-2" y="-13" width="4" height="4.5" rx="1" transform="rotate(225)"/>
                <rect x="-2" y="-13" width="4" height="4.5" rx="1" transform="rotate(315)"/>
            </g>
            <circle cx="0" cy="0" r="3.5" class="fill-slate-100 dark:fill-slate-800"/>
        </g>

        {{-- Toyota Vehicle Front Section with Raised Open Hood --}}
        <g id="toyota-car">
            {{-- Open Hood Lid --}}
            <path d="M132 132 L182 88 L224 94 L176 135 Z" fill="#eb0a1e"/>
            <path d="M134 132 L182 90 L220 95" stroke="#fca5a5" stroke-width="1.5" fill="none"/>
            {{-- Hood Support Rod --}}
            <line x1="194" y1="133" x2="206" y2="93" stroke="#475569" stroke-width="2.5" stroke-linecap="round"/>

            {{-- Engine Block inside open bay --}}
            <rect x="160" y="121" width="42" height="17" rx="3" fill="#334155"/>
            <rect x="166" y="116" width="24" height="6" rx="2" fill="#64748b"/>
            <circle cx="174" cy="129" r="3" fill="#94a3b8"/>
            <circle cx="188" cy="129" r="3" fill="#94a3b8"/>

            {{-- Cabin & Windshield --}}
            <path d="M52 136 L76 102 C80 97 86 94 94 94 L138 94 C144 94 148 97 151 102 L162 134 Z" fill="#dc2626"/>
            <path d="M84 102 L134 102 L145 129 L67 129 Z" fill="#bfdbfe"/>
            <path d="M84 102 L106 102 L93 129 L67 129 Z" fill="#e0f2fe" opacity="0.65"/>

            {{-- Main Car Body --}}
            <path d="M46 136 C46 132 50 130 55 130 L158 130 L222 136 C228 137 232 142 232 148 L232 169 C232 173 228 176 224 176 L50 176 C45 176 42 173 42 168 L42 143 C42 139 44 137 46 136 Z" fill="#eb0a1e"/>

            {{-- Front Grille & Headlight --}}
            <path d="M214 142 L231 144 L231 154 L214 152 Z" fill="#fef08a"/>
            <rect x="218" y="157" width="14" height="13" rx="2" fill="#1e293b"/>
            <line x1="221" y1="161" x2="230" y2="161" stroke="#64748b" stroke-width="1.5"/>
            <line x1="221" y1="166" x2="230" y2="166" stroke="#64748b" stroke-width="1.5"/>

            {{-- Side Racing / TPS Trim Stripe --}}
            <rect x="52" y="154" width="154" height="4" rx="2" fill="#ffffff" opacity="0.85"/>

            {{-- Front & Rear Wheels --}}
            <g transform="translate(86, 175)">
                <circle cx="0" cy="0" r="19" fill="#0f172a"/>
                <circle cx="0" cy="0" r="11" fill="#e2e8f0"/>
                <circle cx="0" cy="0" r="4.5" fill="#475569"/>
                <circle cx="0" cy="0" r="2" fill="#eb0a1e"/>
            </g>
            <g transform="translate(192, 175)">
                <circle cx="0" cy="0" r="19" fill="#0f172a"/>
                <circle cx="0" cy="0" r="11" fill="#e2e8f0"/>
                <circle cx="0" cy="0" r="4.5" fill="#475569"/>
                <circle cx="0" cy="0" r="2" fill="#eb0a1e"/>
            </g>
        </g>

        {{-- Variant-Specific Scene Props (Meaningful State Storytelling) --}}
        @if ($mode === '500' || $mode === '503')
            {{-- Steam puffs from open engine bay --}}
            <g class="tps-steam-1" transform="translate(172, 108)">
                <circle cx="0" cy="0" r="6" class="fill-slate-300 dark:fill-slate-500"/>
                <circle cx="6" cy="-2" r="4.5" class="fill-slate-300 dark:fill-slate-500"/>
            </g>
            <g class="tps-steam-2" transform="translate(188, 104)">
                <circle cx="0" cy="0" r="5" class="fill-slate-300 dark:fill-slate-500"/>
                <circle cx="-5" cy="-3" r="4" class="fill-slate-300 dark:fill-slate-500"/>
            </g>
            <g class="tps-steam-3" transform="translate(160, 110)">
                <circle cx="0" cy="0" r="4.5" class="fill-slate-300 dark:fill-slate-500"/>
            </g>
            {{-- Wrench tightening spark --}}
            <g class="tps-spark" transform="translate(231, 126)">
                <line x1="-6" y1="0" x2="6" y2="0" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
                <line x1="0" y1="-6" x2="0" y2="6" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
                <line x1="-4" y1="-4" x2="4" y2="4" stroke="#fbbf24" stroke-width="1.5" stroke-linecap="round"/>
                <line x1="4" y1="-4" x2="-4" y2="4" stroke="#fbbf24" stroke-width="1.5" stroke-linecap="round"/>
            </g>
        @elseif ($mode === '404')
            {{-- Floating diagnostic '?' tag above engine bay --}}
            <g class="tps-float-tag" transform="translate(178, 72)">
                <rect x="-15" y="-14" width="30" height="24" rx="8" fill="#fef3c7" stroke="#f59e0b" stroke-width="1.8"/>
                <text x="0" y="3" text-anchor="middle" fill="#b45309" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="14" font-weight="900">?</text>
            </g>
        @elseif ($mode === '419')
            {{-- Workshop Session Timer Dial --}}
            <g transform="translate(182, 74)">
                <circle cx="0" cy="0" r="16" fill="#fffbeb" stroke="#f59e0b" stroke-width="2"/>
                <rect x="-4" y="-20" width="8" height="3.5" rx="1.5" fill="#b45309"/>
                <line x1="0" y1="0" x2="0" y2="-9" stroke="#b45309" stroke-width="2" stroke-linecap="round" class="tps-clock-hand"/>
                <circle cx="0" cy="0" r="2.2" fill="#0f172a"/>
            </g>
        @elseif ($mode === '429')
            {{-- RPM / Rate-Limit Gauge easing down --}}
            <g transform="translate(182, 78)">
                <path d="M-18 4 A18 18 0 0 1 18 4" stroke="#cbd5e1" stroke-width="5" stroke-linecap="round" fill="none"/>
                <path d="M6 -12 A18 18 0 0 1 18 4" stroke="#eb0a1e" stroke-width="5" stroke-linecap="round" fill="none"/>
                <line x1="0" y1="4" x2="0" y2="-10" stroke="#0f172a" stroke-width="2.4" stroke-linecap="round" class="tps-needle"/>
                <circle cx="0" cy="4" r="3" fill="#eb0a1e"/>
            </g>
        @endif

        {{-- Toyota Genba Mechanic Character --}}
        <g id="toyota-mechanic" transform="translate(274, 72)">
            {{-- Safety Boots --}}
            <rect x="4" y="112" width="16" height="9" rx="4" fill="#0f172a"/>
            <rect x="24" y="112" width="16" height="9" rx="4" fill="#0f172a"/>
            <rect x="4" y="118" width="16" height="3" rx="1.5" fill="#475569"/>
            <rect x="24" y="118" width="16" height="3" rx="1.5" fill="#475569"/>

            {{-- Coverall Legs (Toyota Navy with reflective ankle stripe) --}}
            <rect x="7" y="76" width="12" height="38" rx="4" fill="#1e293b"/>
            <rect x="24" y="76" width="12" height="38" rx="4" fill="#1e293b"/>
            <rect x="7" y="102" width="12" height="3" fill="#cbd5e1"/>
            <rect x="24" y="102" width="12" height="3" fill="#cbd5e1"/>

            {{-- Coverall Torso (Navy + Toyota Red Chest Accent + Belt) --}}
            <path d="M4 42 C4 36 9 32 16 32 L28 32 C35 32 40 36 40 42 L38 80 L6 80 Z" fill="#1e293b"/>
            {{-- Red Toyota technician shoulder & chest band --}}
            <path d="M6 42 L38 42 L38 51 L6 51 Z" fill="#eb0a1e"/>
            <rect x="10" y="45" width="9" height="3" rx="1.5" fill="#ffffff"/>
            {{-- Reflective utility belt --}}
            <rect x="5" y="72" width="34" height="5" rx="2" fill="#0f172a"/>
            <rect x="18" y="71.5" width="8" height="6" rx="1.5" fill="#94a3b8"/>

            {{-- Back/Supporting Arm holding Diagnostic Tablet --}}
            <path d="M35 44 L48 64 L41 69 L31 53 Z" fill="#1e293b"/>
            <circle cx="44" cy="67" r="4.5" fill="#f1c29b"/>
            {{-- Mini Genba Toolbox on floor behind mechanic --}}
            <g transform="translate(52, 95)">
                <rect x="0" y="6" width="32" height="20" rx="3" fill="#eb0a1e"/>
                <rect x="0" y="13" width="32" height="2.5" fill="#991b1b"/>
                <path d="M10 6 L10 2 C10 1 11 0 12 0 L20 0 C21 0 22 1 22 2 L22 6" stroke="#334155" stroke-width="2.5" fill="none"/>
                <rect x="13" y="11.5" width="6" height="5" rx="1" fill="#e2e8f0"/>
            </g>

            {{-- Animated Head + Toyota Red Safety Cap & Safety Glasses --}}
            <g class="tps-head-nod">
                {{-- Neck & Head --}}
                <rect x="17" y="25" width="10" height="9" rx="3" fill="#e5b085"/>
                <circle cx="22" cy="18" r="12.5" fill="#f5c9a4"/>
                {{-- Safety Glasses --}}
                <rect x="11" y="15" width="9.5" height="5.5" rx="2.2" fill="#e0f2fe" stroke="#0f172a" stroke-width="1.5"/>
                <rect x="21.5" y="15" width="7" height="5.5" rx="2.2" fill="#e0f2fe" stroke="#0f172a" stroke-width="1.5"/>
                <line x1="20.5" y1="17.5" x2="21.5" y2="17.5" stroke="#0f172a" stroke-width="1.5"/>
                {{-- Calm focused expression --}}
                <path d="M16 24.5 Q19 26.2 22 24.5" stroke="#7c2d12" stroke-width="1.4" stroke-linecap="round" fill="none"/>
                {{-- Toyota Red Safety Cap --}}
                <path d="M9 14 C9 6 15 2 22 2 C29 2 35 6 35 14 Z" fill="#eb0a1e"/>
                <path d="M5 13.5 L34 13.5 L34 15.8 L4 15.8 C3.5 14.8 4 13.5 5 13.5 Z" fill="#b91c1c"/>
                {{-- White Cap Emblem --}}
                <circle cx="17" cy="8.5" r="3" fill="#ffffff"/>
                <text x="17" y="10.2" text-anchor="middle" fill="#eb0a1e" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="5" font-weight="900">T</text>
            </g>

            {{-- Animated Working Arm (Wrench for 500/503/419/429, Inspection Flashlight for 404) --}}
            @if ($mode === '404')
                <g class="tps-arm-scan">
                    <path d="M8 44 L-16 58 L-11 66 L12 53 Z" fill="#1e293b"/>
                    <circle cx="-15" cy="62" r="4.8" fill="#0f172a"/>
                    {{-- Flashlight body --}}
                    <rect x="-32" y="57" width="18" height="7" rx="2" transform="rotate(-12 -23 60)" fill="#334155"/>
                    <rect x="-35" y="56.5" width="4" height="8" rx="1" transform="rotate(-12 -33 60)" fill="#f59e0b"/>
                    {{-- Soft inspection light cone --}}
                    <polygon points="-35,58 -86,38 -78,76 -34,64" fill="#fde047" class="tps-beam"/>
                </g>
            @else
                <g class="tps-arm-wrench">
                    <path d="M8 44 L-17 57 L-12 65 L12 53 Z" fill="#1e293b"/>
                    {{-- Mechanic work glove --}}
                    <circle cx="-16" cy="61" r="5" fill="#0f172a"/>
                    {{-- Precision Spanner / Wrench --}}
                    <g transform="translate(-17, 60) rotate(-25)">
                        <rect x="-26" y="-2.5" width="28" height="5" rx="2.5" fill="#94a3b8" stroke="#475569" stroke-width="1"/>
                        <path d="M-26 -6 C-31 -6 -34 -3 -34 0 C-34 3 -31 6 -26 6 L-24 3 L-28 2 L-28 -2 L-24 -3 Z" fill="#cbd5e1" stroke="#475569" stroke-width="1"/>
                    </g>
                </g>
            @endif
        </g>
    </svg>
</div>
