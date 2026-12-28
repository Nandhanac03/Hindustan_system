<div style="border-top: 1.5px solid #A38C29; padding-top: 4px; font-family: dejavusans, sans-serif; font-size: 7.5pt; color: #64748B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td width="75%" style="text-align: left; color: #475569;">
                {{ $copyrightText ?? (($activeProjectName ?? 'Project') . ' © ' . date('Y') . '. All rights reserved.') }}
            </td>
            <td width="25%" style="text-align: right; font-weight: bold; color: #17365D;">
                Page {PAGENO} of {nbpg}
            </td>
        </tr>
    </table>
</div>
