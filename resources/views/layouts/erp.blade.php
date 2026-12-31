<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HindustanERP - {{ $title ?? 'Management Portal' }}</title>
    
    <script>
        (function() {
            var saved = localStorage.getItem('erp-font-size');
            var isCustom = localStorage.getItem('erp-font-size-custom');
            if (!isCustom) {
                saved = '112.5%';
                localStorage.setItem('erp-font-size', '112.5%');
            }
            document.documentElement.style.fontSize = saved || '112.5%';

            if (window.location.pathname.endsWith('/dashboard') || (document.referrer && document.referrer.indexOf('/login') !== -1)) {
                window.history.pushState(null, '', window.location.href);
                window.addEventListener('popstate', function () {
                    window.history.pushState(null, '', window.location.href);
                });
            }
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        })();
    </script>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tabasco.css') }}?v=50.0">
    
    {{-- CKEditor 5 — Rich Text Editor for description/narration fields --}}
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        [x-cloak] { display: none !important; }
        @page {
            margin: 0mm;
        }
        #sidebar-nav,
        #sidebar-nav a,
        #sidebar-nav button,
        #sidebar-nav span,
        #sidebar-nav p,
        #sidebar-nav div {
            font-weight: 500 !important;
            color: #000000 !important;
        }
        #sidebar-nav a.active,
        #sidebar-nav a[class*="bg-[#a38c29]"],
        #sidebar-nav a.active span,
        #sidebar-nav a[class*="bg-[#a38c29]"] span {
            color: #ffffff !important;
        }
        #sidebar-nav svg {
            color: #000000;
        }
        #sidebar-nav a.active svg,
        #sidebar-nav a[class*="bg-[#a38c29]"] svg {
            color: #ffffff !important;
        }
    </style>
    <script>
        window.__ERP_LOCK_IN_PERIOD__ = @json(\App\Models\LockInPeriod::jsConfig());
        window.isErpDateLocked = function (dateStr, scope = 'financial') {
            const cfg = window.__ERP_LOCK_IN_PERIOD__;
            if (!cfg || !cfg.active || !cfg.lock_from_date) return false;
            if (scope === 'all' && cfg.lock_type !== 'all') return false;
            if (!dateStr) return scope === 'all';
            const clean = String(dateStr).trim().split('T')[0].split(' ')[0];
            if (!/^\d{4}-\d{2}-\d{2}$/.test(clean)) return false;
            return clean <= cfg.lock_from_date;
        };
    </script>
