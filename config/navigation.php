<?php

// Sidebar menu per role, grouped like CHED Ops.
// 'route' = a page that exists now. 'soon' = a module still being built: it opens a
// "coming soon" page saying which stage brings it. Move an item from 'soon' to 'route' as each stage lands.

return [
    'landlord' => [
        ['group' => 'Overview', 'label' => 'Dashboard', 'route' => 'landlord.dashboard', 'icon' => 'home'],
        ['group' => 'Overview', 'label' => 'Analytics', 'route' => 'landlord.analytics', 'icon' => 'presentation-chart-line'],
        ['group' => 'Overview', 'label' => 'Reports', 'route' => 'reports.index', 'icon' => 'chart-bar'],

        ['group' => 'Property', 'label' => 'Properties', 'route' => 'landlord.properties', 'also' => ['landlord.properties.*', 'landlord.units.*'], 'icon' => 'building-office-2'],
        ['group' => 'Property', 'label' => 'Tenants', 'route' => 'tenants.index', 'also' => ['tenants.*'], 'icon' => 'users'],
        ['group' => 'Property', 'label' => 'Water readings', 'route' => 'water.index', 'icon' => 'beaker'],
        ['group' => 'Property', 'label' => 'Listings', 'route' => 'landlord.listings', 'also' => ['enquiries.*'], 'icon' => 'home-modern'],

        ['group' => 'Money', 'label' => 'Invoices', 'route' => 'invoices.index', 'also' => ['invoices.*'], 'icon' => 'document-text'],
        ['group' => 'Money', 'label' => 'Payments', 'route' => 'payments.index', 'also' => ['payments.*'], 'icon' => 'banknotes'],
        ['group' => 'Money', 'label' => 'QR pay codes', 'route' => 'landlord.qr', 'also' => ['landlord.qr.*'], 'icon' => 'qr-code'],

        ['group' => 'Operations', 'label' => 'Maintenance', 'route' => 'maintenance.index', 'also' => ['maintenance.*'], 'icon' => 'wrench-screwdriver'],
        ['group' => 'Operations', 'label' => 'Notices & SMS', 'route' => 'notices.index', 'also' => ['notices.*'], 'icon' => 'megaphone'],

        ['group' => 'Admin', 'label' => 'Caretakers', 'route' => 'landlord.caretakers', 'icon' => 'user-group'],
        ['group' => 'Admin', 'label' => 'Settings', 'route' => 'settings.edit', 'icon' => 'cog-6-tooth'],
        ['group' => 'Admin', 'label' => 'Plan', 'route' => 'plan', 'icon' => 'credit-card'],
        ['group' => 'Admin', 'label' => 'Audit log', 'route' => 'landlord.audit', 'icon' => 'clipboard-document-list'],
    ],

    'caretaker' => [
        ['group' => 'Overview', 'label' => 'Dashboard', 'route' => 'caretaker.dashboard', 'icon' => 'home'],
        ['group' => 'Work', 'label' => 'Tenants', 'route' => 'tenants.index', 'also' => ['tenants.*'], 'icon' => 'users'],
        ['group' => 'Work', 'label' => 'Water readings', 'route' => 'water.index', 'icon' => 'beaker'],
        ['group' => 'Work', 'label' => 'Repairs', 'route' => 'maintenance.index', 'also' => ['maintenance.*'], 'icon' => 'wrench-screwdriver'],
        ['group' => 'Work', 'label' => 'Unpaid rent', 'route' => 'caretaker.unpaid', 'icon' => 'exclamation-circle'],
        ['group' => 'Work', 'label' => 'Record cash', 'route' => 'payments.create', 'icon' => 'wallet'],
        ['group' => 'Work', 'label' => 'Viewing requests', 'route' => 'enquiries.index', 'icon' => 'chat-bubble-left-right'],
    ],

    'tenant' => [
        ['group' => 'My home', 'label' => 'My rent', 'route' => 'tenant.dashboard', 'icon' => 'home'],
        ['group' => 'My home', 'label' => 'Payments & receipts', 'route' => 'tenant.payments', 'icon' => 'receipt-percent'],
        ['group' => 'My home', 'label' => 'Repairs', 'route' => 'maintenance.index', 'also' => ['maintenance.*'], 'icon' => 'wrench-screwdriver'],
    ],

    // Phones: the bottom tab bar (up to 4 tabs; a 5th "More" tab opens the full menu).
    'mobile' => [
        'landlord' => [
            ['label' => 'Home', 'route' => 'landlord.dashboard', 'icon' => 'home'],
            ['label' => 'Tenants', 'route' => 'tenants.index', 'also' => ['tenants.*'], 'icon' => 'users'],
            ['label' => 'Payments', 'route' => 'payments.index', 'also' => ['payments.*', 'invoices.*'], 'icon' => 'banknotes'],
            ['label' => 'Listings', 'route' => 'landlord.listings', 'also' => ['enquiries.*'], 'icon' => 'home-modern'],
        ],
        'caretaker' => [
            ['label' => 'Home', 'route' => 'caretaker.dashboard', 'icon' => 'home'],
            ['label' => 'Water', 'route' => 'water.index', 'icon' => 'beaker'],
            ['label' => 'Repairs', 'route' => 'maintenance.index', 'also' => ['maintenance.*'], 'icon' => 'wrench-screwdriver'],
            ['label' => 'Unpaid', 'route' => 'caretaker.unpaid', 'icon' => 'exclamation-circle'],
        ],
        'tenant' => [
            ['label' => 'My rent', 'route' => 'tenant.dashboard', 'icon' => 'home'],
            ['label' => 'Receipts', 'route' => 'tenant.payments', 'icon' => 'receipt-percent'],
            ['label' => 'Repairs', 'route' => 'maintenance.index', 'also' => ['maintenance.*'], 'icon' => 'wrench-screwdriver'],
        ],
        'admin' => [
            ['label' => 'Accounts', 'route' => 'admin.accounts', 'also' => ['admin.accounts*'], 'icon' => 'shield-check'],
            ['label' => 'Listings', 'route' => 'admin.listings', 'also' => ['admin.listings*'], 'icon' => 'home-modern'],
            ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'presentation-chart-line'],
            ['label' => 'Partners', 'route' => 'admin.partners', 'also' => ['admin.partners*'], 'icon' => 'user-plus'],
        ],
    ],

    // What each coming module does, and the build stage that brings it.
    'soon' => [
        'reports' => ['Reports', 6, 'Rent roll, arrears, payments and statements, exported to PDF or Excel.'],
        'properties' => ['Properties', 2, 'Add buildings, set the water rate per property and assign caretakers.'],
        'units' => ['Units & tenants', 2, 'Bulk-add units with rent and garbage fee, add tenants, leases, move-in and move-out.'],
        'water' => ['Water readings', 3, 'Caretakers record each meter monthly; the charge goes on the invoice automatically.'],
        'invoices' => ['Invoices', 3, 'Monthly invoices with rent, water, garbage and other charges, generated on billing day.'],
        'payments' => ['Payments', 3, 'M-Pesa STK push and Paybill, automatic matching, unmatched queue, cash approvals.'],
        'qr' => ['QR pay codes', 7, 'A QR per property and per house so tenants can pay without logging in. Comes with automatic M-Pesa.'],
        'maintenance' => ['Maintenance', 5, 'Repair requests with photos, assignment, cost approval and tenant confirmation.'],
        'notices' => ['Notices & SMS', 4, 'Rent reminders, receipts and notices by SMS and WhatsApp.'],
        'settings' => ['M-Pesa & settings', 3, 'Connect your Paybill (Daraja keys), penalties, billing day and repair approval limit.'],
        'unpaid' => ['Unpaid rent', 3, 'Who still owes on your properties, with one-tap SMS reminders.'],
        'cash' => ['Record cash', 3, 'Record cash payments for the landlord to approve.'],
        'receipts' => ['Payments & receipts', 3, 'Your payment history and receipts.'],
        'tenant-repairs' => ['Repairs', 5, 'Report a problem with photos and follow it until it is fixed.'],
    ],
];
