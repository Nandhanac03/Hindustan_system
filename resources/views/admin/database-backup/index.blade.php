@extends('layouts.erp')

@section('title', 'Database Backup')
@section('page_title', 'Database Backup (Super Admin)')

@section('content')
<div class="space-y-6" x-data="databaseBackupApp()">
    <!-- Top Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider">Super Admin Only</span>
                <span class="text-xs font-mono text-slate-400">DB: {{ $databaseName }}</span>
            </div>
            <h2 class="text-lg font-black text-slate-900 mt-1">Database Backup &amp; Server Archive</h2>
            <p class="text-xs text-slate-500">Export full database or individual tables to your local computer, or store in a server backup folder and download.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-center">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tables</div>
                <div class="text-base font-black text-slate-900">{{ count($tables) }}</div>
            </div>
            <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-center">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Server Folders</div>
                <div class="text-base font-black text-slate-900" x-text="folders.length"></div>
            </div>
            <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-center">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Stored Backups</div>
                <div class="text-base font-black text-[#a38c29]" x-text="files.length"></div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Backup Configuration -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-5">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">1. Select Backup Scope</h3>
                    <span class="text-[11px] font-semibold text-slate-500" x-text="scope === 'full' ? 'All {{ count($tables) }} tables selected' : selectedTables.length + ' table(s) selected'"></span>
                </div>

                <!-- Scope Toggle -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="button" @click="scope = 'full'"
                            :class="scope === 'full' ? 'border-[#a38c29] bg-[#a38c29]/10 text-slate-900 ring-2 ring-[#a38c29]/25' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'"
                            class="p-4 rounded-xl border text-left transition">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider">Full Database Backup</span>
                            <span class="w-2.5 h-2.5 rounded-full" :class="scope === 'full' ? 'bg-[#a38c29]' : 'bg-slate-300'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Export all {{ count($tables) }} tables with structure &amp; data.</p>
                    </button>

                    <button type="button" @click="scope = 'individual'"
                            :class="scope === 'individual' ? 'border-[#a38c29] bg-[#a38c29]/10 text-slate-900 ring-2 ring-[#a38c29]/25' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'"
                            class="p-4 rounded-xl border text-left transition">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider">Individual Table Backup</span>
                            <span class="w-2.5 h-2.5 rounded-full" :class="scope === 'individual' ? 'bg-[#a38c29]' : 'bg-slate-300'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Pick one or more specific tables to export.</p>
                    </button>
                </div>

                <!-- Individual Tables Selector -->
                <div x-show="scope === 'individual'" x-cloak class="space-y-3 pt-1">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <input type="text" x-model="tableSearch" placeholder="Search table name..."
                               class="w-full sm:w-64 px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#a38c29] focus:outline-none">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="selectAllFiltered()" class="px-2.5 py-1.5 text-[11px] font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">Select All</button>
                            <button type="button" @click="selectedTables = []" class="px-2.5 py-1.5 text-[11px] font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">Clear</button>
                        </div>
                    </div>

                    <div class="max-h-64 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100">
                        <template x-for="tbl in filteredTables()" :key="tbl.name">
                            <label class="flex items-center justify-between px-3 py-2 hover:bg-slate-50 cursor-pointer text-xs">
                                <span class="flex items-center gap-2.5">
                                    <input type="checkbox" :value="tbl.name" x-model="selectedTables"
                                           class="rounded border-slate-300 text-[#a38c29] focus:ring-[#a38c29]">
                                    <span class="font-mono font-semibold text-slate-800" x-text="tbl.name"></span>
                                </span>
                                <span class="text-[11px] text-slate-400 font-medium">
                                    <span x-text="tbl.rows"></span> rows · <span x-text="tbl.size_human"></span>
                                </span>
                            </label>
                        </template>
                    </div>
                </div>

                <!-- Delivery & Folder Section -->
                <div class="border-t border-slate-100 pt-4 space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">2. Choose Storage &amp; Download Mode</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="delivery = 'local'"
                                :class="delivery === 'local' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                                class="px-4 py-3 rounded-xl border text-left transition">
                            <div class="text-xs font-black">Local Download</div>
                            <div class="text-[10px] opacity-80 mt-0.5">Download SQL directly to your PC</div>
                        </button>

                        <button type="button" @click="delivery = 'server'"
                                :class="delivery === 'server' ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                                class="px-4 py-3 rounded-xl border text-left transition">
                            <div class="text-xs font-black">Save to Server Folder</div>
                            <div class="text-[10px] opacity-85 mt-0.5">Store backup in server folder (download anytime from list)</div>
                        </button>
                    </div>

                    <!-- Default Server Backup Folder -->
                    <div x-show="delivery === 'server'" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Server Backup Folder</label>
                        <select x-model="selectedFolder" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800">
                            <option value="">Default (storage/app/database-backups)</option>
                            <template x-for="f in folders" :key="f">
                                <option :value="f" x-text="f"></option>
                            </template>
                        </select>
                        <p class="text-[10px] text-slate-500">Backups are stored in <span class="font-mono font-semibold">storage/app/database-backups</span> (created automatically if missing) and listed on the right for download.</p>
                    </div>

                    <!-- Generate Button -->
                    <div class="pt-1 flex justify-end">
                        <button type="button" @click="runBackup()" :disabled="isGenerating"
                                class="px-6 py-3 rounded-xl bg-[#a38c29] hover:bg-[#8d7922] disabled:opacity-60 text-white font-black text-xs uppercase tracking-wider shadow-md transition flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span x-text="isGenerating ? 'Generating Backup...' : (delivery === 'local' ? 'Download SQL Backup' : 'Save Backup to Server')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Stored Server Backups -->
        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Server Stored Backups</h3>
                    <span class="text-[11px] font-bold text-slate-400" x-text="files.length + ' file(s)'"></span>
                </div>

                <div class="space-y-2.5 max-h-[520px] overflow-y-auto pr-1">
                    <template x-if="files.length === 0">
                        <div class="py-10 text-center text-xs text-slate-400 italic">No backup files stored on server yet.</div>
                    </template>

                    <template x-for="f in files" :key="f.folder + '/' + f.name">
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold" x-text="f.folder"></span>
                                    <span class="text-[10px] text-slate-400 font-medium" x-text="f.size_human"></span>
                                </div>
                                <div class="text-xs font-mono font-bold text-slate-800 truncate mt-1" x-text="f.name" :title="f.name"></div>
                                <div class="text-[10px] text-slate-400 mt-0.5" x-text="f.created_at"></div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a :href="f.download_url"
                                   class="p-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 transition" title="Download SQL File">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                                <button type="button" @click="deleteFile(f)"
                                        class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition" title="Delete Backup">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Direct Local Browser Download -->
    <form x-ref="localDownloadForm" method="POST" action="{{ route('admin.database-backup.generate') }}" class="hidden">
        @csrf
        <input type="hidden" name="scope" :value="scope">
        <input type="hidden" name="delivery" value="local">
        <template x-for="tbl in selectedTables" :key="tbl">
            <input type="hidden" name="tables[]" :value="tbl">
        </template>
    </form>
