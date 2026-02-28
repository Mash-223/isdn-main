<?php
switch ($user['role']) {
    case 'CUSTOMER':
        include 'dashboard_customer.php';
        break;
    case 'RDC_STAFF':
        include 'dashboard_rdc.php';
        break;
    case 'LOGISTICS':
        include 'dashboard_logistics.php';
        break;
    case 'HEAD_OFFICE':
        include 'dashboard_ho.php';
        break;
    default:
        echo '<div class="p-8 text-center text-rose-500 font-bold">Error: Role dashboard not configured.</div>';
        break;
}
?>
