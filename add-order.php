<?php
$pageKey   = 'create-order';
$editId    = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$pageTitle = $editId > 0 ? 'Edit Order' : 'Add New Order';
require __DIR__ . '/views/partials/layout_header.php';
require __DIR__ . '/views/create_order.php';
require __DIR__ . '/views/partials/layout_footer.php';