</head>
<body class="h-full bg-slate-50 text-slate-900" 
      x-data="{ 
          sidebarOpen: false, 
          openSettingsModal: false,
          openHeaderSettings: false,
          openChangePasswordModal: false,
          fontSize: (function() {
              var saved = localStorage.getItem('erp-font-size');
              var isCustom = localStorage.getItem('erp-font-size-custom');
              if (!isCustom) {
                  saved = '112.5%';
                  localStorage.setItem('erp-font-size', '112.5%');
              }
              return saved || '112.5%';
          })()
      }" 
      x-init="
          $watch('fontSize', val => { 
              document.documentElement.style.fontSize = val; 
              localStorage.setItem('erp-font-size', val); 
              localStorage.setItem('erp-font-size-custom', '1');
          }); 
          document.documentElement.style.fontSize = fontSize;
      ">

    <!-- Mobile Sidebar Backdrop -->

    <!-- Sidebar Container -->
    <aside class="fixed inset-y-0 left-0 z-50 flex w-44 flex-col bg-white text-slate-800 border-r border-slate-200/80 transition-transform duration-300 transform lg:translate-x-0"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        
        <!-- Brand Header -->
        <div class="flex items-center justify-center h-24 bg-white border-b border-slate-100 px-3 py-2">
            <img
                src="{{ asset('img/logo-tabasco.png') }}?v=2.0"
                alt="Tabasco Human Capital"
                class="h-16 w-auto max-w-full object-contain"
            >
        </div>

        <!-- Navigation -->
        <nav id="sidebar-nav" class="flex-1 px-1.5 py-3 space-y-1 overflow-y-auto">

        <!-- 📊 Executive Dashboard -->
        @if(auth()->user()->canViewModule('dashboard.view'))
        <a href="{{ route('dashboard') }}" class="nav-item flex items-center gap-2 px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 transition-colors {{ Request::routeIs('dashboard') ? 'active text-white' : 'text-white/90' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
            </svg>
            <span>Dashboard</span>
        </a>
        @endif

        <!-- 🏗️ Projects & Configuration -->
        @if(auth()->user()->canAccessAnySubModule(['projects.manage', 'units.manage', 'partners.manage']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Projects & Configuration</p>
        
        <div x-data="{ openProjects: {{ Request::routeIs('projects.*') || Request::routeIs('units.*') || Request::routeIs('partners.*') ? 'true' : 'false' }} }" class="space-y-1">
            <button @click="openProjects = !openProjects" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('projects.*') || Request::routeIs('units.*') || Request::routeIs('partners.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2M5 21H3m16 0h-3.5M9 7h1m5 0h1M9 11h1m5 0h1M9 15h1m5 0h1M9 19h1m5 0h1"/>
                    </svg>
                    <span>Project Masters</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openProjects ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openProjects" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('projects.manage'))
                <a href="{{ route('projects.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('projects.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Projects
                </a>
                @endif
                @if(auth()->user()->canViewModule('units.manage'))
                <a href="{{ route('units.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('units.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Unit Master
                </a>
                @endif
                @if(auth()->user()->canViewModule('partners.manage'))
                <a href="{{ route('partners.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('partners.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Partner Management
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🏠 Sales & Property Management -->
        @if(auth()->user()->canAccessAnySubModule(['sales.create', 'sales.view', 'rate-revision.view', 'unit-matrix.view', 'sales.return', 'sales.exchange', 'reports.sales_return', 'reports.exchange', 'cancellation.additional']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Sales & Booking</p>
        
        @if(auth()->user()->canAccessAnySubModule(['sales.create', 'sales.view', 'rate-revision.view', 'unit-matrix.view']))
        <div x-data="{ openSalesProperty: {{ Request::routeIs('sales.*') && request('tab') !== 'sale-return' && request('tab') !== 'exchange' || (Request::routeIs('reports.availability')) || Request::routeIs('cancellation-additional-work.*') ? 'true' : 'false' }} }" class="space-y-1">
            <button @click="openSalesProperty = !openSalesProperty" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('sales.*') && request('tab') !== 'sale-return' && request('tab') !== 'exchange' || (Request::routeIs('reports.availability')) || Request::routeIs('cancellation-additional-work.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>Sales Desk</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openSalesProperty ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openSalesProperty" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('sales.create'))
                <a href="{{ route('sales.index', ['action' => 'add']) }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('sales.index') && request('action') === 'add' ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    New Booking
                </a>
                @endif
                @if(auth()->user()->canViewModule('sales.view'))
                <a href="{{ route('sales.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('sales.index') && !request('action') && !request('tab') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Sales Register
                </a>
                @endif
                @if(auth()->user()->canViewModule('rate-revision.view'))
                <a href="{{ route('rate-revision.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('rate-revision.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Unit Rate History
                </a>
                @endif
                @if(auth()->user()->canViewModule('unit-matrix.view'))
                <a href="{{ route('unit-matrix.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('unit-matrix.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Availability Grid
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🔄 Property Transfer & Exchange -->
        @if(auth()->user()->canAccessAnySubModule(['sales.return', 'sales.exchange', 'reports.sales_return', 'reports.exchange', 'cancellation.additional']))
        <div x-data="{ openTransfer: {{ (Request::routeIs('sales.index') && (request('tab') === 'sale-return' || request('tab') === 'exchange')) || Request::routeIs('reports.sales_return') || Request::routeIs('reports.exchange_report') || Request::routeIs('cancellation-additional-work.index') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openTransfer = !openTransfer" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ (Request::routeIs('sales.index') && (request('tab') === 'sale-return' || request('tab') === 'exchange')) || Request::routeIs('reports.sales_return') || Request::routeIs('reports.exchange_report') || Request::routeIs('cancellation-additional-work.index') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span>Returns & Cancellations</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openTransfer ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openTransfer" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('sales.return'))
                <a href="{{ route('sales.index', ['tab'=>'sale-return']) }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ request('tab') === 'sale-return' ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Sales Return
                </a>
                @endif
                @if(auth()->user()->canViewModule('sales.exchange'))
                <a href="{{ route('sales.index', ['tab'=>'exchange']) }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ request('tab') === 'exchange' ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Unit Exchange
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.sales_return'))
                <a href="{{ route('reports.sales_return') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.sales_return') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Cancel Report
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.exchange'))
                <a href="{{ route('reports.exchange_report') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.exchange_report') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Exchange Report
                </a>
                @endif
                @if(auth()->user()->canViewModule('cancellation.additional'))
                <a href="{{ route('cancellation-additional-work.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('cancellation-additional-work.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Additional Billing
                </a>
                @endif
            </div>
        </div>
        @endif
        @endif

        <!-- 💳 Customer Management & Collections -->
        @if(auth()->user()->canAccessAnySubModule(['customers.manage', 'customers.ledger', 'emi.schedules', 'cheque.entry', 'cheque.realize', 'reports.collections']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Customer & Collections</p>
        
        <div x-data="{ openCustomerColls: {{ Request::routeIs('customers.*') || Request::routeIs('reports.customer_ledger') || Request::routeIs('receipt-management.*') || Request::routeIs('receipts.allocated-to-others') || Request::routeIs('emi-collections.*') || Request::routeIs('reports.emi_collections') || Request::routeIs('cheque-realization.*') ? 'true' : 'false' }} }" class="space-y-1">
            <button @click="openCustomerColls = !openCustomerColls" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('customers.*') || Request::routeIs('reports.customer_ledger') || Request::routeIs('receipt-management.*') || Request::routeIs('receipts.allocated-to-others') || Request::routeIs('emi-collections.*') || Request::routeIs('reports.emi_collections') || Request::routeIs('cheque-realization.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Customer Portal</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openCustomerColls ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openCustomerColls" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('customers.manage'))
                <a href="{{ route('customers.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('customers.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Customer Directory
                </a>
                @endif
                @if(auth()->user()->canViewModule('customers.ledger'))
                <a href="{{ route('reports.customer_ledger') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.customer_ledger') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Customer Ledger
                </a>
                @endif
                @if(auth()->user()->canViewModule('emi.schedules'))
                <a href="{{ route('emi-collections.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('emi-collections.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Payment Milestone
                </a>
                @endif
                @if(auth()->user()->canViewModule('cheque.entry'))
                <a href="{{ route('cheque-receipt-entry.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('cheque-receipt-entry.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Payment Receipts
                </a>
                @endif
                @if(auth()->user()->canViewModule('cheque.realize'))
                <a href="{{ route('cheque-realization.queue') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('cheque-realization.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Cheque Realization
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.collections'))
                <a href="{{ route('reports.collection_forecast') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.collection_forecast') || Request::routeIs('emi-collections.outstanding') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Collection Insights
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🛠️ Contractor Operations (RA Bills) -->
        @if(auth()->user()->canAccessAnySubModule(['contractors.manage', 'ra-bills.create', 'ra-bills.verify', 'ra-bills.payout', 'ra-bills.ledger', 'brokers.manage', 'brokers.ledger', 'brokers.payout', 'petty-cash.categories', 'petty-cash.contra', 'petty-cash.daily', 'petty-cash.report', 'dms.view', 'dms.upload', 'dms.categories', 'dms.types', 'site-expense.categories', 'site-expense.view', 'site-expense.payout', 'vendors.manage']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Contractor Operations</p>

        @if(auth()->user()->canAccessAnySubModule(['contractors.manage', 'ra-bills.create', 'ra-bills.verify', 'ra-bills.payout', 'ra-bills.ledger']))
        <div x-data="{ 
            openContractors: {{ Request::routeIs('contractors.*') || Request::routeIs('suppliers.*') || Request::routeIs('expenses.ra-bills.*') || Request::routeIs('reports.supplier_contractor') || Request::routeIs('site-expenses.*') ? 'true' : 'false' }},
            isNewRaBillModalOpen: {{ (!session('success') && Request::routeIs('expenses.ra-bills.*') && (request('new') == '1' || request('create') == '1' || request('action') == 'new' || $errors->has('ra_bill_number') || $errors->has('contractor_id') || $errors->has('gross_amount'))) ? 'true' : 'false' }}
        }" 
        @ra-bill-modal-state.window="isNewRaBillModalOpen = !!$event.detail.isOpen"
        @open-new-ra-bill.window="isNewRaBillModalOpen = true"
        @close-new-ra-bill.window="isNewRaBillModalOpen = false"
        class="space-y-1">
            <button @click="openContractors = !openContractors" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('contractors.*') || Request::routeIs('suppliers.*') || Request::routeIs('expenses.ra-bills.*') || Request::routeIs('reports.supplier_contractor') || Request::routeIs('site-expenses.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Contractor Desk</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openContractors ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openContractors" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('contractors.manage'))
                <a href="{{ route('contractors.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('contractors.*') || Request::routeIs('suppliers.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Contractor
                </a>
                @endif
                @if(auth()->user()->canViewModule('ra-bills.create'))
                 <a href="{{ route('expenses.ra-bills.verification', ['new' => 1]) }}" 
                    @if(Request::routeIs('expenses.ra-bills.verification') || Request::routeIs('expenses.ra-bills.index'))
                        @click.prevent="isNewRaBillModalOpen = true; window.dispatchEvent(new CustomEvent('open-new-ra-bill'))"
                    @endif
                    :class="isNewRaBillModalOpen ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white'"
                    class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200">
                   New RA Bill 
                </a>
                @endif

                @if(auth()->user()->canViewModule('ra-bills.verify'))
                <a href="{{ route('expenses.ra-bills.verification') }}" 
                    @if(Request::routeIs('expenses.ra-bills.verification') || Request::routeIs('expenses.ra-bills.index'))
                        @click="if(isNewRaBillModalOpen) { $event.preventDefault(); window.dispatchEvent(new CustomEvent('close-new-ra-bill')); isNewRaBillModalOpen = false; }"
                    @endif
                    :class="(!isNewRaBillModalOpen && {{ Request::routeIs('expenses.ra-bills.verification') || Request::routeIs('expenses.ra-bills.index') ? 'true' : 'false' }}) ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white'"
                    class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200">
                    RA Bill Verification
                </a>
                @endif

                @if(auth()->user()->canViewModule('ra-bills.payout'))
                <a href="{{ route('expenses.ra-bills.payment-release') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('expenses.ra-bills.payment-release') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Contractor Payout
                </a>
                @endif

                @if(auth()->user()->canViewModule('ra-bills.ledger'))
                <a href="{{ route('expenses.ra-bills.ledger') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('expenses.ra-bills.ledger') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Contractor Ledger 
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🤝 Agents & Brokerage -->
        @if(auth()->user()->canAccessAnySubModule(['brokers.manage', 'brokers.ledger', 'brokers.payout']))
        <div x-data="{ openBrokers: {{ Request::routeIs('brokers.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openBrokers = !openBrokers" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('brokers.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span>Brokerage</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openBrokers ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openBrokers" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('brokers.manage'))
                <a href="{{ route('brokers.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('brokers.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Broker Master
                </a>
                @endif
                @if(auth()->user()->canViewModule('brokers.ledger'))
                <a href="{{ route('brokers.commission-ledger') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('brokers.commission-ledger') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                   Broker Ledger
                </a>
                @endif
                @if(auth()->user()->canViewModule('brokers.payout'))
                <a href="{{ route('brokers.payable-report') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('brokers.payable-report') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Broker Payout
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 💵 Petty Cash -->
        @if(auth()->user()->canAccessAnySubModule(['petty-cash.categories', 'petty-cash.contra', 'petty-cash.daily', 'petty-cash.report']))
        <div x-data="{ openPettyCash: {{ Request::routeIs('reports.petty_cash') || Request::routeIs('petty-cash.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openPettyCash = !openPettyCash" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('reports.petty_cash') || Request::routeIs('petty-cash.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Petty Cash</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openPettyCash ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openPettyCash" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('petty-cash.categories'))
                <a href="{{ route('categories.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('categories.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Categories
                </a>
                @endif
                
                @if(auth()->user()->canViewModule('petty-cash.contra'))
                <a href="{{ route('petty-cash.contra-withdrawal') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('petty-cash.contra-withdrawal') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Cash Withdrawals
                </a>
                @endif
                @if(auth()->user()->canViewModule('petty-cash.daily'))
                <a href="{{ route('petty-cash.daily-site-expenses') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('petty-cash.daily-site-expenses') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Daily Expense
                </a>
                @endif

                @if(auth()->user()->canViewModule('petty-cash.report'))
                <a href="{{ route('petty-cash.balance-register') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('petty-cash.balance-register') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Petty Cash Report
                </a>
                @endif
                <!-- <a href="{{ route('reports.petty_cash.reports') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.petty_cash.reports') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Petty Cash Report
                </a> -->
            </div>
        </div>
        @endif

        <!-- 📂 Document Management (DMS) -->
        @if(auth()->user()->canAccessAnySubModule(['dms.view', 'dms.upload', 'dms.categories', 'dms.types']))
        <div x-data="{ openDMS: {{ Request::routeIs('dms.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openDMS = !openDMS" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('dms.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Document Management</span>
                </div>
                <svg :class="openDMS ? 'rotate-90' : ''" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div x-show="openDMS" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('dms.view'))
                <a href="{{ route('dms.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('dms.index') && !request('upload') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Document Repository
                </a>
                @endif
                @if(auth()->user()->canViewModule('dms.upload'))
                <a href="{{ route('dms.index', ['upload' => 1]) }}" 
                   @if(Request::routeIs('dms.index'))
                       @click.prevent="window.dispatchEvent(new CustomEvent('open-dms-upload'))"
                   @endif
                   class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('dms.index') && request('upload') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Upload Document
                </a>
                @endif
                @if(auth()->user()->canViewModule('dms.categories'))
                <a href="{{ route('dms.categories.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('dms.categories.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Document Categories
                </a>
                @endif
                @if(auth()->user()->canViewModule('dms.types'))
                <a href="{{ route('dms.document-types.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('dms.document-types.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Document Types
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🏢 Site Expense Operations -->
        @if(auth()->user()->canAccessAnySubModule(['site-expense.categories', 'site-expense.view', 'site-expense.payout', 'vendors.manage']))
        <div x-data="{ openSiteExpensesMenu: {{ Request::routeIs('site-expenses.') || Request::routeIs('vendors.') || Request::routeIs('reports.vendor_aging') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openSiteExpensesMenu = !openSiteExpensesMenu" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('site-expenses.') || Request::routeIs('vendors.') || Request::routeIs('reports.vendor_aging') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Site Expense</span>
                </div>
                <svg :class="openSiteExpensesMenu ? 'rotate-90' : ''" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div x-show="openSiteExpensesMenu" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('site-expense.categories'))
                 <a href="{{ route('site-expense-categories.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('site-expense-categories.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Expense Categories
                </a>
                @endif
                @if(auth()->user()->canViewModule('site-expense.view'))
                <a href="{{ route('site-expenses.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('site-expenses.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Site Expense
                </a>
                @endif
                @if(auth()->user()->canViewModule('site-expense.payout'))
                <a href="{{ route('site-expenses.payment-release') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('site-expenses.payment-release') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Expense Payout
                </a>
                @endif
                @if(auth()->user()->canViewModule('vendors.manage'))
                <a href="{{ route('vendors.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('vendors.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Vendor Master
                </a>
                @endif
                <!-- <a href="{{ route('reports.vendor_aging') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.vendor_aging') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Vendor Aging Report
                </a> -->
            </div>
        </div>
        @endif
        @endif

        <!-- 💰 Project Profitability & Costing -->
        @if(auth()->user()->canAccessAnySubModule(['partners.contributions', 'partners.ledger', 'partners.payout', 'reports.margins', 'company-bank.manage', 'treasury.dashboard', 'treasury.report', 'vouchers.contra', 'coa.manage', 'voucher-types.manage', 'reports.trial_balance', 'reports.profit_loss', 'reports.balance_sheet', 'reports.gst', 'office_admin_expenses.categories', 'office_admin_expenses.locations', 'office_admin_expenses.manage']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Finance & Analytics</p>
        
        @if(auth()->user()->canAccessAnySubModule(['partners.contributions', 'partners.ledger', 'partners.payout', 'reports.margins']))
        <div x-data="{ openProfitability: {{ Request::routeIs('partner-contributions.*') || Request::routeIs('reports.partner_statements') || Request::routeIs('reports.partner_outflow_ledger') || Request::routeIs('reports.project_costing_summary') || Request::routeIs('reports.revenue_cost_breakdown') || Request::routeIs('reports.project_margin_analysis') ? 'true' : 'false' }} }" class="space-y-1">
            <button @click="openProfitability = !openProfitability" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('partner-contributions.*') || Request::routeIs('reports.partner_statements') || Request::routeIs('reports.partner_outflow_ledger') || Request::routeIs('reports.project_costing_summary') || Request::routeIs('reports.revenue_cost_breakdown') || Request::routeIs('reports.project_margin_analysis') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                    </svg>
                    <span>Project Profitability</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openProfitability ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openProfitability" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('partners.contributions'))
                <a href="{{ route('partner-contributions.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('partner-contributions.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Partner Contribution
                </a>
                @endif
                @if(auth()->user()->canViewModule('partners.ledger'))
                <a href="{{ route('reports.partner_outflow_ledger') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.partner_outflow_ledger') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Partner Ledger
                </a>
                @endif
                @if(auth()->user()->canViewModule('partners.payout'))
                <a href="{{ route('reports.partner_statements') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.partner_statements') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Partner Payout
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.margins'))
                <a href="{{ route('reports.project_margin_analysis') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.project_margin_analysis') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Project Margin Analysis
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🏦 Bank & Treasury Management -->
        @if(auth()->user()->canAccessAnySubModule(['company-bank.manage', 'treasury.dashboard', 'treasury.report', 'vouchers.contra']))
        <div x-data="{ openTreasury: {{ Request::routeIs('treasury.*') || Request::routeIs('reports.cash_book') || Request::routeIs('reports.bank_reports') || Request::routeIs('vouchers.contra.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openTreasury = !openTreasury" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('treasury.*') || Request::routeIs('reports.cash_book') || Request::routeIs('reports.bank_reports') || Request::routeIs('vouchers.contra.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M4 18h16M6 18v-7m4 7v-7m4 7v-7m4 7v-7M4 10l8-6 8 6"/>
                    </svg>
                    <span>Bank & Treasury</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openTreasury ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openTreasury" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('company-bank.manage'))
                <a href="{{ route('company-bank-accounts.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('company-bank-accounts.*') ? 'bg-[#a38c29] text-white shadow-md font-bold active' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Company Bank
                </a>
                @endif
                @if(auth()->user()->canViewModule('treasury.dashboard'))
                <a href="{{ route('treasury.dashboard') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('treasury.dashboard') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Treasury Dashboard
                </a>
                @endif
                @if(auth()->user()->canViewModule('treasury.report'))
                <a href="{{ route('treasury.report') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('treasury.report') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Treasury Report
                </a>
                @endif
                <!-- <a href="{{ route('reports.cash_book') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.cash_book') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Cash Book
                </a> -->
                @if(auth()->user()->canViewModule('vouchers.contra'))
                <a href="{{ route('vouchers.contra.create') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('vouchers.contra.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Contra Transfers
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 📈 Accounting & Financial Reports (Restricted) -->
        @if(auth()->user()->canAccessAnySubModule(['coa.manage', 'voucher-types.manage', 'reports.trial_balance', 'reports.profit_loss', 'reports.balance_sheet', 'reports.gst']))
        <div x-data="{ openAccounting: {{ Request::routeIs('journal-vouchers.*') || Request::routeIs('opening-balances.*') || Request::routeIs('chart-of-accounts.*') || Request::routeIs('voucher-types.*') || Request::routeIs('reports.trial_balance') || Request::routeIs('reports.profit_loss') || Request::routeIs('reports.balance_sheet') || Request::routeIs('reports.gst_report') || Request::routeIs('reports.customer_ledger') || Request::routeIs('vouchers.ledger.index') || Request::routeIs('reports.audit_trail') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openAccounting = !openAccounting" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('journal-vouchers.*') || Request::routeIs('opening-balances.*') || Request::routeIs('chart-of-accounts.*') || Request::routeIs('voucher-types.*') || Request::routeIs('reports.trial_balance') || Request::routeIs('reports.profit_loss') || Request::routeIs('reports.balance_sheet') || Request::routeIs('reports.gst_report') || Request::routeIs('reports.customer_ledger') || Request::routeIs('vouchers.ledger.index') || Request::routeIs('reports.audit_trail') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                    </svg>
                    <span>Accounting Reports</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openAccounting ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openAccounting" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('coa.manage'))
                <a href="{{ route('chart-of-accounts.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('chart-of-accounts.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Chart of Accounts
                </a>
                @endif
                @if(auth()->user()->canViewModule('voucher-types.manage'))
                <a href="{{ route('voucher-types.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('voucher-types.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Voucher Types
                </a>
                @endif
                <!-- <a href="{{ route('opening-balances.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('opening-balances.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Opening Balance
                </a> -->
                <!-- <a href="{{ route('journal-vouchers.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('journal-vouchers.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Journal Vouchers
                </a> -->
                @if(auth()->user()->canViewModule('reports.trial_balance'))
                <a href="{{ route('reports.trial_balance') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.trial_balance') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Trial Balance
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.profit_loss'))
                <a href="{{ route('reports.profit_loss') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.profit_loss') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Profit & Loss
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.balance_sheet'))
                <a href="{{ route('reports.balance_sheet') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.balance_sheet') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Balance Sheet
                </a>
                @endif
                @if(auth()->user()->canViewModule('reports.gst'))
                <a href="{{ route('reports.gst_report') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.gst_report') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    GST Report
                </a>
                @endif
            </div>
        </div>
        @endif
        @endif

        <!-- 🏢 Office & Admin Expenses -->
        @if(auth()->user()->canAccessAnySubModule(['office_admin_expenses.categories', 'office_admin_expenses.locations', 'office_admin_expenses.manage']))
        <div x-data="{ openOfficeAdminMenu: {{ Request::routeIs('office-admin-expenses.*') || Request::routeIs('office-expense-categories.*') || Request::routeIs('office-locations.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openOfficeAdminMenu = !openOfficeAdminMenu" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('office-admin-expenses.*') || Request::routeIs('office-expense-categories.*') || Request::routeIs('office-locations.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Office &amp; Admin Expenses</span>
                </div>
                <svg :class="openOfficeAdminMenu ? 'rotate-90' : ''" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div x-show="openOfficeAdminMenu" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('office_admin_expenses.categories'))
                <a href="{{ route('office-expense-categories.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('office-expense-categories.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Office Expense Category
                </a>
                @endif
                @if(auth()->user()->canViewModule('office_admin_expenses.locations'))
                <a href="{{ route('office-locations.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('office-locations.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Office Location
                </a>
                @endif
                @if(auth()->user()->canViewModule('office_admin_expenses.manage'))
                <a href="{{ route('office-admin-expenses.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('office-admin-expenses.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Office &amp; Admin Expenses
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 💸 Loans & Debt Servicing -->
        @if(auth()->user()->canAccessAnySubModule(['bank.manage', 'loans.manage', 'loans.reports']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Loans & Debt Servicing</p>
        
        <div x-data="{ openLoansDebt: {{ Request::routeIs('loans.index') || Request::routeIs('loans.schedule') || Request::routeIs('loans.reports') || Request::routeIs('loan-disbursals.*') || Request::routeIs('bank.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openLoansDebt = !openLoansDebt" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('loans.index') || Request::routeIs('loans.schedule') || Request::routeIs('loans.reports') || Request::routeIs('loan-disbursals.*') || Request::routeIs('bank.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Loans & Debts</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openLoansDebt ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openLoansDebt" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('bank.manage'))
                <a href="{{ route('bank.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('bank.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Bank Master
                </a>
                @endif
                @if(auth()->user()->canViewModule('loans.manage'))
                <a href="{{ route('loans.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('loans.index') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Company Loans
                </a>
                @endif
                @if(auth()->user()->canViewModule('loans.reports'))
                <a href="{{ route('loans.reports') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('loans.reports') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Loan Outstanding Summary
                </a>
                @endif
            </div>
        </div>
        @endif

        {{-- 📊 Reports & Analytics (Legacy block commented out)
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Reports & Analytics</p>
        
        <div x-data="{ openReports: {{ Request::routeIs('reports.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openReports = !openReports" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('reports.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z"/>
                    </svg>
                    <span>Reports & Analytics</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openReports ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openReports" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @php
                    $reportLinks = [
                        'dashboard'           => 'Executive Dashboard',
                        'sales'               => 'Sales Report',
                        'emi_collections'     => 'EMI & Collection Reports',
                        'supplier_contractor' => 'Contractor Statement',
                    ];
                @endphp
                @foreach($reportLinks as $key => $label)
                    <a href="{{ route('reports.' . $key) }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.' . $key) ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
                <a href="{{ route('reports.loan_schedules') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.loan_schedules') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Bank loan EMI schedules
                </a>
                <a href="{{ route('reports.availability') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('reports.availability') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Availability Report
                </a>
            </div>
        </div>
        --}}

        <!-- 👥 Human Capital -->
        @if(auth()->user()->canAccessAnySubModule(['employees.manage', 'employees.unit_assignments', 'payroll.financial_period', 'payroll.leave_quota', 'payroll.salary_head', 'payroll.salary', 'payroll.salary_report', 'payroll.components']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Human Capital</p>
        @if(auth()->user()->canViewModule('employees.manage'))
        <a href="{{ route('employees.index') }}" class="flex items-center gap-2 px-2 py-2 text-xs font-semibold rounded-lg transition-all duration-200 {{ Request::routeIs('employees.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/90 hover:text-primary-300 hover:bg-slate-800/30' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            <span>Employees</span>
        </a>
        @endif
        @if(auth()->user()->canViewModule('employees.unit_assignments'))
        <a href="{{ route('marketing-unit-assignments.index') }}" class="flex items-center gap-2 px-2 py-2 text-xs font-semibold rounded-lg transition-all duration-200 {{ Request::routeIs('marketing-unit-assignments.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/90 hover:text-primary-300 hover:bg-slate-800/30' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <span>Unit Assignment</span>
        </a>
        @endif
        @if(auth()->user()->canViewModule('employees.unit_assignments') || auth()->user()->canViewModule('payroll.salary_report'))
        <a href="{{ route('staff-commission-report.index') }}" class="flex items-center gap-2 px-2 py-2 text-xs font-semibold rounded-lg transition-all duration-200 {{ Request::routeIs('staff-commission-report.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/90 hover:text-primary-300 hover:bg-slate-800/30' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Staff Commission Report</span>
        </a>
        @endif

        <!-- 💰 Payroll -->
        @if(auth()->user()->canAccessAnySubModule(['payroll.financial_period', 'payroll.leave_quota', 'payroll.salary_head', 'payroll.salary', 'payroll.salary_report', 'payroll.components']))
        <div x-data="{ openPayroll: {{ Request::routeIs('payroll.*') ? 'true' : 'false' }} }" class="space-y-1 mt-1">
            <button @click="openPayroll = !openPayroll" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('payroll.*') ? 'text-white bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Payroll</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openPayroll ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openPayroll" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('payroll.financial_period'))
                <a href="{{ route('payroll.financial-period.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.financial-period.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Financial Period
                </a>
                @endif
                @if(auth()->user()->canViewModule('payroll.leave_quota'))
                <a href="{{ route('payroll.leave-quota.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.leave-quota.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Leave Quota
                </a>
                @endif
                @if(auth()->user()->canViewModule('payroll.salary_head'))
                <a href="{{ route('payroll.salary-head.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.salary-head.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Salary Head
                </a>
                @endif
                @if(auth()->user()->canViewModule('payroll.salary'))
                <a href="{{ route('payroll.salary.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.salary.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Salary
                </a>
                @endif
                @if(auth()->user()->canViewModule('payroll.salary_report'))
                <a href="{{ route('payroll.salary-report.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.salary-report.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Salary Report
                </a>
                @endif
                @if(auth()->user()->canViewModule('payroll.components'))
                <a href="{{ route('payroll.components.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('payroll.components.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Allowance &amp; Deduction
                </a>
                @endif
            </div>
        </div>
        @endif
        @endif

        <!-- ⚙️ System Settings & Administration -->
        @if(auth()->user()->canAccessAnySubModule(['engineers.manage', 'cheque-statuses.manage', 'floors.manage', 'unit-types.manage', 'users.manage', 'roles.manage', 'modules.manage', 'activity_logs.manage', 'lock-in-period.manage']))
        <p class="px-2 pt-3 pb-0.5 text-[9.5px] font-bold text-white/60 uppercase tracking-wider">Administration</p>
        
        <!-- Master Configuration -->
        @if(auth()->user()->canAccessAnySubModule(['engineers.manage', 'cheque-statuses.manage', 'floors.manage', 'unit-types.manage']))
        <div x-data="{ openMaster: {{ Request::routeIs('opening-balances.*') || Request::routeIs('engineers.*') || Request::routeIs('chart-of-accounts.*') || Request::routeIs('voucher-types.*') || Request::routeIs('bank.*') || Request::routeIs('payment-modes.*') || Request::routeIs('cheque-statuses.*') || Request::routeIs('floors.*') || Request::routeIs('unit-types.*') || Request::routeIs('categories.*') || Request::routeIs('site-expense-categories.*') ? 'true' : 'false' }} }" class="space-y-1">
            <button @click="openMaster = !openMaster" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('opening-balances.*') || Request::routeIs('engineers.*') || Request::routeIs('chart-of-accounts.*') || Request::routeIs('voucher-types.*') || Request::routeIs('bank.*') || Request::routeIs('payment-modes.*') || Request::routeIs('cheque-statuses.*') || Request::routeIs('floors.*') || Request::routeIs('unit-types.*') || Request::routeIs('categories.*') || Request::routeIs('site-expense-categories.*') ? 'text-[#a38c29] bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    </svg>
                    <span>Master</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openMaster ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openMaster" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('engineers.manage'))
                <a href="{{ route('engineers.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('engineers.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Engineer
                </a>
                @endif
                <!-- <a href="{{ route('company-bank-accounts.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('company-bank-accounts.*') ? 'bg-[#a38c29] text-white shadow-md font-bold active' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Company Bank Accounts
                </a> -->
                @if(auth()->user()->canViewModule('cheque-statuses.manage'))
                <a href="{{ route('cheque-statuses.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('cheque-statuses.*') ? 'bg-[#a38c29] text-white shadow-md font-bold active' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Cheque Status
                </a>
                @endif
                @if(auth()->user()->canViewModule('floors.manage'))
                <a href="{{ route('floors.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('floors.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Floor
                </a>
                @endif
                @if(auth()->user()->canViewModule('unit-types.manage'))
                <a href="{{ route('unit-types.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('unit-types.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Unit Type
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- Users & Roles Dropdown -->
        @if(auth()->user()->canAccessAnySubModule(['users.manage', 'roles.manage', 'modules.manage', 'activity_logs.manage']))
        <div x-data="{ openUsersRoles: {{ Request::routeIs('admin.users.*') || Request::routeIs('admin.roles.*') || Request::routeIs('admin.modules.*') || Request::routeIs('admin.activity-logs.*') ? 'true' : 'false' }} }" class="space-y-1 mt-2">
            <button @click="openUsersRoles = !openUsersRoles" class="w-full text-left flex items-center justify-between px-2 py-2 text-xs font-semibold rounded-lg hover:text-primary-300 hover:bg-slate-800/30 transition-all {{ Request::routeIs('admin.users.*') || Request::routeIs('admin.roles.*') || Request::routeIs('admin.modules.*') || Request::routeIs('admin.activity-logs.*') ? 'text-[#a38c29] bg-slate-800/20' : 'text-white/90' }}">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span>Users & Roles</span>
                </div>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-250" :class="openUsersRoles ? 'transform rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openUsersRoles" x-transition.opacity class="pl-3 space-y-0.5" style="display: none;">
                @if(auth()->user()->canViewModule('users.manage'))
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('admin.users.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Users
                </a>
                @endif
                @if(auth()->user()->canViewModule('roles.manage'))
                <a href="{{ route('admin.roles.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('admin.roles.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Roles & Permissions
                </a>
                @endif
                @if(auth()->user()->canViewModule('modules.manage'))
                <a href="{{ route('admin.modules.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('admin.modules.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Modules
                </a>
                @endif
                @if(auth()->user()->canViewModule('activity_logs.manage'))
                <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 {{ Request::routeIs('admin.activity-logs.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/80 hover:bg-slate-800 hover:text-white' }}">
                    Activity Logs
                </a>
                @endif
            </div>
        </div>
        @endif

        <!-- 🔒 Lock In Period -->
        @if(auth()->user()->hasRole('Super Admin'))
        <a href="{{ route('admin.lock-in-period.index') }}" class="flex items-center gap-2 px-2 py-2 mt-1 text-xs font-semibold rounded-lg transition-all duration-200 {{ Request::routeIs('admin.lock-in-period.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/90 hover:text-primary-300 hover:bg-slate-800/30' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span>Lock In Period</span>
        </a>
        @endif
        @if(auth()->user()->hasRole('Super Admin'))
        <a href="{{ route('admin.database-backup.index') }}" class="flex items-center gap-2 px-2 py-2 mt-1 text-xs font-semibold rounded-lg transition-all duration-200 {{ Request::routeIs('admin.database-backup.*') ? 'bg-[#a38c29] text-white shadow-md font-bold' : 'text-white/90 hover:text-primary-300 hover:bg-slate-800/30' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
            </svg>
            <span>Database Backup</span>
        </a>
        @endif
        @endif

    </nav>
    </aside>

    <!-- Main Content Area -->
    <div class="lg:pl-44 flex flex-col min-h-screen">
        
        <!-- Top Header -->
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 shadow-sm">
            <button @click="sidebarOpen = true" class="lg:hidden p-2 text-slate-500 hover:text-primary-600 rounded-lg">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div></div>

            <!-- Profile Info & Sign Out -->
            <div class="flex items-center gap-4">
                <!-- Header Settings Dropdown Menu -->
                <div class="relative" x-data="{ openHeaderSettings: false }" @click.outside="openHeaderSettings = false">
                    <button @click="openHeaderSettings = !openHeaderSettings" 
                            type="button" 
                            class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-bold transition-all border border-slate-200 shadow-2xs cursor-pointer">
                        <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        </svg>
                        <span>Settings</span>
                        <svg class="w-3 h-3 text-slate-400 transition-transform" :class="openHeaderSettings ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Settings Dropdown Popover -->
                    <div x-show="openHeaderSettings" 
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-72 rounded-2xl bg-white p-4 shadow-xl border border-slate-200 z-50 space-y-4"
                         style="display: none;">
                        
                        <!-- Header -->
                        <div class="border-b border-slate-100 pb-2">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span> System Settings
                            </h4>
                            <p class="text-[10px] text-slate-500 font-medium">Display Preferences & Appearance</p>
                        </div>

                        <!-- 1. Font Size Adjustment Option -->
                        <div class="space-y-2">
                            <label class="block text-[11px] font-extrabold text-slate-700 uppercase tracking-wider flex items-center justify-between">
                                <span>Font Size</span>
                                <span class="text-[9px] font-mono text-slate-400" x-text="fontSize"></span>
                            </label>
                            <div class="grid grid-cols-3 gap-1.5 bg-slate-100 p-1 rounded-xl border border-slate-200">
                                <button type="button" @click="fontSize = '100%'" 
                                        :class="fontSize === '100%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-500 hover:text-slate-800'"
                                        class="py-1.5 text-center text-xs font-bold rounded-lg transition-all" title="Normal 100%">
                                    A <span class="block text-[9px] font-normal opacity-75">Normal</span>
                                </button>
                                <button type="button" @click="fontSize = '112.5%'" 
                                        :class="fontSize === '112.5%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-500 hover:text-slate-800'"
                                        class="py-1.5 text-center text-xs font-bold rounded-lg transition-all" title="Medium 112.5%">
                                    A+ <span class="block text-[9px] font-normal opacity-75">Medium</span>
                                </button>
                                <button type="button" @click="fontSize = '125%'" 
                                        :class="fontSize === '125%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-500 hover:text-slate-800'"
                                        class="py-1.5 text-center text-xs font-bold rounded-lg transition-all" title="Large 125%">
                                    A++ <span class="block text-[9px] font-normal opacity-75">Large</span>
                                </button>
                            </div>
                        </div>

                        <!-- Quick Administration Links -->
                        <div class="border-t border-slate-100 pt-2 space-y-1">
                            <span class="block text-[9px] font-extrabold text-slate-400 uppercase tracking-widest px-1">Quick Configs</span>
                            @if(auth()->user()->canViewModule('floors.manage'))
                            <a href="{{ route('floors.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h4m-4 0V11m0 0h4m-4 0H9"/></svg>
                                Master Configuration
                            </a>
                            @endif
                            @if(auth()->user()->canViewModule('users.manage'))
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition">
                                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                Users & Roles Settings
                            </a>
                            @endif
                            @if(auth()->user()->hasRole('Super Admin'))
                            <a href="{{ route('admin.lock-in-period.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition">
                                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Lock In Period
                            </a>
                            @endif
                            @if(auth()->user()->hasRole('Super Admin'))
                            <a href="{{ route('admin.database-backup.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                                Database Backup
                            </a>
                            @endif
                            <button type="button" @click="openHeaderSettings = false; openChangePasswordModal = true" class="w-full flex items-center gap-2 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg font-semibold transition text-left cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                Change Password
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="h-8 w-8 rounded-full bg-[#a38c29] text-white flex items-center justify-center font-bold text-xs uppercase shadow-xs ring-2 ring-[#a38c29]/25 select-none shrink-0">
                        {{ strtoupper(mb_substr(trim(auth()->user()->name ?? 'U'), 0, 1)) }}
                    </div>
                    <div class="hidden md:block text-left">
                        <p class="text-xs font-bold text-slate-900 leading-tight">{{ auth()->user()->name }}</p>
                        @php
                            $userRole = auth()->user()->roles->first()?->name;
                        @endphp
                        @if($userRole && strcasecmp(trim($userRole), trim(auth()->user()->name)) !== 0)
                            <p class="text-[9px] font-semibold text-slate-400 new-sign uppercase tracking-wide">
                                {{ $userRole }}
                            </p>
                        @endif
                    </div>
                </div>

                <span class="w-px h-6 bg-slate-200"></span>

                <!-- Sign Out Button -->
                <form method="POST" action="{{ route('logout') }}" class="inline-flex">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#8a7522] border border-[#a38c29]/40 hover:border-[#a38c29]/70 text-xs font-bold capitalize tracking-wider transition-all shadow-2xs cursor-pointer"
                            title="Signout">
                        <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Signout</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Main Body Content -->
        <main class="flex-1 p-6">
            @if (session('status') || session('success'))
            @php
                $statusText = session('status') ?? session('success');
                $modalTitle = 'Success!';
                $modalBadge = 'Action Completed';
                $modalSubtitle = 'Operation completed successfully.';

                $lowerText = strtolower($statusText);

                if (str_contains($lowerText, 'project')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'Project Added!';
                        $modalBadge = 'New Project Created';
                        $modalSubtitle = 'The new project has been added successfully.';
                    } elseif (str_contains($lowerText, 'delete')) {
                        $modalTitle = 'Project Deleted!';
                        $modalBadge = 'Project Removed';
                        $modalSubtitle = 'The project has been deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Project Updated!';
                        $modalBadge = 'Project Modified';
                        $modalSubtitle = 'Project specifications updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'broker')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'register') || str_contains($lowerText, 'add') || str_contains($lowerText, 'save')) {
                        $modalTitle = 'Broker Registered!';
                        $modalBadge = 'Broker Profile Created';
                        $modalSubtitle = 'Broker profile registered successfully.';
                    } elseif (str_contains($lowerText, 'delete')) {
                        $modalTitle = 'Broker Deleted!';
                        $modalBadge = 'Broker Profile Removed';
                        $modalSubtitle = 'Broker profile deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Broker Updated!';
                        $modalBadge = 'Broker Profile Modified';
                        $modalSubtitle = 'Broker profile updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'bank')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'Bank Account Added!';
                        $modalBadge = 'Bank Configured';
                        $modalSubtitle = 'Corporate bank account added successfully.';
                    } elseif (str_contains($lowerText, 'delete')) {
                        $modalTitle = 'Bank Account Deleted!';
                        $modalBadge = 'Bank Account Removed';
                        $modalSubtitle = 'Corporate bank account deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Bank Account Updated!';
                        $modalBadge = 'Bank Account Modified';
                        $modalSubtitle = 'Corporate bank account updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'payment mode')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'Payment Mode Created!';
                        $modalBadge = 'Payment Mode Added';
                        $modalSubtitle = 'Payment mode registered successfully.';
                    } elseif (str_contains($lowerText, 'delete')) {
                        $modalTitle = 'Payment Mode Deleted!';
                        $modalBadge = 'Payment Mode Removed';
                        $modalSubtitle = 'Payment mode deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit') || str_contains($lowerText, 'status')) {
                        $modalTitle = 'Payment Mode Updated!';
                        $modalBadge = 'Payment Mode Modified';
                        $modalSubtitle = 'Payment mode updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'sale')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'Sale Created!';
                        $modalBadge = 'New Sale Booked';
                        $modalSubtitle = 'The sale contract has been created successfully.';
                    } elseif (str_contains($lowerText, 'cancel') || str_contains($lowerText, 'return') || str_contains($lowerText, 'status')) {
                        $modalTitle = 'Sale Status Updated!';
                        $modalBadge = 'Status Modified';
                        $modalSubtitle = 'The sale status has been updated successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Sale Updated!';
                        $modalBadge = 'Sale Modified';
                        $modalSubtitle = 'The sale contract was updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'user')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'User Account Added!';
                        $modalBadge = 'User Configured';
                        $modalSubtitle = 'Corporate user account added successfully.';
                    } elseif (str_contains($lowerText, 'delete') || str_contains($lowerText, 'remove')) {
                        $modalTitle = 'User Account Deleted!';
                        $modalBadge = 'User Removed';
                        $modalSubtitle = 'Corporate user account deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'User Account Updated!';
                        $modalBadge = 'User Modified';
                        $modalSubtitle = 'Corporate user account updated successfully.';
                    } elseif (str_contains($lowerText, 'status')) {
                        $modalTitle = 'User Status Updated!';
                        $modalBadge = 'Status Modified';
                        $modalSubtitle = 'Corporate user status updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'customer')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'add')) {
                        $modalTitle = 'Customer Added!';
                        $modalBadge = 'Customer Configured';
                        $modalSubtitle = 'Customer profile added successfully.';
                    } elseif (str_contains($lowerText, 'delete') || str_contains($lowerText, 'remove')) {
                        $modalTitle = 'Customer Deleted!';
                        $modalBadge = 'Customer Removed';
                        $modalSubtitle = 'Customer profile deleted successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Customer Updated!';
                        $modalBadge = 'Customer Modified';
                        $modalSubtitle = 'Customer profile updated successfully.';
                    }
                } elseif (str_contains($lowerText, 'vendor')) {
                    if (str_contains($lowerText, 'create') || str_contains($lowerText, 'register') || str_contains($lowerText, 'add') || str_contains($lowerText, 'save')) {
                        $modalTitle = 'Vendor Registered!';
                        $modalBadge = 'Vendor Profile Created';
                        $modalSubtitle = 'Vendor profile registered successfully.';
                    } elseif (str_contains($lowerText, 'delete') || str_contains($lowerText, 'remove')) {
                        $modalTitle = 'Vendor Removed!';
                        $modalBadge = 'Vendor Profile Removed';
                        $modalSubtitle = 'Vendor profile removed successfully.';
                    } elseif (str_contains($lowerText, 'update') || str_contains($lowerText, 'edit')) {
                        $modalTitle = 'Vendor Updated!';
                        $modalBadge = 'Vendor Profile Modified';
                        $modalSubtitle = 'Vendor profile updated successfully.';
                    }
                }
            @endphp
            {{-- ═══════ PROFESSIONAL SUCCESS MODAL ═══════ --}}
            <div id="statusSuccessModal" class="fixed inset-0 z-[200] flex items-center justify-center p-4 pointer-events-none" style="background: transparent;">
                <div id="statusModalCard" class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden pointer-events-auto"
                    style="animation: successModalIn 0.35s cubic-bezier(0.34,1.56,0.64,1) both;">
                    {{-- Gold shimmer top stripe --}}
                    <div class="h-1 w-full bg-gradient-to-r from-[#a38c29] via-[#d9bf3b] to-[#a38c29]"></div>

                    {{-- Dark header (Solid Opaque Background) --}}
                    <div class="relative overflow-hidden px-6 py-5 bg-slate-900" style="background-color: #0f172a;">
                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="absolute -bottom-8 -left-8 w-24 h-24 bg-[#a38c29]/10 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="relative z-10 flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3">
                                {{-- Animated Checkmark Icon --}}
                                <div class="w-12 h-12 rounded-xl bg-[#a38c29]/20 border border-[#a38c29]/40 flex items-center justify-center shadow-lg shadow-[#a38c29]/20 ring-1 ring-[#d9bf3b]/20 shrink-0"
                                    style="animation: iconPop 0.5s cubic-bezier(0.34,1.56,0.64,1) 0.2s both;">
                                    <svg class="w-6 h-6 text-[#d9bf3b]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"
                                            style="stroke-dasharray:30; stroke-dashoffset:30; animation: drawCheck 0.5s ease-out 0.4s forwards;"/>
                                    </svg>
                                </div>
                                <div>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#a38c29]/25 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest">
                                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        {{ $modalBadge }}
                                    </span>
                                    <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-1">{{ $modalTitle }}</h2>
                                    <p class="text-[10px] text-slate-400 mt-0.5 font-medium">{{ $modalSubtitle }}</p>
                                </div>
                            </div>
                            {{-- Close Button --}}
                            <button onclick="closeStatusModal()" title="Close"
                                class="w-8 h-8 rounded-full bg-white/10 hover:bg-[#a38c29]/30 text-white hover:text-[#d9bf3b] flex items-center justify-center transition-all focus:outline-none shrink-0 border border-white/10 hover:border-[#a38c29]/40 text-sm font-bold">
                                ✕
                            </button>
                        </div>
                    </div>

                    {{-- Body --}}
                    <div class="px-6 py-5 bg-gradient-to-b from-slate-50/80 to-white space-y-3">
                        {{-- Message Card --}}
                        <div class="flex items-center gap-3 bg-white border border-[#a38c29]/25 rounded-xl px-4 py-3.5 shadow-sm ring-1 ring-[#a38c29]/10">
                            <div class="w-8 h-8 rounded-lg bg-[#a38c29]/10 border border-[#a38c29]/20 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[9px] font-bold text-[#a38c29]/70 uppercase tracking-widest">System Message</p>
                                <p class="text-xs font-extrabold text-slate-900 mt-0.5">{{ $statusText }}</p>
                            </div>
                        </div>

                        {{-- Auto-close progress bar --}}
                        <div class="flex items-center gap-2.5">
                            <div class="flex-1 h-1 bg-slate-100 rounded-full overflow-hidden">
                                <div id="statusProgressBar" class="h-full bg-gradient-to-r from-[#a38c29] to-[#d9bf3b] rounded-full"
                                    style="width: 100%; animation: drainBar 4s linear 0.5s forwards;"></div>
                            </div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider whitespace-nowrap">Auto-close</span>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-4 border-t border-slate-100 bg-white flex items-center justify-end">
                        <button onclick="closeStatusModal()"
                            class="px-5 py-2 rounded-xl bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#7a6920] text-white text-xs font-bold shadow-md shadow-[#a38c29]/25 uppercase tracking-wider transition-all ring-1 ring-[#a38c29]/30 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Got it
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <style>
                @keyframes successModalIn {
                    from { opacity: 0; transform: scale(0.85) translateY(20px); }
                    to   { opacity: 1; transform: scale(1) translateY(0); }
                }
                @keyframes iconPop {
                    from { opacity: 0; transform: scale(0.4); }
                    to   { opacity: 1; transform: scale(1); }
                }
                @keyframes drawCheck {
                    to { stroke-dashoffset: 0; }
                }
                @keyframes drainBar {
                    from { width: 100%; }
                    to   { width: 0%; }
                }
            </style>
            <script>
                function closeStatusModal() {
                    var modal = document.getElementById('statusSuccessModal');
                    if (modal) {
                        modal.style.transition = 'opacity 0.25s ease';
                        modal.style.opacity = '0';
                        setTimeout(function() { modal.remove(); }, 260);
                    }
                }
                // Auto close after 4.5s
                if (document.getElementById('statusSuccessModal')) {
                    setTimeout(closeStatusModal, 4500);
                }

                window.showSuccessModal = function(title, badge, subtitle, text) {
                    var existing = document.getElementById('statusSuccessModal');
                    if (existing) existing.remove();

                    var html = `
                    <div id="statusSuccessModal" class="fixed inset-0 z-[200] flex items-center justify-center p-4 pointer-events-none" style="background: transparent;">
                        <div id="statusModalCard" class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden pointer-events-auto"
                            style="animation: successModalIn 0.35s cubic-bezier(0.34,1.56,0.64,1) both;">
                            <div class="h-1 w-full bg-gradient-to-r from-[#a38c29] via-[#d9bf3b] to-[#a38c29]"></div>
                            <div class="relative overflow-hidden px-6 py-5 bg-slate-900" style="background-color: #0f172a;">
                                <div class="absolute -top-10 -right-10 w-32 h-32 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                                <div class="absolute -bottom-8 -left-8 w-24 h-24 bg-[#a38c29]/10 rounded-full blur-2xl pointer-events-none"></div>
                                <div class="relative z-10 flex items-start justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-[#a38c29]/20 border border-[#a38c29]/40 flex items-center justify-center shadow-lg shadow-[#a38c29]/20 ring-1 ring-[#d9bf3b]/20 shrink-0"
                                            style="animation: iconPop 0.5s cubic-bezier(0.34,1.56,0.64,1) 0.2s both;">
                                            <svg class="w-6 h-6 text-[#d9bf3b]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"
                                                    style="stroke-dasharray:30; stroke-dashoffset:30; animation: drawCheck 0.5s ease-out 0.4s forwards;"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#a38c29]/25 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest">
                                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                ${badge}
                                            </span>
                                            <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-1">${title}</h2>
                                            <p class="text-[10px] text-slate-400 mt-0.5 font-medium">${subtitle}</p>
                                        </div>
                                    </div>
                                    <button onclick="closeStatusModal()" title="Close"
                                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-[#a38c29]/30 text-white hover:text-[#d9bf3b] flex items-center justify-center transition-all focus:outline-none shrink-0 border border-white/10 hover:border-[#a38c29]/40 text-sm font-bold">
                                        ✕
                                    </button>
                                </div>
                            </div>
                            <div class="px-6 py-5 bg-gradient-to-b from-slate-50/80 to-white space-y-3">
                                <div class="flex items-center gap-3 bg-white border border-[#a38c29]/25 rounded-xl px-4 py-3.5 shadow-sm ring-1 ring-[#a38c29]/10">
                                    <div class="w-8 h-8 rounded-lg bg-[#a38c29]/10 border border-[#a38c29]/20 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[9px] font-bold text-[#a38c29]/70 uppercase tracking-widest">System Message</p>
                                        <p class="text-xs font-extrabold text-slate-900 mt-0.5">${text}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 h-1 bg-slate-100 rounded-full overflow-hidden">
                                        <div id="statusProgressBar" class="h-full bg-gradient-to-r from-[#a38c29] to-[#d9bf3b] rounded-full"
                                            style="width: 100%; animation: drainBar 4s linear 0.5s forwards;"></div>
                                    </div>
                                    <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider whitespace-nowrap">Auto-close</span>
                                </div>
                            </div>
                            <div class="px-6 py-4 border-t border-slate-100 bg-white flex items-center justify-end">
                                <button onclick="closeStatusModal()"
                                    class="px-5 py-2 rounded-xl bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#7a6920] text-white text-xs font-bold shadow-md shadow-[#a38c29]/25 uppercase tracking-wider transition-all ring-1 ring-[#a38c29]/30 flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Got it
                                </button>
                            </div>
                        </div>
                    </div>`;
                    document.body.insertAdjacentHTML('beforeend', html);
                    setTimeout(closeStatusModal, 4500);
                };
            </script>

            @php
                $globalErpLock = \App\Models\LockInPeriod::currentActive();
            @endphp
            @if($globalErpLock && !Request::routeIs('admin.lock-in-period.*'))
                <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>
                            <strong>Lock In Period Active ({{ $globalErpLock->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock' }}):</strong>
                            Records dated on or before <strong>{{ $globalErpLock->lock_from_date->format('d-m-Y') }}</strong> are locked against edit/delete/modification{{ Request::routeIs('reports.*') ? ' (Reports: View Only)' : '' }}.
                        </span>
                    </div>
                    @if(auth()->user()?->canViewModule('lock-in-period.manage'))
                        <a href="{{ route('admin.lock-in-period.index') }}" class="font-bold underline text-amber-800 hover:text-amber-950 shrink-0">View Lock Status</a>
                    @endif
                </div>
            @endif

            {!! $slot ?? '' !!}
            @yield('content')
        </main>
        
        <!-- Footer -->
        <footer class="mt-auto border-t border-slate-200 bg-white py-4 text-center text-[10px] text-slate-400 uppercase tracking-widest">
            Hindustan Real Estate ERP &copy; 2026. All rights reserved.
        </footer>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Limit percentage/GST inputs to 2 digits before decimal and 2 digits after decimal
        window.limitPercentageInput = function(input) {
            let value = input.value;
            // Allow only numbers and a single decimal point
            value = value.replace(/[^0-9.]/g, '');
            const parts = value.split('.');
            if (parts.length > 2) {
                parts.splice(2); // keep only first two parts
            }
            if (parts[0].length > 2) {
                parts[0] = parts[0].substring(0, 2);
            }
            if (parts[1] !== undefined && parts[1].length > 2) {
                parts[1] = parts[1].substring(0, 2);
            }
            const newValue = parts.join('.');
            if (input.value !== newValue) {
                input.value = newValue;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };

        // Indian Numbering System words converter
        window.convertNumberToWords = function(num) {
            num = parseFloat(num);
            if (isNaN(num) || num <= 0) return '';
            
            let str = num.toFixed(2);
            let parts = str.split('.');
            let integerPart = parseInt(parts[0]);
            let decimalPart = parseInt(parts[1]);
            
            let words = "";
            
            function convertInteger(n) {
                if (n === 0) return "";
                
                const units = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten", 
                               "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
                const tens = ["", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];
                
                if (n < 20) return units[n];
                if (n < 100) return tens[Math.floor(n / 10)] + (n % 10 !== 0 ? " " + units[n % 10] : "");
                if (n < 1000) return units[Math.floor(n / 100)] + " Hundred" + (n % 100 !== 0 ? " and " + convertInteger(n % 100) : "");
                if (n < 100000) return convertInteger(Math.floor(n / 1000)) + " Thousand" + (n % 1000 !== 0 ? " " + convertInteger(n % 1000) : "");
                if (n < 10000000) return convertInteger(Math.floor(n / 100000)) + " Lakh" + (n % 100000 !== 0 ? " " + convertInteger(n % 100000) : "");
                return convertInteger(Math.floor(n / 10000000)) + " Crore" + (n % 10000000 !== 0 ? " " + convertInteger(n % 10000000) : "");
            }
            
            let rupeeWords = convertInteger(integerPart);
            if (rupeeWords) {
                words += rupeeWords + " Rupees";
            }
            
            if (decimalPart > 0) {
                let paiseWords = convertInteger(decimalPart);
                if (rupeeWords) {
                    words += " and " + paiseWords + " Paise";
                } else {
                    words += paiseWords + " Paise";
                }
            }
            
            return words ? words + " Only" : "";
        };

        // Sanitize general amount inputs (strip non-numeric except one decimal point and 2 decimal places)
        window.sanitizeAmountInput = function(input) {
            let value = input.value;
            // Allow only numbers and a single decimal point
            value = value.replace(/[^0-9.]/g, '');
            const parts = value.split('.');
            if (parts.length > 2) {
                parts.splice(2); // keep only first two parts
            }
            if (parts[1] !== undefined && parts[1].length > 2) {
                parts[1] = parts[1].substring(0, 2);
            }
            const newValue = parts.join('.');
            if (input.value !== newValue) {
                input.value = newValue;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };

        window.updateAmountInWordsForInput = function(el) {
            if (!el || el.tagName !== 'INPUT') return;
            const type = (el.type || '').toLowerCase();
            if (type !== 'number' && type !== 'text') return;

            if (el.hasAttribute('data-no-words') || el.dataset.noWords !== undefined) {
                return;
            }

            let xModel = (el.getAttribute('x-model') || el.getAttribute('x-model.number') || '').toLowerCase();
            const name = (el.getAttribute('name') || '').toLowerCase();
            const placeholder = (el.getAttribute('placeholder') || '').toLowerCase();

            // Exclude sqft and agreed total
            if (xModel.includes('sqft') || name.includes('sqft') || placeholder.includes('sqft') || xModel.includes('sale_amount')) {
                return;
            }

            const isAmount = xModel.includes('amount') || name.includes('amount') || placeholder.includes('amount') || name === 'debit' || name === 'credit' || name.includes('debit') || name.includes('credit');
            if (!isAmount) return;

            // Target the field container directly below the input box (climb past relative/horizontal flex containers)
            let targetParent = el.parentNode;
            while (targetParent && (
                targetParent.classList.contains('relative') || 
                targetParent.classList.contains('flex-1') || 
                (targetParent.classList.contains('flex') && !targetParent.classList.contains('flex-col')) || 
                targetParent.classList.contains('h-9') || 
                targetParent.classList.contains('h-10') || 
                targetParent.classList.contains('h-11') || 
                targetParent.classList.contains('shadow-sm')
            )) {
                if (!targetParent.parentElement || targetParent.tagName === 'TD' || targetParent.tagName === 'BODY') break;
                targetParent = targetParent.parentElement;
            }

            let wordsLabel = targetParent ? targetParent.querySelector('.amount-in-words-label') : null;
            const words = window.convertNumberToWords(el.value);

            if (!wordsLabel && targetParent && words) {
                wordsLabel = document.createElement('div');
                wordsLabel.className = 'amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs';
                targetParent.appendChild(wordsLabel);
            }

            if (wordsLabel) {
                if (words) {
                    wordsLabel.textContent = words;
                    wordsLabel.style.display = 'block';
                } else {
                    wordsLabel.style.display = 'none';
                }
            }
        };

        // Update all amount inputs with their text representation
        window.updateAllAmountInWords = function() {
            document.querySelectorAll('input[type="number"], input[type="text"]').forEach(el => {
                window.updateAmountInWordsForInput(el);
            });
        };

        // Event delegation for text updates and decimal limits
        document.addEventListener('input', function(e) {
            const el = e.target;
            if (el && el.tagName === 'INPUT') {
                let xModel = (el.getAttribute('x-model') || el.getAttribute('x-model.number') || '').toLowerCase();
                const name = (el.getAttribute('name') || '').toLowerCase();
                const placeholder = (el.getAttribute('placeholder') || '').toLowerCase();
                const id = (el.getAttribute('id') || '').toLowerCase();
                
                // 1. Handle GST & Percentage inputs limit (exclude sqft, rates per sqft, amounts, etc.)
                if (!xModel.includes('sqft') && !name.includes('sqft') && !placeholder.includes('sqft') && !id.includes('sqft') && !xModel.includes('new_rate') && !name.includes('new_rate') && !xModel.includes('amount') && !name.includes('amount') && !placeholder.includes('amount') && !name.includes('gstin') && !xModel.includes('gstin') && !placeholder.includes('gstin') && !xModel.includes('reason') && !name.includes('reason') && !name.includes('state') && !name.includes('emirate') && !placeholder.includes('state') && !placeholder.includes('emirate')) {
                    if (
                        xModel.includes('gst') ||
                        xModel.includes('percentage') ||
                        xModel.includes('rate') ||
                        xModel.includes('value') ||
                        name.includes('gst') ||
                        name.includes('rate') ||
                        name.includes('percentage') ||
                        placeholder.includes('gst') ||
                        placeholder.includes('percentage') ||
                        placeholder.includes('%') ||
                        placeholder.includes('e.g. 7.50') ||
                        placeholder.includes('e.g. 18') ||
                        id.includes('gst') ||
                        id.includes('percentage') ||
                        id.includes('rate')
                    ) {
                        window.limitPercentageInput(el);
                    }
                }
                
                // 2. Handle Amount sanitization & In Words update
                if ((el.type === 'number' || el.type === 'text') && !xModel.includes('sqft') && !name.includes('sqft') && !placeholder.includes('sqft')) {
                    if (xModel.includes('amount') || name.includes('amount') || placeholder.includes('amount') || name === 'debit' || name === 'credit' || name.includes('debit') || name.includes('credit')) {
                        // Strip invalid characters from the amount input
                        window.sanitizeAmountInput(el);
                        
                        // Update in-words label with full-width grid alignment
                        window.updateAmountInWordsForInput(el);
                    }
                }
            }
        });

        // Strictly block non-numeric characters (letters, e, E, +, -, symbols) on amount fields during keydown
        document.addEventListener('keydown', function(e) {
            const el = e.target;
            if (el && el.tagName === 'INPUT') {
                const xModel = (el.getAttribute('x-model') || el.getAttribute('x-model.number') || '').toLowerCase();
                const name = (el.getAttribute('name') || '').toLowerCase();
                const placeholder = (el.getAttribute('placeholder') || '').toLowerCase();
                const type = (el.type || '').toLowerCase();

                if ((type === 'number' || type === 'text') && !xModel.includes('sqft') && !name.includes('sqft') && !placeholder.includes('sqft')) {
                    if (xModel.includes('amount') || name.includes('amount') || placeholder.includes('amount') || name === 'debit' || name === 'credit' || name.includes('debit') || name.includes('credit')) {
                        // Allow navigation and edit control keys (Backspace, Tab, Enter, Escape, Delete, Arrows, Home, End, Ctrl/Cmd shortcuts)
                        if (e.ctrlKey || e.metaKey || ['Backspace', 'Tab', 'Enter', 'Escape', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) {
                            return;
                        }
                        // Allow numbers 0-9
                        if (/^[0-9]$/.test(e.key)) {
                            return;
                        }
                        // Allow a single decimal point if not already present
                        if (e.key === '.' && !el.value.includes('.')) {
                            return;
                        }
                        // Prevent typing any letters, symbols, e, E, +, -
                        e.preventDefault();
                    }
                }
            }
        }, true);

        // Initialize on load and on DOM updates (e.g. when opening modals)
        document.addEventListener('DOMContentLoaded', window.updateAllAmountInWords);
        window.addEventListener('load', window.updateAllAmountInWords);
        document.addEventListener('click', () => setTimeout(window.updateAllAmountInWords, 100));

        // Auto-clear 0 default values on focus, and restore 0 on empty blur
        window.isAutoClearTargetField = function(el) {
            const xModel = (el.getAttribute('x-model') || '').toLowerCase();
            const name = (el.getAttribute('name') || '').toLowerCase();
            const placeholder = (el.getAttribute('placeholder') || '').toLowerCase();
            const id = (el.getAttribute('id') || '').toLowerCase();
            
            // Exclude sqft rates
            if (xModel.includes('sqft') || name.includes('sqft') || placeholder.includes('sqft')) {
                return false;
            }
            
            // Exclude gstin fields, reason fields, and state/emirate to allow alphanumeric input
            if (name.includes('gstin') || xModel.includes('gstin') || placeholder.includes('gstin') || id.includes('gstin') || name.includes('reason') || xModel.includes('reason') || placeholder.includes('reason') || name.includes('state') || placeholder.includes('state') || name.includes('emirate') || placeholder.includes('emirate')) {
                return false;
            }
            
            // Matches amount fields
            if (xModel.includes('amount') || name.includes('amount') || placeholder.includes('amount') || name === 'debit' || name === 'credit' || name.includes('debit') || name.includes('credit')) {
                return true;
            }
            
            // Matches percentage/rate/gst fields
            if (
                xModel.includes('gst') ||
                xModel.includes('percentage') ||
                xModel.includes('rate') ||
                xModel.includes('value') ||
                name.includes('gst') ||
                name.includes('rate') ||
                name.includes('percentage') ||
                placeholder.includes('gst') ||
                placeholder.includes('percentage') ||
                placeholder.includes('%') ||
                placeholder.includes('e.g. 7.50') ||
                placeholder.includes('e.g. 18') ||
                id.includes('gst') ||
                id.includes('percentage') ||
                id.includes('rate')
            ) {
                return true;
            }
            
            return false;
        };

        document.addEventListener('focusin', function(e) {
            const el = e.target;
            if (el && el.tagName === 'INPUT' && (el.type === 'number' || el.type === 'text')) {
                if (window.isAutoClearTargetField(el)) {
                    const val = el.value.trim();
                    if (val === '0' || val === '0.00' || parseFloat(val) === 0) {
                        el.value = '';
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
            }
        });

        document.addEventListener('focusout', function(e) {
            const el = e.target;
            if (el && el.tagName === 'INPUT' && (el.type === 'number' || el.type === 'text')) {
                if (window.isAutoClearTargetField(el)) {
                    const val = el.value.trim();
                    if (val === '') {
                        el.value = '0';
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
            }
        });

        // Block typing of invalid non-numeric/non-dot characters before rendering
        document.addEventListener('keypress', function(e) {
            const el = e.target;
            if (el && el.tagName === 'INPUT') {
                if (window.isAutoClearTargetField(el)) {
                    const charCode = (e.which) ? e.which : e.keyCode;
                    const keyChar = String.fromCharCode(charCode);
                    
                    // Allow standard navigation/control keystrokes (like backspace, tab, enter)
                    if (e.ctrlKey || e.metaKey || charCode < 32) {
                        return;
                    }
                    
                    // Allow only digits (0-9) and decimal point (.)
                    if (/[0-9.]/.test(keyChar)) {
                        // Allow decimal point only if there is not one already
                        if (keyChar === '.' && el.value.indexOf('.') !== -1) {
                            e.preventDefault();
                        }
                        return;
                    }
                    
                    // Prevent any other characters (letters, mathematical operators like +, -, e)
                    e.preventDefault();
                }
            }
        });
    </script>

    {{-- ═══ GLOBAL CKEDITOR INITIALIZER ═══ --}}
    {{-- Any <textarea class="ck-editor-field" id="unique_id"> will be upgraded to a rich editor --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ckToolbar = [
                'heading', '|',
                'bold', 'italic', '|',
                'bulletedList', 'numberedList', '|',
                'blockQuote', 'link', '|',
                'undo', 'redo'
            ];

            document.querySelectorAll('textarea.ck-editor-field').forEach(textarea => {
                ClassicEditor
                    .create(textarea, {
                        toolbar: ckToolbar,
                        placeholder: textarea.getAttribute('placeholder') || 'Enter details here...',
                    })
                    .then(editor => {
                        // Sync editor data back to textarea on every keystroke
                        editor.model.document.on('change:data', () => {
                            textarea.value = editor.getData();
                        });

                        // Also sync before the parent form is submitted
                        const form = textarea.closest('form');
                        if (form) {
                            form.addEventListener('submit', () => {
                                textarea.value = editor.getData();
                            }, { once: false });
                        }

                        // Store reference globally keyed by textarea id
                        if (textarea.id) {
                            window['ckEditor_' + textarea.id] = editor;
                        }
                    })
                    .catch(err => console.error('CKEditor init error on #' + textarea.id + ':', err));
            });
        });
    </script>

    <!-- System Settings Modal -->
    <div x-show="openSettingsModal" 
         x-transition.opacity 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" 
         style="display: none;">
        <div @click.outside="openSettingsModal = false" 
             class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden space-y-6 p-6">
            
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-[#a38c29]/15 text-[#a38c29] rounded-2xl border border-[#a38c29]/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wider">System Settings</h3>
                        <p class="text-xs text-slate-500 font-medium">Font size, theme & display preferences</p>
                    </div>
                </div>
                <button @click="openSettingsModal = false" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Font Size Options -->
            <div class="space-y-2">
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider flex items-center justify-between">
                    <span>Font Size Customization</span>
                    <span class="text-xs font-mono text-[#a38c29]" x-text="fontSize"></span>
                </label>
                <div class="grid grid-cols-3 gap-2 bg-slate-100 p-1.5 rounded-2xl border border-slate-200">
                    <button type="button" @click="fontSize = '100%'" 
                            :class="fontSize === '100%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-600 hover:text-slate-900'"
                            class="py-2.5 text-center text-xs font-bold rounded-xl transition-all" title="Normal 100%">
                        A <span class="block text-[10px] font-normal opacity-75">Normal</span>
                    </button>
                    <button type="button" @click="fontSize = '112.5%'" 
                            :class="fontSize === '112.5%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-600 hover:text-slate-900'"
                            class="py-2.5 text-center text-xs font-bold rounded-xl transition-all" title="Medium 112.5%">
                        A+ <span class="block text-[10px] font-normal opacity-75">Medium</span>
                    </button>
                    <button type="button" @click="fontSize = '125%'" 
                            :class="fontSize === '125%' ? 'bg-white text-slate-900 font-black shadow-xs border border-slate-200' : 'text-slate-600 hover:text-slate-900'"
                            class="py-2.5 text-center text-xs font-bold rounded-xl transition-all" title="Large 125%">
                        A++ <span class="block text-[10px] font-normal opacity-75">Large</span>
                    </button>
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button type="button" @click="openSettingsModal = false" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition">
                    Done
                </button>
            </div>
        </div>
    </div>

    <!-- Logged-In User Change Password Modal -->
    <div x-show="openChangePasswordModal"
         x-cloak
         class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
         style="display: none;"
         x-data="{
            current_password: '',
            password: '',
            password_confirmation: '',
            saving: false,
            error: '',
            async submit() {
                this.error = '';
                if (!this.current_password) { this.error = 'Please enter your current password.'; return; }
                if (!this.password || this.password.length < 6) { this.error = 'New password must be at least 6 characters.'; return; }
                if (this.password !== this.password_confirmation) { this.error = 'Password confirmation does not match.'; return; }
                this.saving = true;
                try {
                    const res = await fetch('{{ route('account.change-password') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({
                            current_password: this.current_password,
                            password: this.password,
                            password_confirmation: this.password_confirmation
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || data.success === false) {
                        this.error = data.message || 'Failed to change password.';
                        return;
                    }
                    this.current_password = '';
                    this.password = '';
                    this.password_confirmation = '';
                    this.openChangePasswordModal = false;
                    if (typeof window.showSuccessModal === 'function') {
                        window.showSuccessModal('Password Changed!', 'Account Security', '{{ addslashes(auth()->user()->name ?? 'Account') }}', data.message || 'Your password has been changed successfully.');
                    } else {
                        alert(data.message || 'Your password has been changed successfully.');
                    }
                } catch (e) {
                    this.error = 'Network error while changing password.';
                } finally {
                    this.saving = false;
                }
            }
         }">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200" @click.away="openChangePasswordModal = false">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-[#d9bf3b]">Account Security</p>
                    <h3 class="text-sm font-black">Change Password — {{ auth()->user()->name }}</h3>
                </div>
                <button type="button" @click="openChangePasswordModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xs cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submit()" class="p-6 space-y-4">
                <template x-if="error">
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700" x-text="error"></div>
                </template>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Current Password <span class="text-rose-500">*</span></label>
                    <input type="password" x-model="current_password" required placeholder="Enter current password"
                           class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">New Password <span class="text-rose-500">*</span></label>
                    <input type="password" x-model="password" required minlength="6" placeholder="Minimum 6 characters"
                           class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Confirm New Password <span class="text-rose-500">*</span></label>
                    <input type="password" x-model="password_confirmation" required minlength="6" placeholder="Re-enter new password"
                           class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 focus:outline-none">
                </div>
                <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="openChangePasswordModal = false" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold rounded-xl uppercase tracking-wider cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="saving" class="px-5 py-2 bg-[#a38c29] hover:bg-[#8a7522] disabled:opacity-60 text-white text-xs font-bold rounded-xl uppercase tracking-wider shadow-sm cursor-pointer">
                        <span x-text="saving ? 'Saving...' : 'Update Password'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Persistent Sidebar Scroll & Active Menu Alignment Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarNav = document.getElementById('sidebar-nav') || document.querySelector('aside nav');
            if (!sidebarNav) return;

            // Track scroll position in sessionStorage
            sidebarNav.addEventListener('scroll', function() {
                sessionStorage.setItem('erp_sidebar_scroll', sidebarNav.scrollTop);
            });

            sidebarNav.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    sessionStorage.setItem('erp_sidebar_scroll', sidebarNav.scrollTop);
                });
            });

            function alignActiveSidebarItem() {
                const activeItem = sidebarNav.querySelector('.active') || 
                                   sidebarNav.querySelector('[class*="bg-[#a38c29]"]');
                
                if (activeItem) {
                    // Ensure active item's parent container is visible if hidden
                    const parentGroup = activeItem.closest('[x-data]');
                    if (parentGroup && parentGroup.querySelector('[x-show]')) {
                        const hiddenChild = parentGroup.querySelector('[x-show]');
                        if (hiddenChild) hiddenChild.style.display = 'block';
                    }

                    // Pin active item in center of sidebar
                    activeItem.scrollIntoView({ block: 'center', behavior: 'instant' });
                } else {
                    const savedScroll = sessionStorage.getItem('erp_sidebar_scroll');
                    if (savedScroll !== null) {
                        sidebarNav.scrollTop = parseInt(savedScroll, 10);
                    }
                }
            }

            alignActiveSidebarItem();
            setTimeout(alignActiveSidebarItem, 100);
            setTimeout(alignActiveSidebarItem, 300);
        });
    </script>
</body>
</html>
