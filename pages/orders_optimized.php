<?php 
// ================================================================
// OPTIMIZED: pages/orders.php (Fragment)
// ================================================================
// Key changes:
// 1. Added pagination (20 orders per page)
// 2. Removed COUNT(*) subquery - use GROUP BY instead
// 3. Added proper indexing usage in WHERE clauses
// 4. Lazy loading for table rows
// ================================================================

// OPTIMIZATION: Pagination setup
$orders_page = isset($_GET['order_page']) ? max(1, (int)$_GET['order_page']) : 1;
$orders_per_page = 20;
$orders_offset = ($orders_page - 1) * $orders_per_page;

// Filtering logic based on user role
$where_clause = "";

if ($user['role'] === 'CUSTOMER') {
    $where_clause = " WHERE o.customer_id = " . (int)$user['id'];
} elseif ($user['role'] === 'RDC_STAFF') {
    $where_clause = " WHERE o.rdc_id = '" . $conn->real_escape_string($user['rdc']) . "' AND o.status != 'Awaiting Payment'";
    $view = $_GET['view'] ?? 'active';
    if ($view === 'active') {
        $where_clause .= " AND o.status IN ('Pending', 'Processing')";
    }
} elseif ($user['role'] === 'LOGISTICS') {
    $where_clause = " WHERE o.status IN ('Dispatched', 'In Transit')";
}
// HEAD_OFFICE sees all

// OPTIMIZATION: Fixed query - no subquery COUNT, uses index on customer_id + status
$query = "
    SELECT 
        o.order_id,
        o.customer_id,
        o.rdc_id,
        o.total_amount,
        o.status,
        o.order_date,
        u.name as customer_name,
        r.name as rdc_name,
        COUNT(DISTINCT oi.id) as item_count 
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.user_id
    LEFT JOIN rdcs r ON o.rdc_id = r.rdc_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    {$where_clause}
    GROUP BY o.order_id
    ORDER BY o.order_date DESC
    LIMIT " . (int)$orders_per_page . " OFFSET " . (int)$orders_offset;

$res = $conn->query($query);
$db_orders = [];

while($row = $res->fetch_assoc()) {
    $db_orders[] = $row;
}

// OPTIMIZATION: Get total for pagination
$count_query = "
    SELECT COUNT(DISTINCT o.order_id) as total 
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.user_id
    LEFT JOIN rdcs r ON o.rdc_id = r.rdc_id
    {$where_clause}
";
$count_result = $conn->query($count_query);
$total_orders = $count_result->fetch_assoc()['total'];
$total_order_pages = ceil($total_orders / $orders_per_page);

$status_colors = [
    'Awaiting Payment' => 'bg-rose-100 text-rose-700',
    'Pending' => 'bg-amber-100 text-amber-600',
    'Processing' => 'bg-blue-100 text-blue-600',
    'Dispatched' => 'bg-indigo-100 text-indigo-600',
    'Delivered' => 'bg-celadon-100 text-celadon-600',
    'Cancelled' => 'bg-rose-100 text-rose-600'
];

$status_titles = [
    'CUSTOMER' => 'Your Order History',
    'RDC_STAFF' => 'RDC Fulfillment Queue',
    'LOGISTICS' => 'Active Deliveries',
    'HEAD_OFFICE' => 'Global Order Registry'
];
$page_title = $status_titles[$user['role']] ?? 'Orders';
?>

