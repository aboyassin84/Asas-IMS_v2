<!-- السايدبار -->
<nav class="sidebar collapsed no-print" id="sidebar">
    <!-- اللوجو -->
    <a class="sidebar-brand" href="<?php echo e(route('dashboard')); ?>">
        <span class="brand-logo-wrap">
            <img src="<?php echo e(asset('/img/color_logoo.jpg')); ?>" alt="Logo">
        </span>
        <span class="ms-2 fw-bold sidebar-text brand-name brand-name-animated"><?php echo e(config('app.company_name')); ?></span>
    </a>

    <!-- قوائم التنقل -->
    <ul class="sidebar-nav">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('warehouse_transfers.view')): ?>
        <?php if($pendingTransfersCount > 0.0 || $inTransitTransfersCount > 0.0): ?>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle click-only-dropdown text-white d-flex justify-content-between align-items-center"
                    href="#" id="transfersDropdown" role="button" aria-expanded="false">
                    <div class="d-flex align-items-center">
                        <span class="bell-alert me-2 nav-ico ico-alert">🔔</span>
                        <span class="sidebar-text">تنبيهات التحويلات</span>
                    </div>
                    <span class="badge bg-danger rounded-pill">
                        <?php echo e($pendingTransfersCount + $inTransitTransfersCount); ?>

                    </span>
                </a>
                <ul class="dropdown-menu" aria-labelledby="transfersDropdown">
                    <?php if($pendingTransfersCount > 0.0): ?>
                        <li>
                            <a class="dropdown-item d-flex align-items-center"
                                href="<?php echo e(route('warehouse_transfers.Transfers')); ?>">
                                <span class="badge bg-warning text-dark me-2"><?php echo e($pendingTransfersCount); ?></span>
                                <i class="fas fa-clock me-2 nav-ico ico-clock"></i> إذن تحويل معلق
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if($inTransitTransfersCount > 0.0): ?>
                        <li>
                            <a class="dropdown-item d-flex align-items-center"
                                href="<?php echo e(route('warehouse_transfers.Transfers')); ?>">
                                <span class="badge bg-info text-dark me-2"><?php echo e($inTransitTransfersCount); ?></span>
                                <i class="fas fa-truck me-2 nav-ico ico-truck"></i> إذن تحويل في الطريق
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('purchase_requests.view')): ?>
        <li class="nav-item">
    <a class="nav-link" href="<?php echo e(route('purchase_requests.index')); ?>">
        <i class="fas fa-file-signature me-2 nav-ico ico-request"></i>
        <span class="sidebar-text">إدارة طلب المواد</span>
    </a>
</li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('goods_receipts.view')): ?>
        <!-- أذون الإستلامات -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="receiptsDropdown" role="button"
                aria-expanded="false">
                <i class="fas fa-clipboard-check me-2 nav-ico ico-in"></i>
                <span class="sidebar-text">أذون الإستلامات</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="receiptsDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('goods_receipts.create')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('goods-receipts.index')); ?>">
                        <i class="fas fa-plus-circle me-2 nav-ico ico-add"></i> إضافة أذن إستلام خامات
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('goods_receipts.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('goods-receipts.list')); ?>">
                        <i class="fas fa-list-alt me-2 nav-ico ico-list"></i> قائمة أذون الإستلام
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
      
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['project_dispatches.view', 'dispatch_returns.view'])): ?>
        <!-- أذون الصرف -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="dispatchDropdown" role="button"
                aria-expanded="false">
                <i class="fas fa-dolly me-2 nav-ico ico-out"></i>
                <span class="sidebar-text">أذون الصرف</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dispatchDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_dispatches.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('project-dispatches.index')); ?>">
                        <i class="fas fa-file-invoice me-2 nav-ico ico-out"></i> أذن صرف خامات
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('dispatch_returns.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('project-dispatch-returns.index')); ?>">
                        <i class="fas fa-undo-alt me-2 nav-ico ico-return"></i> مرتجع صرف خامات
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['project_stock_reports.view', 'purchase_dispatch_report.view', 'unit_transfers.view'])): ?>
        <!-- تقارير توزيع الأصناف -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="distributionDropdown" role="button"
                aria-expanded="false">
                <i class="fas fa-chart-pie me-2 nav-ico ico-report"></i>
                <span class="sidebar-text">التقارير</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="distributionDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('project-stocks-reports.matrix')); ?>">
                    <i class="fas fa-th-large me-2 nav-ico ico-report"></i> التقرير الشامل
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('purchase_dispatch_report.view')): ?>
                 <li><a class="dropdown-item" href="<?php echo e(route('stock_movements_report.index')); ?>">
                    <i class="fas fa-chart-line me-2 nav-ico ico-report"></i> تقرير عام
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('project-stocks-reports.product-movement')); ?>">
                        <i class="fas fa-exchange-alt me-2 nav-ico ico-move"></i> حركة صنف
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('reports.simple-net-transfers')); ?>">
                        <i class="fas fa-arrows-alt-h me-2 nav-ico ico-move"></i> التحويلات النشطة
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('unit_transfers.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('project-unit-transfers.index')); ?>">
                        <i class="fas fa-random me-2 nav-ico ico-move"></i> تحويل بين الوحدات
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('project-stocks-reports.unit-stocks')); ?>">
                        <i class="fas fa-chart-bar me-2 nav-ico ico-report"></i> توزيعات المخزون
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('project-stocks-reports.index')); ?>">
                        <i class="fas fa-boxes me-2 nav-ico ico-wh"></i> تقرير توزيعات الأصناف
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_stock_reports.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('project-stocks-reports.compare.stocks')); ?>">
                        <i class="fas fa-balance-scale me-2 nav-ico ico-balance"></i> مقارنة أرصدة المخازن مع الوحدات
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('movements_report.view')): ?>
         <li class="nav-item">
    <a class="nav-link" href="<?php echo e(route('stock_movements_report_print.index')); ?>">
        <i class="fas fa-clipboard-list me-2 nav-ico ico-report"></i>
        <span class="sidebar-text">تقرير بالحركات المخزنية</span>
    </a>
