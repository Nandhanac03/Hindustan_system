<div style="border-bottom: 2px solid #A38C29; padding-bottom: 6px; font-family: dejavusans, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td width="30%" style="vertical-align: middle; text-align: left;">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="Logo" style="height: 68px; width: auto; max-width: 230px;" />
                @endif
            </td>
            <td width="20%" style="vertical-align: middle; text-align: center;"></td>
            <td width="50%" style="vertical-align: middle; text-align: right; line-height: 1.35;">
                <div style="font-size: 11.5pt; font-weight: bold; color: #17365D; letter-spacing: 0.4px; text-transform: uppercase;">
                    {{ strtoupper($projectName ?: ($activeProjectName ?? 'All Projects')) }} - {{ strtoupper($reportTitle) }}
                </div>
                @if(!empty($filterSummary))
                    <div style="font-size: 7.5pt; font-weight: bold; color: #334155; margin-top: 2px;">
                        {{ $filterSummary }}
                    </div>
                @endif
                @if(!empty($projectAddress))
                    <div style="font-size: 7.2pt; color: #475569; margin-top: 2px;">
                        {{ $projectAddress }}
                    </div>
                @endif
                @if(!empty($projectPhone) || !empty($projectEmail))
                    <div style="font-size: 7.2pt; color: #475569; margin-top: 1px;">
                        @if(!empty($projectPhone))
                            <span>Ph: {{ $projectPhone }}</span>
                        @endif
                        @if(!empty($projectPhone) && !empty($projectEmail))
                            <span> &nbsp;|&nbsp; </span>
                        @endif
                        @if(!empty($projectEmail))
                            <span>Email: {{ $projectEmail }}</span>
                        @endif
                    </div>
                @endif
            </td>
        </tr>
    </table>
</div>
