<div style="border-top: 1px solid #CBD5E1; padding-top: 4px; font-family: dejavusans, sans-serif; font-size: 7.5pt; color: #64748B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td width="25%" style="text-align: left;"></td>
            <td width="50%" style="text-align: center; color: #475569;">
                {{ $copyrightText ?? (($activeProjectName ?? 'Project') . ' © ' . date('Y') . '. All rights reserved.') }}
            </td>
            <td width="25%" style="text-align: right; font-weight: bold; color: #17365D;">
                Page {PAGENO} of {nbpg}
            </td>
        </tr>
    </table>
</div>
