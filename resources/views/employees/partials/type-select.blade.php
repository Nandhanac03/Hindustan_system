@php
    $modelExpr = $modelExpr ?? 'addEmployeeTypeId';
    $listExpr = $listExpr ?? 'employeeTypes';
@endphp

<div class="relative"
     x-data="{
         open: false,
         search: '',
         get selectedTypeObj() {
             return ({{ $listExpr }} || []).find(t => String(t.id) === String({{ $modelExpr }})) || null;
         },
         get filteredTypes() {
             const q = (this.search || '').toLowerCase().trim();
             if (!q) return {{ $listExpr }} || [];
             return ({{ $listExpr }} || []).filter(t => t.name && t.name.toLowerCase().includes(q));
         },
         pickType(id) {
             {{ $modelExpr }} = id ? String(id) : '';
             this.open = false;
             this.search = '';
         }
     }"
     @click.outside="open = false">
    <input type="hidden" name="employee_type_id" :value="{{ $modelExpr }}">

    <button type="button"
            @click="open = !open; if (open) { $nextTick(() => $refs.typeSearchInput?.focus()); }"
            :class="open ? 'active' : ''"
            class="erp-dropdown-trigger">
        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
            <svg class="w-3.5 h-3.5 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="truncate"
                  :class="selectedTypeObj ? 'font-bold text-slate-900' : 'font-semibold text-slate-400'"
                  x-text="selectedTypeObj ? selectedTypeObj.name : 'Search & Select Type...'"></span>
        </div>
        <div class="flex items-center gap-1 shrink-0 ml-1.5">
            <template x-if="selectedTypeObj">
                <span @click.stop="pickType('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Type">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </span>
            </template>
            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-1"
         class="erp-dropdown-popover z-[100]"
         style="display: none;">
        <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
            <div class="relative">
                <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       x-model="search"
                       x-ref="typeSearchInput"
                       placeholder="Search employee type..."
                       @keydown.escape.stop="open = false"
                       class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                <template x-if="search">
                    <button type="button" @click="search = ''; $refs.typeSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </template>
            </div>
        </div>

        <div class="overflow-y-auto flex-1 p-1.5 space-y-0.5">
            <button type="button" @click="pickType('')"
                    :class="!{{ $modelExpr }} ? 'bg-slate-100 text-slate-800 font-bold' : 'hover:bg-slate-50 text-slate-500'"
                    class="w-full px-3 py-2 text-left text-xs rounded-xl transition flex items-center justify-between cursor-pointer font-semibold">
                <span>— None / Unassigned —</span>
            </button>
            <template x-for="t in filteredTypes" :key="t.id">
                <button type="button"
                        @click="pickType(t.id)"
                        :class="String({{ $modelExpr }}) === String(t.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700 font-semibold'"
                        class="w-full px-3 py-2 text-left text-xs rounded-xl transition flex items-center justify-between gap-2 cursor-pointer">
                    <span class="truncate" x-text="t.name"></span>
                    <template x-if="String({{ $modelExpr }}) === String(t.id)">
                        <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    </template>
                </button>
            </template>
            <template x-if="filteredTypes.length === 0">
                <div class="px-3 py-3 text-center text-[11px] text-slate-400 italic">No matching type</div>
            </template>
        </div>
    </div>
</div>
