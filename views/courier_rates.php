<?php
/**
 * View: Courier Rate Slab Editor (Admin Only)
 */
?>
<section id="tab-courier-rates" class="tab-panel active">
    <div class="orders-page-wrap">

        <!-- Top Page Header -->
        <div class="orders-page-header">
            <div class="orders-header-left">
                <h1 class="orders-main-title">Courier Rate Slab Editor</h1>
                <p class="orders-sub-title">Configure 1st Kg base rates, extra weight charges, and COD commission % used by Rate Calculator &amp; Orders.</p>
            </div>
            <div class="orders-header-right">
                <a href="rate-calculator.php" class="btn btn-outline-primary">Test in Rate Calculator &rarr;</a>
                <button type="button" class="btn btn-add-order-hero" id="btnSaveAllCourierRates">Save All Rate Slabs</button>
            </div>
        </div>

        <!-- Per-Courier Rate Cards Container -->
        <div id="courierRatesContainer" style="display:flex; flex-direction:column; gap:18px;">
            <div class="card orders-main-card" style="padding:28px;">
                <div class="skeleton-line" style="margin-bottom:10px;"></div>
                <div class="skeleton-line" style="width:70%;"></div>
            </div>
        </div>

    </div>
</section>
