<?php

/*
| صلاحيات المخازن على طريقة أساس للموارد البشرية:
| كل شاشة لها عرض، وإضافة وتعديل لو كانت بتحفظ بيانات.
| الصلاحية المخزنة اسمها "{module}.{action}" مثل products.view.
| الحذف والطباعة يعتمدان على تعديل وعرض.
*/

return [

    'actions' => [
        'view' => 'عرض',
        'create' => 'إضافة',
        'update' => 'تعديل',
    ],

    'groups' => [
        'المشتريات' => 'fa-file-invoice',
        'الاستلام والصرف' => 'fa-dolly',
        'العهد' => 'fa-hand-holding-heart',
        'المخزون' => 'fa-warehouse',
        'التقارير' => 'fa-chart-column',
        'الإعدادات' => 'fa-gear',
        'النظام' => 'fa-users-gear',
    ],

    'owner_user_id' => 1,
    'owner_only' => [
        'منظومة' => 'منظومة — لمالك النظام فقط، ومنها إضافة مستخدم',
    ],

    'specials' => [
        'عرض التكلفة' => 'إظهار أسعار التكلفة في الشاشات',
    ],

    'public' => [
        'dashboard', 'login', 'logout',
        'profile.edit', 'profile.update', 'profile.destroy',
        'password.*', 'verification.*',
        'sanctum.csrf-cookie', 'get.project.units',
        'impersonation.*',
    ],

    'modules' => [
        'purchase_requests' => [
            'label' => 'طلبات الشراء', 'group' => 'المشتريات',
            'actions' => ['create', 'update'],
            'controllers' => ['PurchaseRequestController'],
        ],
        'quotations' => [
            'label' => 'عروض الأسعار', 'group' => 'المشتريات',
            'actions' => ['create', 'update'],
            'controllers' => ['QuotationController', 'SupplierQuotationController'],
        ],
        'purchase_orders' => [
            'label' => 'أوامر التوريد', 'group' => 'المشتريات',
            'actions' => ['create', 'update'],
            'controllers' => ['PurchaseOrderController'],
        ],
        'goods_receipts' => [
            'label' => 'أذون الاستلام', 'group' => 'الاستلام والصرف',
            'actions' => ['create', 'update'],
            'routes' => ['goods-receipts.*'],
            'controllers' => ['GoodsReceiptController'],
        ],
        'receipt_reports' => [
            'label' => 'تقارير الاستلام', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['goods_receipts.reports.*'],
        ],
        'project_dispatches' => [
            'label' => 'أذون الصرف', 'group' => 'الاستلام والصرف',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectDispatchController', 'ProjectMultiDispatchController'],
        ],
        'dispatch_returns' => [
            'label' => 'مرتجع الصرف', 'group' => 'الاستلام والصرف',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectDispatchReturnController'],
        ],
        'unit_transfers' => [
            'label' => 'التحويل بين الوحدات', 'group' => 'الاستلام والصرف',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectUnitTransferController'],
        ],
        'custodies' => [
            'label' => 'إصدار العهد', 'group' => 'العهد',
            'actions' => ['create'],
            'routes' => ['custodies.index', 'custodies.create', 'custodies.store', 'custodies.show', 'custodies.print', 'custodies.get_*', 'custodies.store_custody_holder'],
        ],
        'custody_movements' => [
            'label' => 'حركات العهد', 'group' => 'العهد',
            'actions' => ['create'],
            'controllers' => ['CustodyMovementController'],
            'routes' => ['custody_returns.*', 'custody_damages.report'],
        ],
        'custody_statement' => [
            'label' => 'كشف حساب العهد', 'group' => 'العهد',
            'actions' => [],
            'routes' => ['custodies.statement_page'],
        ],
        'custody_holders' => [
            'label' => 'تقرير حاملي العهد', 'group' => 'العهد',
            'actions' => [],
            'routes' => ['custodies.holders_report'],
        ],
        'product_stocks' => [
            'label' => 'رصيد المخازن', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['WarehouseProductStockController'],
        ],
        'stock_movements' => [
            'label' => 'الحركات المخزنية', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['StockMovementController', 'BalanceMigrationController'],
        ],
        'warehouse_transfers' => [
            'label' => 'التحويل بين المخازن', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['WarehouseTransferController'],
        ],
        'transfer_requests' => [
            'label' => 'طلبات التحويل', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['TransferRequestController'],
        ],
        'dormant_products' => [
            'label' => 'الأصناف الراكدة', 'group' => 'المخزون',
            'actions' => [],
            'routes' => ['dormant_products.report'],
        ],
        'project_requirements' => [
            'label' => 'متطلبات المشروع', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectRequirementsController'],
        ],
        'scaffolds' => [
            'label' => 'إدارة السقالات', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['ScaffoldController'],
            'routes' => ['scaffolds.*'],
        ],
        'damaged_items' => [
            'label' => 'التالف', 'group' => 'المخزون',
            'actions' => ['create', 'update'],
            'controllers' => ['DamagedItemsController'],
        ],
        'stock_report' => [
            'label' => 'تقرير الأرصدة', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['stock_report', 'fetch_stock_data', 'get_warehouse_stocks', 'stock_alerts'],
        ],
        'minimum_stock' => [
            'label' => 'الحد الأدنى', 'group' => 'التقارير',
            'actions' => ['update'],
            'routes' => ['minimum_stock', 'minimum_stock.update', 'total_minimum_stock', 'total_minimum_stock.update'],
        ],
        'purchase_dispatch_report' => [
            'label' => 'تقرير الشراء والصرف', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['reports.purchase_dispatch', 'fetch_purchase_dispatch_data'],
        ],
        'movements_report' => [
            'label' => 'تقرير الحركات المخزنية', 'group' => 'التقارير',
            'actions' => [],
            'controllers' => ['StockMovementReportController', 'StockMovementPrintController'],
        ],
        'project_stock_reports' => [
            'label' => 'تقارير مخزون المشاريع', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['project-stocks-reports.*', 'reports.simple-net-transfers', 'reports.get-simple-net-transfers', 'compare.stocks.quick'],
        ],
        'price_compare' => [
            'label' => 'مقارنة سعر التكلفة', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['products.price.report'],
        ],
        'product_invoices' => [
            'label' => 'حركة مشتريات الصنف', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['product.invoices'],
        ],
        'price_changes' => [
            'label' => 'تغير أسعار الشراء', 'group' => 'التقارير',
            'actions' => [],
            'routes' => ['price.change.report'],
        ],
        'price_fix' => [
            'label' => 'تصحيح سعر الصنف', 'group' => 'التقارير',
            'actions' => ['update'],
            'routes' => ['fix.product.price', 'fix.product.price.update'],
            'controllers' => ['ProductPriceFixController'],
        ],
        'products' => [
            'label' => 'الأصناف', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['ProductController'],
        ],
        'categories' => [
            'label' => 'الفئات', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['CategoryController'],
        ],
        'suppliers' => [
            'label' => 'الموردين', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['SupplierController'],
        ],
        'warehouses' => [
            'label' => 'المخازن', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['WarehouseController'],
        ],
        'project_units' => [
            'label' => 'وحدات المشاريع', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['ProjectUnitController'],
        ],
        'composite_products' => [
            'label' => 'الأصناف المجمعة', 'group' => 'الإعدادات',
            'actions' => ['create', 'update'],
            'controllers' => ['ProductComponentController'],
        ],
        'users' => [
            'label' => 'المستخدمون', 'group' => 'النظام',
            'actions' => ['create', 'update'],
            'controllers' => ['UserController', 'RegisteredUserController', 'UserWarehouseController'],
        ],
        'permissions' => [
            'label' => 'الصلاحيات', 'group' => 'النظام',
            'actions' => ['update'],
            'controllers' => ['PermissionController'],
        ],
    ],
];