</li>
<?php endif; ?>
        

              <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['custodies.view', 'custody_movements.view', 'custody_statement.view', 'custody_holders.view'])): ?>
              <!-- الإدارة -->
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="managementDropdown" role="button"
        aria-expanded="false">
        <i class="fas fa-clipboard-user me-2 nav-ico ico-custody"></i>
        <span class="sidebar-text">إدارة العهد</span>
    </a>
    <ul class="dropdown-menu" aria-labelledby="managementDropdown">
        
        <!-- العهد -->
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('custodies.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custodies.index')); ?>">
                <i class="fas fa-clipboard-user me-2 nav-ico ico-custody"></i> سجل العهد
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custodies.create')); ?>">
                <i class="fas fa-plus me-2 nav-ico ico-custody"></i> إصدار عهدة
            </a>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('custody_movements.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custody_returns.index')); ?>">
                <i class="fas fa-undo-alt me-2 nav-ico ico-return"></i> حركات العهد
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custody_damages.report')); ?>">
                <i class="fas fa-unlink me-2 nav-ico ico-return"></i> تقرير توالف العهد
            </a>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('custody_statement.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custodies.statement_page')); ?>">
                <i class="fas fa-file-alt me-2 nav-ico ico-doc"></i> كشف حساب العهد
            </a>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('custody_holders.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('custodies.holders_report')); ?>">
                <i class="fas fa-users me-2 nav-ico ico-people"></i> تقرير حاملي العهد
            </a>
        </li>
        <?php endif; ?>
        
        <li><hr class="dropdown-divider"></li>
        
        <!--<li>-->
        <!--    <a class="dropdown-item" href="#">-->
        <!--        <i class="fas fa-file-signature me-2"></i> قائمة أذونات وطلبات الصرف-->
        <!--    </a>-->
        <!--</li>-->
        
    </ul>
</li>
<?php endif; ?>

        <!-- التقارير -->
        <!--<li class="nav-item dropdown">-->
        <!--    <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="reportsDropdown" role="button"-->
        <!--        aria-expanded="false">-->
        <!--        <i class="fas fa-chart-bar me-2"></i>-->
        <!--        <span class="sidebar-text">التقارير</span>-->
        <!--    </a>-->
        <!--    <ul class="dropdown-menu" aria-labelledby="reportsDropdown">-->
                
        <!--        <li><a class="dropdown-item" href="<?php echo e(route('reports.purchase_dispatch')); ?>">-->
        <!--            <i class="fas fa-chart-area me-2"></i> التقرير العام لحركة الأصناف-->
        <!--        </a></li>-->
                <!--<li><a class="dropdown-item" href="#">-->
                <!--    <i class="fas fa-file-alt me-2"></i> تقارير حركة أذونات الصرف-->
                <!--</a></li>-->
                <!--<li><a class="dropdown-item" href="#">-->
                <!--    <i class="fas fa-calculator me-2"></i> تقارير حركة تكلفة الصنف-->
                <!--</a></li>-->
                <!--<li><a class="dropdown-item" href="#">-->
                <!--    <i class="fas fa-truck me-2"></i> تقرير مشتريات بالمورد-->
                <!--</a></li>-->

                <!--<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>-->
                <!--    <li><a class="dropdown-item" href="#">-->
                <!--        <i class="fas fa-chart-bar me-2"></i> تقارير حركة الشراء-->
                <!--    </a></li>-->
                <!--<?php endif; ?>-->
        <!--        <li><a class="dropdown-item" href="<?php echo e(route('stock_alerts')); ?>">-->
        <!--            <i class="fas fa-exclamation-triangle me-2"></i> تنبيهات المخزون-->
        <!--        </a></li>-->
                <!--<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>-->
                <!--    <li><a class="dropdown-item" href="#">-->
                <!--        <i class="fas fa-coins me-2"></i> تقارير الأرباح-->
                <!--    </a></li>-->
                <!--    <li><a class="dropdown-item" href="#">-->
                <!--        <i class="fas fa-handshake me-2"></i> العملاء والموردين-->
                <!--    </a></li>-->
                <!--<?php endif; ?>-->
        <!--        <li><a class="dropdown-item" href="<?php echo e(route('stock_report')); ?>">-->
        <!--            <i class="fas fa-warehouse me-2"></i> أرصدة المخازن-->
        <!--        </a></li>-->
        <!--        
        <!--    </ul>-->
        <!--</li>-->

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['product_stocks.view', 'transfer_requests.view', 'warehouse_transfers.view', 'stock_movements.view', 'dormant_products.view', 'project_requirements.view'])): ?>
        <!-- المخازن -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="warehouseDropdown"
                role="button" aria-expanded="false">
                <i class="fas fa-warehouse me-2 nav-ico ico-wh"></i>
                <span class="sidebar-text">المخازن</span> 
                <?php if($pendingTransferRequests > 0.0): ?>
                    <span class="badge bg-danger"><?php echo e($pendingTransferRequests); ?></span>  
                <?php endif; ?>
            </a>
            <ul class="dropdown-menu" aria-labelledby="warehouseDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('product_stocks.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('products_stock.index')); ?>"> 
                    <i class="fas fa-box-open me-2 nav-ico ico-wh"></i> رصيد المخازن
                </a></li>
                <?php endif; ?>

                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('transfer_requests.view')): ?>
                <li>
                    <a class="dropdown-item d-flex justify-content-between align-items-center"
                        href="<?php echo e(route('transfer-requests.index')); ?>">
                        <div>
                            <i class="fas fa-exchange-alt me-2 nav-ico ico-move"></i>
                            طلبات التحويل
                        </div>
                        <?php if($pendingTransferRequests > 0.0): ?>
                            <span class="badge bg-warning"><?php echo e($pendingTransferRequests); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endif; ?>

                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('warehouse_transfers.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('warehouse_transfers.index')); ?>">
                    <i class="fas fa-truck-loading me-2 nav-ico ico-truck"></i> التحويل بين المخازن
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('stock_movements.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('stock_movements.index')); ?>">
                    <i class="fas fa-history me-2 nav-ico ico-list"></i> الحركات المخزنية
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('dormant_products.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('dormant_products.report')); ?>">
                    <i class="fas fa-box-archive me-2 nav-ico ico-dormant"></i> إدارة الرواكد
               </a></li>
               <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('project_requirements.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('project_requirements.index')); ?>">
                    <i class="fas fa-clipboard-list me-2 nav-ico ico-doc"></i> إدارة متطلبات المشروع
                </a></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('scaffolds.view')): ?>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown <?php echo e(Route::is('scaffolds.*') ? 'active' : ''); ?>" href="#" id="scaffoldsDropdown" role="button" aria-expanded="false">
                <i class="fas fa-helmet-safety me-2 nav-ico ico-scaffold"></i>
                <span class="sidebar-text">السقالات</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="scaffoldsDropdown">
                <li>
                    <a class="dropdown-item <?php echo e(Route::is('scaffolds.index') ? 'active' : ''); ?>" href="<?php echo e(route('scaffolds.index')); ?>">
                        <i class="fas fa-layer-group me-2 nav-ico ico-scaffold"></i> أرصدة السقالات
                    </a>
                </li>
                <li>
                    <a class="dropdown-item <?php echo e(Route::is('scaffolds.assemblies.index') ? 'active' : ''); ?>" href="<?php echo e(route('scaffolds.assemblies.index')); ?>">
                        <i class="fas fa-object-group me-2 nav-ico ico-scaffold"></i> التركيبات
                    </a>
                </li>
                <li>
                    <a class="dropdown-item <?php echo e(Route::is('scaffolds.report') ? 'active' : ''); ?>" href="<?php echo e(route('scaffolds.report')); ?>">
                        <i class="fas fa-chart-bar me-2 nav-ico ico-report"></i> تقرير الأرصدة
                    </a>
                </li>
                <li>
                    <a class="dropdown-item <?php echo e(Route::is('scaffolds.report.assemblies') ? 'active' : ''); ?>" href="<?php echo e(route('scaffolds.report.assemblies')); ?>">
                        <i class="fas fa-cubes me-2 nav-ico ico-report"></i> تقرير التركيبات
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['products.view', 'categories.view', 'suppliers.view', 'warehouses.view', 'project_units.view'])): ?>
                <!-- الإعدادات -->
                <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="settingsDropdown"
                role="button" aria-expanded="false">
                <i class="fas fa-cogs me-2 nav-ico ico-set"></i>
                <span class="sidebar-text">الإعدادات</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="settingsDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('products.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('products.index')); ?>">
                    <i class="fas fa-cube me-2 nav-ico ico-add"></i> إضافة الأصناف
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('categories.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('categories.index')); ?>">
                    <i class="fas fa-sitemap me-2 nav-ico ico-set"></i> إضافة الفئات
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('suppliers.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('suppliers.index')); ?>">
                    <i class="fas fa-truck me-2 nav-ico ico-truck"></i> إضافة الموردين
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('warehouses.view')): ?>
                <li><a class="dropdown-item" href="<?php echo e(route('warehouses.index')); ?>">
                    <i class="fas fa-warehouse me-2 nav-ico ico-wh"></i> إضافة المخازن
                </a></li>
                <?php endif; ?>
                <!--<li><a class="dropdown-item" href="<?php echo e(route('composite_products.index')); ?>">-->
                <!--    <i class="fas fa-puzzle-piece me-2"></i> الأصناف المجمعة-->
                <!--</a></li>-->
            </ul>
        </li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['price_compare.view', 'product_invoices.view', 'price_changes.view'])): ?>
        <!-- تقارير المراجعة -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="auditReportsDropdown" role="button"
                aria-expanded="false">
                <i class="fas fa-search-dollar me-2 nav-ico ico-audit"></i>
                <span class="sidebar-text">تقارير المراجعة</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="auditReportsDropdown">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('price_compare.view')): ?>
                 <li><a class="dropdown-item" href="<?php echo e(route('products.price.report')); ?>">
                    <i class="fas fa-chart-line me-2 nav-ico ico-price"></i> مقارنة سعر التكلفة
                </a></li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('product_invoices.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('product.invoices')); ?>">
                        <i class="fas fa-file-invoice-dollar me-2 nav-ico ico-price"></i> حركة مشتريات الصنف
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('price_changes.view')): ?>
                <li>
                    <a class="nav-link" href="<?php echo e(route('price.change.report')); ?>">
                        <i class="fas fa-tags me-2 nav-ico ico-price"></i> تقرير تغير أسعار الشراء
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['purchase_orders.view', 'quotations.view', 'suppliers.view', 'receipt_reports.view'])): ?>
        <!-- التوريدات -->
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="suppliesDropdown" role="button"
        aria-expanded="false">
        <i class="fas fa-truck-fast me-2 nav-ico ico-supply"></i>
        <span class="sidebar-text">التوريدات</span>
    </a>
    <ul class="dropdown-menu" aria-labelledby="suppliesDropdown">
        
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('purchase_orders.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('purchase_orders.index')); ?>">
                <i class="fas fa-file-contract me-2 nav-ico ico-supply"></i> إدارة التوريدات 
            </a>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('quotations.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('quotations.index')); ?>">
                <i class="fas fa-tags me-2 nav-ico ico-price"></i> عروض الأسعار 
            </a>
        </li>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('quotations.view')): ?>
        <li>
            <a class="dropdown-item" href="<?php echo e(route('supplier-quotations.comparisons-report')); ?>">
                <i class="fas fa-chart-bar me-2 nav-ico ico-report"></i> تقرير مقارنة العروض 
            </a>
        </li>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('suppliers.view')): ?>
        <li><a class="dropdown-item" href="<?php echo e(route('suppliers.index')); ?>">
                    <i class="fas fa-handshake me-2 nav-ico ico-people"></i> إدارة الموردين
                </a></li>
        <?php endif; ?>
        <!-- الموردين الخارجيين -->
        <!--<li>-->
        <!--    <a class="dropdown-item" href="#">-->
        <!--        <i class="fas fa-globe-asia me-2"></i> الموردين الخارجيين-->
        <!--    </a>-->
        <!--</li>-->
        
        <!-- التوريدات الخارجية - أصبحت في قائمة فرعية -->
        <!--<li class="dropdown-submenu">-->
        <!--    <a class="dropdown-item dropdown-toggle" href="#">-->
        <!--        <i class="fas fa-file-export me-2"></i> التوريدات الخارجية-->
        <!--    </a>-->
        <!--    <ul class="dropdown-menu">-->
        <!--        <li>-->
        <!--            <a class="dropdown-item" href="#">-->
        <!--                <i class="fas fa-shopping-cart me-2"></i> أوامر التوريد الخارجية-->
        <!--            </a>-->
        <!--        </li>-->
        <!--        <li>-->
        <!--            <a class="dropdown-item" href="#">-->
        <!--                <i class="fas fa-plus-circle me-2"></i> تسجيل عرض سعر خارجي-->
        <!--            </a>-->
        <!--        </li>-->
        <!--    </ul>-->
        <!--</li>-->

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('receipt_reports.view')): ?>
        <li class="dropdown-submenu">
            <a class="dropdown-item dropdown-toggle" href="#">
                <i class="fas fa-chart-line me-2 nav-ico ico-report"></i> التقارير
            </a>
            <ul class="dropdown-menu">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('receipt_reports.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('goods_receipts.reports.order-receipt-mix')); ?>">
                        <i class="fas fa-clipboard-list me-2 nav-ico ico-report"></i> تقرير التوريدات العام
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('receipt_reports.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('goods_receipts.reports.by-warehouse')); ?>">
                        <i class="fas fa-warehouse me-2 nav-ico ico-wh"></i> تقرير الأستلام بالمخزن
                    </a>
                </li>
                <?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('receipt_reports.view')): ?>
                <li>
                    <a class="dropdown-item" href="<?php echo e(route('goods_receipts.reports.by-product')); ?>">
                        <i class="fas fa-boxes me-2 nav-ico ico-in"></i> تقرير الأستلام بالصنف
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
    </ul>
</li>
<?php endif; ?>

        <!-- قائمة المستخدم -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle click-only-dropdown" href="#" id="userDropdown"
                role="button" aria-expanded="false">
                <i class="fas fa-user-circle me-2 nav-ico ico-user"></i>
                <?php if(auth()->guard()->check()): ?>
                    <span class="sidebar-text"><?php echo e(Auth::user()->name); ?></span>
                <?php endif; ?>
            </a>
            <ul class="dropdown-menu" aria-labelledby="userDropdown">
                <li><a class="dropdown-item" href="<?php echo e(route('profile.edit')); ?>">
                    <i class="fas fa-id-card me-2 nav-ico ico-user"></i> الملف الشخصي
                </a></li>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('permissions.view')): ?>
                    <li><a class="dropdown-item" href="<?php echo e(route('permissions.index')); ?>">
                        <i class="fas fa-key me-2 nav-ico ico-key"></i> الصلاحيات
                    </a></li>
                    <?php endif; ?>
                     <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                    <li><a class="dropdown-item" href="<?php echo e(route('register')); ?>">
                        <i class="fas fa-user-plus me-2 nav-ico ico-add"></i> إضافة مستخدم
                    </a></li>
                                    <?php endif; ?>
   <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
                    <li><a class="dropdown-item" href="<?php echo e(route('users.index')); ?>">
                        <i class="fas fa-users-cog me-2 nav-ico ico-people"></i> إدارة المستخدمين
                    </a></li>
                       <?php endif; ?>
                <?php
                    $canImpersonate = empty($impersonating) && auth()->check() && (
                        auth()->user()->can('users.view')
                        || auth()->user()->can('permissions.view')
                        || auth()->user()->can('منظومة')
                    );
                ?>
                <?php if($canImpersonate): ?>
                    <li><a class="dropdown-item" href="<?php echo e(route('impersonation.index')); ?>">
                        <i class="fas fa-user-secret me-2 nav-ico ico-people"></i> تقمص حساب
                    </a></li>
                <?php endif; ?>
                <li>
                    <form method="POST" action="<?php echo e(route('logout')); ?>" id="logoutForm">
                        <?php echo csrf_field(); ?>
                        <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
                            <i class="fas fa-sign-out-alt me-2 nav-ico ico-logout"></i> تسجيل الخروج
                        </a>
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</nav>

