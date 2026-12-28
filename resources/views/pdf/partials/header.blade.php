@php
    $bannerSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1400 175" width="1400" height="175" preserveAspectRatio="none">
      <defs>
        <linearGradient id="creamWaveA" x1="0%" y1="0%" x2="100%" y2="0%">
          <stop offset="0%" stop-color="#FAF3DC" stop-opacity="0"/>
          <stop offset="28%" stop-color="#F7EBC9" stop-opacity="0.45"/>
          <stop offset="68%" stop-color="#EED9A1" stop-opacity="0.72"/>
          <stop offset="100%" stop-color="#E6C97D" stop-opacity="0.88"/>
        </linearGradient>
        <linearGradient id="creamWaveB" x1="0%" y1="0%" x2="100%" y2="0%">
          <stop offset="0%" stop-color="#FBF6E6" stop-opacity="0"/>
          <stop offset="35%" stop-color="#F6E9C5" stop-opacity="0.5"/>
          <stop offset="100%" stop-color="#ECD496" stop-opacity="0.75"/>
        </linearGradient>
        <linearGradient id="goldRibbon" x1="0%" y1="0%" x2="100%" y2="0%">
          <stop offset="0%" stop-color="#E7C262" stop-opacity="0"/>
          <stop offset="18%" stop-color="#E9C767" stop-opacity="0.85"/>
          <stop offset="55%" stop-color="#DEAA2E" stop-opacity="1"/>
          <stop offset="85%" stop-color="#C9941D" stop-opacity="1"/>
          <stop offset="100%" stop-color="#DFB23C" stop-opacity="1"/>
        </linearGradient>
        <linearGradient id="bottomGoldBar" x1="0%" y1="0%" x2="100%" y2="0%">
          <stop offset="0%" stop-color="#D49E24"/>
          <stop offset="50%" stop-color="#DFAC2E"/>
          <stop offset="100%" stop-color="#C7921B"/>
        </linearGradient>
      </defs>
      <rect width="1400" height="175" fill="#FFFFFF"/>
      <path d="M 695 28 C 845 20, 935 122, 1145 120 C 1260 118, 1345 78, 1400 18 L 1400 165 L 1060 165 C 915 160, 825 65, 695 28 Z" fill="url(#creamWaveA)"/>
      <path d="M 700 45 C 835 55, 910 142, 1085 165 L 760 165 C 795 140, 800 85, 700 45 Z" fill="url(#creamWaveB)"/>
      <path d="M 718 22 C 885 24, 965 135, 1155 150 C 1255 158, 1345 136, 1400 94 L 1400 165 L 1045 165 C 930 152, 875 44, 718 22 Z" fill="url(#goldRibbon)"/>
      <path d="M 1065 165 C 1195 158, 1310 140, 1400 98 L 1400 165 Z" fill="#0B1E3D"/>
      <rect x="0" y="165" width="1400" height="10" fill="url(#bottomGoldBar)"/>
    </svg>';
    $bannerDataUri = 'data:image/svg+xml;base64,' . base64_encode($bannerSvg);
@endphp
<div style="font-family: dejavusans, sans-serif; width: 100%; background-image: url('{{ $bannerDataUri }}'); background-image-resize: 6; background-repeat: no-repeat; background-position: center center; padding: 4px 8px 13px 4px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td width="19%" style="vertical-align: middle; text-align: left; padding-right: 6px;">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="Logo" style="height: 66px; width: auto; max-width: 190px;" />
                @endif
            </td>
            <td width="2%" style="vertical-align: middle; text-align: center; padding: 0 3px;">
                <table align="center" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="border-left: 1.4pt solid #C49724; height: 52px; width: 1px; font-size: 1pt;">&nbsp;</td>
                    </tr>
                </table>
            </td>
            <td width="45%" style="vertical-align: middle; text-align: left; padding-left: 8px; padding-right: 6px; line-height: 1.25;">
                <div style="font-size: 9pt; font-weight: bold; color: #C49724; letter-spacing: 0.4px; text-transform: uppercase;">
                    {{ strtoupper($projectName ?: ($activeProjectName ?? 'All Projects')) }}
                </div>
                <div style="font-size: 12.5pt; font-weight: bold; color: #0F172A; letter-spacing: 0.25px; text-transform: uppercase; margin-top: 1px;">
                    {{ strtoupper($reportTitle) }}
                </div>
                @if(!empty($projectAddress))
                    <table cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-top: 3px;">
                        <tr>
                            <td style="vertical-align: middle; padding-right: 4px; width: 11px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="12" viewBox="0 0 24 28">
                                    <path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 16 12 16s12-7.5 12-16C24 5.37 18.63 0 12 0zm0 16.5c-2.49 0-4.5-2.01-4.5-4.5S9.51 7.5 12 7.5s4.5 2.01 4.5 4.5-2.01 4.5-4.5 4.5z" fill="#C49724"/>
                                </svg>
                            </td>
                            <td style="vertical-align: middle; font-size: 7.2pt; color: #334155;">
                                {{ $projectAddress }}
                            </td>
                        </tr>
                    </table>
                @endif
                @if(!empty($projectPhone) || !empty($projectEmail))
                    <div style="font-size: 6.8pt; color: #475569; margin-top: 1.5px;">
                        @if(!empty($projectPhone))
                            <span><strong style="color: #1E293B;">Ph:</strong> {{ $projectPhone }}</span>
                        @endif
                        @if(!empty($projectPhone) && !empty($projectEmail))
                            <span style="color: #C49724; font-weight: bold;"> &nbsp;&bull;&nbsp; </span>
                        @endif
                        @if(!empty($projectEmail))
                            <span><strong style="color: #1E293B;">Email:</strong> {{ $projectEmail }}</span>
                        @endif
                    </div>
                @endif
            </td>
            <td width="34%" style="vertical-align: middle; text-align: right;">&nbsp;</td>
        </tr>
    </table>
</div>