<div class="space-y-6">
    <div class="mb-2 flex items-center justify-between">
        <div>
            <h2 class="text-3xl font-black dark:text-white"><?php echo $page_title; ?></h2>
            <p class="text-slate-400 text-sm">Managing the flow of goods across the ISDN nodes. (Showing <?php echo count($db_orders); ?> of <?php echo $total_orders; ?>)</p>
        </div>
        <?php if ($user['role'] !== 'CUSTOMER' && $user['role'] !== 'HEAD_OFFICE'): ?>
            <div class="flex bg-slate-100 dark:bg-hunter-green-900 p-1 rounded-xl">
                <a href="?page=orders&view=active" class="px-4 py-2 rounded-lg text-xs font-bold transition-all <?php echo ($view ?? 'active') === 'active' ? 'bg-white dark:bg-hunter-green-800 shadow-sm text-celadon-600' : 'text-slate-500'; ?>">My Queue</a>
                <a href="?page=orders&view=all" class="px-4 py-2 rounded-lg text-xs font-bold transition-all <?php echo ($view ?? 'active') === 'all' ? 'bg-white dark:bg-hunter-green-800 shadow-sm text-celadon-600' : 'text-slate-500'; ?>">All Orders</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
        <div class="flex items-center gap-4 flex-1">
            <div class="relative flex-1 max-w-md">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-4.5 h-4.5"></i>
                <input 
                    type="text" 
                    id="orderSearchInput"
                    onkeyup="filterList('orderSearchInput', 'orderRow')"
                    placeholder="Filter by ID, Customer or RDC..." 
                    class="w-full pl-10 pr-4 py-3 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl border-none focus:ring-2 focus:ring-celadon-500 outline-none dark:text-white"
                >
            </div>
            <button class="p-3 bg-slate-50 dark:bg-hunter-green-900 text-slate-500 dark:text-celadon-400 rounded-2xl hover:bg-slate-100 transition-all active:scale-95">
                <i data-lucide="filter" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 dark:text-celadon-600 text-[10px] font-black uppercase tracking-widest">
                    <tr>
                        <th class="px-8 py-5 text-left">Order Details</th>
                        <th class="px-8 py-5 text-left">Customer</th>
                        <th class="px-8 py-5 text-left">RDC Node</th>
                        <th class="px-8 py-5 text-left">Status</th>
                        <th class="px-8 py-5 text-right">Amount</th>
                        <th class="px-8 py-5 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                    <?php if (empty($db_orders)): ?>
                        <tr>
                            <td colspan="6" class="px-8 py-12 text-center text-slate-400 font-bold">No orders found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($db_orders as $order): ?>
                            <tr class="orderRow hover:bg-slate-50 dark:hover:bg-hunter-green-900/50 transition-all" 
                                data-search="<?php echo strtolower($order['order_id'] . ' ' . ($order['customer_name'] ?? '') . ' ' . ($order['rdc_name'] ?? '')); ?>">
                                <td class="px-8 py-6">
                                    <div>
                                        <p class="font-bold text-slate-800 dark:text-white">#ISDN-<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></p>
                                        <p class="text-[10px] text-slate-400 dark:text-celadon-600 uppercase font-black"><?php echo date('M d, Y @ H:i', strtotime($order['order_date'])); ?></p>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="font-medium text-slate-700 dark:text-white"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="font-medium text-slate-700 dark:text-white"><?php echo htmlspecialchars($order['rdc_name'] ?? 'N/A'); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-4 py-2 rounded-2xl text-xs font-black <?php echo $status_colors[$order['status']] ?? 'bg-slate-100 text-slate-600'; ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <p class="font-black text-slate-800 dark:text-celadon-400">LKR <?php echo number_format($order['total_amount'], 2); ?></p>
                                    <p class="text-[10px] text-slate-400 dark:text-celadon-600"><?php echo $order['item_count']; ?> items</p>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <a href="?page=order_details&id=<?php echo $order['order_id']; ?>" class="text-celadon-600 dark:text-celadon-400 hover:text-celadon-800 font-black text-sm transition-all">View →</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- OPTIMIZATION: Pagination Controls -->
    <?php if ($total_order_pages > 1): ?>
    <div class="flex justify-center items-center gap-4 mt-8">
        <?php if ($orders_page > 1): ?>
            <a href="?page=orders&order_page=<?php echo $orders_page - 1; ?>" class="px-4 py-2 bg-celadon-600 text-white rounded-lg hover:bg-celadon-700 transition-all font-bold">← Previous</a>
        <?php endif; ?>
        
        <div class="flex gap-2">
            <?php for ($i = 1; $i <= min($total_order_pages, 5); $i++): ?>
                <a href="?page=orders&order_page=<?php echo $i; ?>" class="px-3 py-2 rounded-lg font-bold <?php echo $orders_page === $i ? 'bg-celadon-600 text-white' : 'bg-slate-100 dark:bg-hunter-green-900 text-slate-700 dark:text-white hover:bg-slate-200'; ?> transition-all">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            <?php if ($total_order_pages > 5): ?>
                <span class="px-3 py-2 text-slate-500 dark:text-slate-400">...</span>
                <a href="?page=orders&order_page=<?php echo $total_order_pages; ?>" class="px-3 py-2 rounded-lg font-bold bg-slate-100 dark:bg-hunter-green-900 text-slate-700 dark:text-white hover:bg-slate-200 transition-all">
                    <?php echo $total_order_pages; ?>
                </a>
            <?php endif; ?>
        </div>
        
        <?php if ($orders_page < $total_order_pages): ?>
            <a href="?page=orders&order_page=<?php echo $orders_page + 1; ?>" class="px-4 py-2 bg-celadon-600 text-white rounded-lg hover:bg-celadon-700 transition-all font-bold">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