</div>

<script>
function databaseBackupApp() {
    return {
        tables: @json($tables),
        folders: @json($folders),
        files: @json($backupFiles),
        scope: 'full',
        delivery: 'server',
        tableSearch: '',
        selectedTables: [],
        selectedFolder: '',
        isGenerating: false,

        csrf() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },

        filteredTables() {
            const q = (this.tableSearch || '').trim().toLowerCase();
            if (!q) return this.tables;
            return this.tables.filter(t => t.name.toLowerCase().includes(q));
        },

        selectAllFiltered() {
            const names = this.filteredTables().map(t => t.name);
            const merged = new Set([...this.selectedTables, ...names]);
            this.selectedTables = Array.from(merged);
        },

        notifySuccess(title, badge, subtitle, text) {
            if (window.showSuccessModal) {
                window.showSuccessModal(title, badge, subtitle, text);
            } else {
                alert(text);
            }
        },

        async runBackup() {
            if (this.scope === 'individual' && this.selectedTables.length === 0) {
                alert('Please select at least one table for individual backup.');
                return;
            }

            if (this.delivery === 'local') {
                this.isGenerating = true;
                try {
                    const res = await fetch("{{ route('admin.database-backup.generate') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/sql, application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrf()
                        },
                        body: JSON.stringify({
                            scope: this.scope,
                            tables: this.selectedTables,
                            delivery: 'local'
                        })
                    });
                    if (!res.ok) {
                        const errText = await res.text();
                        let msg = 'Failed to generate local backup.';
                        try { msg = JSON.parse(errText).message || msg; } catch (_) {}
                        alert(msg);
                        return;
                    }
                    const disposition = res.headers.get('Content-Disposition') || '';
                    const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/i);
                    const filename = match ? match[1].replace(/['"]/g, '') : `database_backup_${Date.now()}.sql`;
                    const blob = await res.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    window.URL.revokeObjectURL(url);
                    this.notifySuccess('Backup Downloaded!', 'Local Download', 'Your SQL backup file has been downloaded.', `Downloaded ${filename} to your computer.`);
                } finally {
                    this.isGenerating = false;
                }
                return;
            }

            this.isGenerating = true;
            try {
                const res = await fetch("{{ route('admin.database-backup.generate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrf()
                    },
                    body: JSON.stringify({
                        scope: this.scope,
                        tables: this.selectedTables,
                        delivery: this.delivery,
                        folder: this.selectedFolder
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    alert(data.message || 'Failed to generate backup.');
                    return;
                }
                this.folders = data.folders || this.folders;
                this.files = data.files || this.files;
                this.notifySuccess('Backup Completed!', 'SQL Saved', 'Database backup generated successfully.', data.message);
            } finally {
                this.isGenerating = false;
            }
        },

        async deleteFile(fileObj) {
            if (!confirm(`Delete backup file "${fileObj.name}"?`)) return;
            const res = await fetch("{{ route('admin.database-backup.destroy') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrf()
                },
                body: JSON.stringify({
                    folder: fileObj.folder === 'root' ? '' : fileObj.folder,
                    file: fileObj.name
                })
            });
            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'Failed to delete backup.');
                return;
            }
            this.folders = data.folders || this.folders;
            this.files = data.files || this.files;
            this.notifySuccess('Backup Deleted!', 'Removed', 'Server backup file removed.', data.message);
        }
    };
}
</script>
@endsection