<script>
    if (!document.documentElement.classList.contains('sb-collapsed')) {
        document.getElementById('sidebar').classList.remove('collapsed');
    }
</script>
<div class="sb-backdrop no-print" id="sbBackdrop" hidden></div>
<div class="nav-palette" id="navPalette" hidden>
    <div class="nav-palette-backdrop" data-close="1"></div>
    <div class="nav-palette-panel" role="dialog" aria-label="بحث الصفحات">
        <div class="nav-palette-search">
            <i class="fas fa-search"></i>
            <input id="navPaletteInput" type="search" placeholder="ابحث عن الصفحة" autocomplete="off">
            <button type="button" class="nav-palette-esc" data-close="1" aria-label="إغلاق"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="nav-palette-list" id="navPaletteList"></div>
    </div>
</div>

<style>
    /* ضمان أن المودال فوق السايدبار */
    .modal {
        z-index: 1050 !important;
    }

    .modal-backdrop {
        z-index: 1040 !important;
    }

    /* تنسيق السايدبار - محافظ على اللون الأصلي */
    .sidebar {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: var(--sb-open, 250px);
        background: #1a2029;
        color: #fff;
        transition: width 0.3s ease;
        z-index: 999;
        overflow-y: auto;
        box-shadow: -2px 0 8px rgba(0, 0, 0, 0.15);
        font-family: 'Cairo', sans-serif;
    }

    .sidebar.collapsed {
        width: var(--sb-closed, 70px);
    }

    .sidebar.collapsed .sidebar-text,
    .sidebar.collapsed .dropdown-toggle::after,
    .sidebar.collapsed .sidebar-brand span {
        display: none;
    }

    .sidebar.collapsed .nav-link {
        justify-content: center;
        align-items: center;
        padding: 12px;
    }

    /* تنسيق اللوجو واسم الشركة */
    .sidebar-brand {
        display: flex;
        align-items: center;
        padding: 14px 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        text-decoration: none;
        gap: 4px;
        overflow: hidden;
    }

    .brand-logo-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 42px;
        flex-shrink: 0;
        background: #fff;
        border-radius: 12px;
        animation: logoPulse 3.2s ease-in-out infinite;
    }

    .sidebar-brand img {
        height: 30px;
        width: auto;
        animation: logoTilt 3.8s ease-in-out infinite;
    }

    .sidebar-brand:hover .brand-logo-wrap {
        animation: logoBounce 0.65s ease;
    }

    .brand-name {
        font-size: 15px;
        line-height: 1.3;
        background: linear-gradient(90deg, #f0d39a 0%, #d4a856 45%, #b88a33 90%);
        background-size: 200% auto;
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        animation: brandShine 5s linear infinite;
        white-space: nowrap;
    }

    @keyframes logoTilt {
        0%, 100% { transform: rotate(-5deg) translateY(0); }
        50% { transform: rotate(5deg) translateY(-4px); }
    }

    @keyframes logoPulse {
        0%, 100% {
            box-shadow: 0 0 0 2px rgba(212, 168, 86, 0.28), 0 0 8px rgba(212, 168, 86, 0.18);
        }
        50% {
            box-shadow: 0 0 0 4px rgba(212, 168, 86, 0.5), 0 0 16px rgba(212, 168, 86, 0.4);
        }
    }

    @keyframes logoBounce {
        0% { transform: scale(1) rotate(0deg); }
        35% { transform: scale(1.12) rotate(-10deg); }
        65% { transform: scale(0.94) rotate(8deg); }
        100% { transform: scale(1) rotate(0deg); }
    }

    @keyframes brandShine {
        0% { background-position: 0% center; }
        100% { background-position: 200% center; }
    }

    /* تنسيق القوائم - كما هو مع تحسين بسيط للأيقونات */
    .sidebar-nav {
        padding: 10px;
    }

    .sidebar-nav .nav-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        color: #fff;
        border-radius: 8px;
        margin-bottom: 4px;
        transition: all 0.2s ease;
        font-size: 16px;
        font-family: 'Cairo', sans-serif;
    }

    .sidebar-nav .nav-link:hover,
    .sidebar-nav .nav-link.active,
    .sidebar-nav .nav-link.dropdown-toggle.open,
    .sidebar-nav .nav-link.dropdown-toggle[aria-expanded="true"],
    .sidebar-nav .nav-item.dropdown:has(> .dropdown-menu.show) > .nav-link {
        background: linear-gradient(90deg, rgba(212, 168, 86, 0.14), rgba(212, 168, 86, 0.32));
        color: #f0d39a;
        font-weight: 800;
        box-shadow: inset -3px 0 0 #d4a856;
    }

    .sidebar-nav .nav-link:hover i,
    .sidebar-nav .nav-link.active i,
    .sidebar-nav .nav-link.dropdown-toggle.open i,
    .sidebar-nav .nav-link.dropdown-toggle[aria-expanded="true"] i,
    .sidebar-nav .nav-item.dropdown:has(> .dropdown-menu.show) > .nav-link i {
        transform: scale(1.18);
        filter: brightness(1.25) drop-shadow(0 0 4px currentColor);
        color: #d4a856;
    }

    .sidebar-nav > .nav-item > .nav-link.dropdown-toggle::after {
        margin-right: auto;
        margin-left: 6px;
        transition: transform .2s ease;
        opacity: .75;
    }

    .sidebar-nav > .nav-item > .nav-link.dropdown-toggle.open::after,
    .sidebar-nav > .nav-item > .nav-link.dropdown-toggle[aria-expanded="true"]::after,
    .sidebar-nav .nav-item.dropdown:has(> .dropdown-menu.show) > .nav-link.dropdown-toggle::after {
        transform: rotate(-180deg);
        opacity: 1;
        filter: brightness(1.2);
    }

    /* تنسيق الأيقونات - حجم وتنسيق موحد */
    .sidebar-nav .nav-link i,
    .sidebar-nav .nav-link .nav-ico {
        font-size: 16px;
        width: 24px;
        text-align: center;
        transition: transform 0.2s ease, filter 0.2s ease;
        flex-shrink: 0;
    }

    /* تنسيق القوائم المنسدلة - كما هو */
    .sidebar-nav .dropdown-menu {
        position: static !important;
        width: 100%;
        background: transparent;
        border-right: 2px solid rgba(255, 255, 255, 0.12);
        border: none;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        border-radius: 8px;
        margin-top: 0;
        padding: 0;
        margin: 0;
        transform: none !important;
        top: auto !important;
        left: auto !important;
        display: none;
        border-radius: 3px;
    }

    .sidebar-nav .dropdown-menu.show {
        display: block;
    }

    .sidebar-nav .dropdown-item,
    .sidebar-nav .dropdown-menu .nav-link {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        text-align: right;
        padding: 12px 28px 8px 16px;
        color: #fffefe;
        font-size: 16px;
        transition: all 0.2s ease;
        font-family: 'Cairo', sans-serif;
        text-shadow:
            1px 1px 2px rgba(0, 0, 0, 2),
            -1px 1px 2px rgba(0, 0, 0, 2),
            1px -1px 2px rgba(0, 0, 0, 0.9),
            -1px -1px 2px rgba(0, 0, 0, 0.9);
    }

    .sidebar-nav .dropdown-item:hover,
    .sidebar-nav .dropdown-item.active,
    .sidebar-nav .dropdown-menu .nav-link:hover,
    .sidebar-nav .dropdown-menu .nav-link.active {
        background: rgba(212, 168, 86, 0.16);
        color: #d4a856;
        font-weight: 700;
    }

    /* تحسين تنسيق الأيقونات في القوائم المنسدلة */
    .sidebar-nav .dropdown-item i {
        font-size: 14px;
        width: 20px;
        margin-left: 8px;
        text-align: center;
        flex-shrink: 0;
    }

    .sidebar-nav .dropdown-item:hover i {
        transform: scale(1.15);
        filter: brightness(1.25) drop-shadow(0 0 4px currentColor);
    }

    /* ألوان الأيقونات حسب نوع القائمة */
    .ico-alert { color: #d4a856; }
    .ico-request { color: #4fc3f7; }
    .ico-in { color: #69f0ae; }
    .ico-out { color: #ffab40; }
    .ico-report { color: #ce93d8; }
    .ico-custody { color: #f48fb1; }
    .ico-wh { color: #80deea; }
    .ico-set { color: #ffd54f; }
    .ico-audit { color: #90caf9; }
    .ico-supply { color: #ffcc80; }
    .ico-user { color: #80cbc4; }
    .ico-add { color: #81c784; }
    .ico-list { color: #64b5f6; }
    .ico-return { color: #ff8a65; }
    .ico-people { color: #ba68c8; }
    .ico-doc { color: #a5d6a7; }
    .ico-move { color: #4dd0e1; }
    .ico-balance { color: #fff176; }
    .ico-truck { color: #ffb74d; }
    .ico-clock { color: #ffd54f; }
    .ico-key { color: #ffe082; }
    .ico-logout { color: #ef9a9a; }
    .ico-price { color: #ffd54f; }
    .ico-dormant { color: #bcaaa4; }
    .ico-scaffold { color: #cbd5e1; }

    /* تنسيق القوائم الفرعية - كما هو */
    .dropdown-submenu {
        position: relative;
    }

    .dropdown-submenu > .dropdown-menu {
        top: 0;
        right: 100%;
        margin-top: -6px;
        margin-right: -1px;
        border-radius: 6px;
        display: none;
        position: absolute;
        background: #2a3340;
        border: 1px solid rgba(212, 168, 86, .28);
        min-width: 200px;
        z-index: 1001;
    }

    .dropdown-submenu.show-submenu > .dropdown-menu {
        display: block;
    }

    /* سهم القوائم الفرعية - كما هو */
    .dropdown-submenu > .dropdown-item.dropdown-toggle::after {
        content: "◀";
        float: left;
        margin-left: 5px;
        border: none;
        transition: transform 0.3s;
    }

    .dropdown-submenu.show-submenu > .dropdown-item.dropdown-toggle::after {
        transform: rotate(-90deg);
    }
    
    @media print {
        .sidebar-toggle {
             display: none !important;
        }
        
    }
    .nav-palette { position: fixed; inset: 0; z-index: 3000; display: flex; align-items: flex-start; justify-content: center; padding: 12vh 16px 16px; }
    .nav-palette[hidden] { display: none !important; }
    .nav-palette-backdrop { position: absolute; inset: 0; background: rgba(4, 12, 24, 0.72); }
    .nav-palette-panel { position: relative; width: min(560px, 100%); background: #1a2029; border: 1px solid rgba(212, 168, 86, 0.35); border-radius: 22px; overflow: hidden; }
    .nav-palette-search { display: flex; align-items: center; gap: 10px; margin: 16px; padding: 6px 12px; border-radius: 999px; border: 1px solid rgba(212, 168, 86, 0.45); color: #111; background: #fff; box-shadow: 0 0 0 4px rgba(212,168,86,.12); }
    .nav-palette-search input { flex: 1; border: 0; outline: 0; background: #fff !important; color: #111 !important; caret-color: #111; text-align: center; font-weight: 700; -webkit-text-fill-color: #111; }
    .nav-palette-search input::placeholder { color: #6b7280; -webkit-text-fill-color: #6b7280; text-align: center; }
    .nav-palette-search > i { color: #d4a856; }
    .nav-palette-esc { border: 0; background: transparent; color: #b88a33; }
    .nav-palette-list { max-height: 46vh; overflow: auto; padding: 0 12px 14px; }
    .nav-hit { width: 100%; text-align: right; border: 0; background: transparent; color: #fff; border-radius: 10px; padding: 10px 12px; }
    .nav-hit:hover { background: rgba(212, 168, 86, 0.16); }

    /* زر التبديل - كما هو */
    .sidebar-toggle {
        position: fixed;
        top: 15px;
        right: 265px;
        z-index: 1010;
        background: #222a35;
        color: #d4a856;
        border: 1px solid rgba(212, 168, 86, .4);
        border-radius: 50%;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: right 0.3s ease, transform 0.2s ease;
        box-shadow: 0 0 0 2px rgba(212, 168, 86, 0.25);
    }

    .sidebar-toggle:hover {
        transform: rotate(90deg);
        color: #fff;
    }

    .sidebar-toggle.collapsed {
        right: 70px;
    }

    /* تعطيل القوائم المنسدلة عند الإغلاق - كما هو */
    .sidebar.collapsed .dropdown-toggle {
        pointer-events: none;
    }

    .sidebar.collapsed .dropdown-menu {
        display: none !important;
    }

    /* التصميم المتجاوب - كما هو */
    @media (max-width: 768px) {
        .sidebar {
            width: 240px;
            transform: translateX(100%);
        }

        .sidebar.active {
            transform: translateX(0);
        }

        .sidebar-toggle {
            right: 15px;
        }

        .sidebar-toggle.collapsed {
            right: 15px;
        }
    }

    /* إزاحة المحتوى عند فتح السايدبار - كما هو */
    .container {
        width: 100%;
        transition: transform 0.3s ease;
    }

    .sidebar.collapsed .brand-logo-wrap {
        width: 34px;
        height: 34px;
        border-radius: 10px;
    }

    .sidebar.collapsed .sidebar-brand img {
        height: 22px;
        width: auto;
    }

    .sidebar.collapsed .sidebar-brand {
        justify-content: center;
        padding: 12px 8px;
    }

    /* تنسيق أيقونة الجرس في السايدبار - كما هو */
    .bell-alert {
        font-size: 18px;
        transition: transform 0.4s ease;
    }

    /* تنسيق الجرس عند تصغير السايدبار - كما هو */
    .sidebar.collapsed .bell-alert {
        font-size: 24px;
        display: block !important;
        margin: 0 auto;
        animation: bellShake 1.5s ease-in-out infinite;
    }

    /* إضافة حركة اهتزاز للجرس - كما هو */
    @keyframes bellShake {
        0% { transform: rotate(0deg); }
        10% { transform: rotate(10deg); }
        20% { transform: rotate(-10deg); }
        30% { transform: rotate(25deg); }
        40% { transform: rotate(-25deg); }
        50% { transform: rotate(10deg); }
        60% { transform: rotate(-10deg); }
        70% { transform: rotate(5deg); }
        100% { transform: rotate(-5deg); }
    }

    /* التأكد من أن الجرس يظهر في القائمة المنسدلة حتى في الوضع المغلق - كما هو */
    .sidebar.collapsed .nav-link .bell-alert {
        visibility: visible;
    }

    /* ضمان عدم إخفاء الجرس مع النصوص في الوضع المغلق - كما هو */
    .sidebar.collapsed .nav-link .bell-alert {
        display: inline-block !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .brand-logo-wrap,
        .sidebar-brand img,
        .brand-name,
        .bell-alert {
            animation: none !important;
        }
    }


@media print {
    .no-print {
        display: none !important;
    }
}

</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const mainContainer = document.getElementById('container');

        function currentPath() {
            return (window.location.pathname.replace(/\/+$/, '') || '/');
        }

        function linkPath(anchor) {
            const href = anchor.getAttribute('href');
            if (!href || href === '#') return null;
            try {
                const url = new URL(href, window.location.origin);
                if (url.origin !== window.location.origin) return null;
                return url.pathname.replace(/\/+$/, '') || '/';
            } catch (e) {
                return null;
            }
        }

        function findCurrentLink() {
            const path = currentPath();
            let best = null;
            let bestLen = -1;
            sidebar.querySelectorAll('.sidebar-nav a[href]').forEach(function (link) {
                const p = linkPath(link);
                if (!p || p === '/') return;
                if (path === p || path.startsWith(p + '/')) {
                    if (p.length > bestLen) {
                        bestLen = p.length;
                        best = link;
                    }
                }
            });
            return best;
        }

        function closeAllMenus() {
            sidebar.querySelectorAll('.dropdown-menu.show').forEach(function (menu) {
                menu.classList.remove('show');
            });
            sidebar.querySelectorAll('.dropdown-submenu.show-submenu').forEach(function (sub) {
                sub.classList.remove('show-submenu');
            });
            sidebar.querySelectorAll('.click-only-dropdown[aria-expanded="true"], .click-only-dropdown.open').forEach(function (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                toggle.classList.remove('open');
            });
        }

        function openCurrentSection() {
            const link = findCurrentLink();
            if (!link) return;
            link.classList.add('active');
            const submenu = link.closest('.dropdown-submenu');
            if (submenu) submenu.classList.add('show-submenu');
            const item = link.closest('.sidebar-nav > .nav-item.dropdown');
            if (!item) return;
            const menu = item.querySelector(':scope > .dropdown-menu');
            const toggle = item.querySelector(':scope > .click-only-dropdown');
            if (menu) menu.classList.add('show');
            if (toggle) {
                toggle.classList.add('active', 'open');
                toggle.setAttribute('aria-expanded', 'true');
            }
        }

        function setCollapsed(collapsed) {
            sidebar.classList.toggle('collapsed', collapsed);
            document.documentElement.classList.toggle('sb-collapsed', collapsed);
            if (toggleBtn) toggleBtn.classList.toggle('collapsed', collapsed);
            localStorage.setItem('ims.sidebar.collapsed', collapsed ? '1' : '0');
            if (collapsed) {
                closeAllMenus();
            } else {
                openCurrentSection();
            }
        }

        setCollapsed(localStorage.getItem('ims.sidebar.collapsed') !== '0');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                setCollapsed(!sidebar.classList.contains('collapsed'));
            });
        }

        // إدارة القوائم المنسدلة الرئيسية
        const mainDropdownToggles = document.querySelectorAll('.click-only-dropdown');
        mainDropdownToggles.forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const dropdownMenu = this.nextElementSibling;
                const isCurrentlyOpen = dropdownMenu.classList.contains('show');

                document.querySelectorAll('.sidebar-nav > .nav-item > .dropdown-menu.show')
                    .forEach(menu => {
                        if (menu !== dropdownMenu) {
                            menu.classList.remove('show');
                            menu.querySelectorAll('.dropdown-submenu').forEach(sub => {
                                sub.classList.remove('show-submenu');
                            });
                            const otherToggle = menu.previousElementSibling;
                            if (otherToggle) {
                                otherToggle.classList.remove('open');
                                otherToggle.setAttribute('aria-expanded', 'false');
                            }
                        }
                    });

                dropdownMenu.classList.toggle('show', !isCurrentlyOpen);
                this.classList.toggle('open', !isCurrentlyOpen);
                this.setAttribute('aria-expanded', !isCurrentlyOpen ? 'true' : 'false');
            });
        });

        // إدارة القوائم الفرعية
        const submenuToggles = document.querySelectorAll('.dropdown-submenu > .dropdown-item.dropdown-toggle');
        submenuToggles.forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const parentSubmenu = this.closest('.dropdown-submenu');
                const isCurrentlyOpen = parentSubmenu.classList.contains('show-submenu');

                // إغلاق القوائم الفرعية الأخرى في نفس القائمة
                const parentDropdown = parentSubmenu.closest('.dropdown-menu');
                if (parentDropdown) {
                    parentDropdown.querySelectorAll('.dropdown-submenu.show-submenu').forEach(otherSub => {
                        if (otherSub !== parentSubmenu) {
                            otherSub.classList.remove('show-submenu');
                        }
                    });
                }

                parentSubmenu.classList.toggle('show-submenu', !isCurrentlyOpen);
            });
        });

        // إغلاق القوائم المنسدلة وطي السايدبار عند النقر خارج السايدبار
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.sidebar') && !e.target.closest('#appTopbar') && !e.target.closest('#navPalette')) {
                // إغلاق جميع القوائم المنسدلة
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                });
                document.querySelectorAll('.dropdown-submenu.show-submenu').forEach(sub => {
                    sub.classList.remove('show-submenu');
                });

                // إذا كان السايدبار مفتوحاً (غير مطوي) فإننا نطويه
                if (!sidebar.classList.contains('collapsed')) {
                    setCollapsed(true);
                }
            }
        });

        // التأكد من ظهور أيقونة الجرس
        const bellIcons = document.querySelectorAll('.bell-alert');
        bellIcons.forEach(bell => {
            bell.style.display = 'inline-block';
        });

        const finderButtons = [document.getElementById('tbSearch')];
        const palette = document.getElementById('navPalette');
        const paletteInput = document.getElementById('navPaletteInput');
        const paletteList = document.getElementById('navPaletteList');
        if (palette && paletteInput && paletteList) {
            function openPalette() {
                palette.hidden = false;
                paletteInput.value = '';
                renderHits('');
                paletteInput.focus();
            }
            function closePalette() { palette.hidden = true; }
            function renderHits(query) {
                const q = query.trim();
                const links = Array.from(sidebar.querySelectorAll('a[href]')).filter(function (link) {
                    return link.getAttribute('href') && link.getAttribute('href') !== '#' && !link.classList.contains('sidebar-brand');
                });
                paletteList.innerHTML = '';
                links.forEach(function (link) {
                    const text = (link.innerText || '').replace(/\s+/g, ' ').trim();
                    if (!text || (q && text.indexOf(q) === -1)) return;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'nav-hit';
                    button.textContent = text;
                    button.addEventListener('click', function () { window.location.href = link.href; });
                    paletteList.appendChild(button);
                });
            }
            finderButtons.forEach(function (button) {
                if (button) button.addEventListener('click', openPalette);
            });
            palette.querySelectorAll('[data-close]').forEach(function (node) {
                node.addEventListener('click', closePalette);
            });
            paletteInput.addEventListener('input', function () { renderHits(paletteInput.value); });
            document.addEventListener('keydown', function (event) {
                if ((event.ctrlKey || event.metaKey) && (event.key === 'k' || event.key === 'K')) {
                    event.preventDefault();
                    openPalette();
                }
                if (event.key === 'Escape') closePalette();
            });
        }
    });
</script><?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/layouts/navigation.blade.php ENDPATH**/ ?>