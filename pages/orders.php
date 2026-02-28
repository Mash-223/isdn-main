<?php 
// Filtering logic based on user role
$query = "
    SELECT o.*, u.name as customer_name, r.name as rdc_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count 
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    JOIN rdcs r ON o.rdc_id = r.rdc_id
";

$view = $_GET['view'] ?? 'active';

if ($user['role'] === 'CUSTOMER') {
    $query .= " WHERE o.customer_id = " . (int)$user['id'];
} elseif ($user['role'] === 'RDC_STAFF') {
    $query .= " WHERE o.rdc_id = '" . $conn->real_escape_string($user['rdc']) . "' AND o.status != 'Awaiting Payment'";
    if ($view === 'active') {
        $query .= " AND o.status IN ('Pending', 'Processing')";
    }
} elseif ($user['role'] === 'LOGISTICS') {
    $query .= " WHERE o.status IN ('Dispatched', 'In Transit')";
}
// HEAD_OFFICE sees all (including Awaiting Payment for audit)

$query .= " ORDER BY o.order_date DESC";
$res = $conn->query($query);
$db_orders = [];

$status_colors = [
    'Awaiting Payment' => 'bg-rose-100 text-rose-700',
    'Pending' => 'bg-amber-100 text-amber-600',
    'Processing' => 'bg-blue-100 text-blue-600',
    'Dispatched' => 'bg-indigo-100 text-indigo-600',
    'Delivered' => 'bg-celadon-100 text-celadon-600',
    'Cancelled' => 'bg-rose-100 text-rose-600'
];

while($row = $res->fetch_assoc()) {
    $db_orders[] = $row;
}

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
            <p class="text-slate-400 text-sm">Managing the flow of goods across the ISDN nodes.</p>
        </div>
        <?php if ($user['role'] !== 'CUSTOMER' && $user['role'] !== 'HEAD_OFFICE'): ?>
            <div class="flex bg-slate-100 dark:bg-hunter-green-900 p-1 rounded-xl">
                <a href="?page=orders&view=active" class="px-4 py-2 rounded-lg text-xs font-bold transition-all <?php echo $view === 'active' ? 'bg-white dark:bg-hunter-green-800 shadow-sm text-celadon-600' : 'text-slate-500'; ?>">My Queue</a>
                <a href="?page=orders&view=all" class="px-4 py-2 rounded-lg text-xs font-bold transition-all <?php echo $view === 'all' ? 'bg-white dark:bg-hunter-green-800 shadow-sm text-celadon-600' : 'text-slate-500'; ?>">All Orders</a>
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
                            <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors group/row orderRow" 
                                data-search="#ISDN-<?php echo $order['order_id'] . ' ' . strtolower($order['customer_name']) . ' ' . strtolower($order['rdc_name']); ?>">
                                <td class="px-8 py-6">
                                    <p class="font-black dark:text-white">#ISDN-<?php echo $order['order_id']; ?></p>
                                    <div class="flex items-center gap-2">
                                        <p class="text-[10px] text-slate-400 font-medium"><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
                                        <span class="w-1 h-1 bg-slate-300 rounded-full"></span>
                                        <p class="text-[10px] text-celadon-600 font-bold"><?php echo $order['item_count']; ?> Items</p>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="font-bold text-hunter-green-950 dark:text-white text-sm"><?php echo $order['customer_name']; ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-slate-500 dark:text-celadon-400 text-sm font-medium"><?php echo $order['rdc_name']; ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?php echo $status_colors[$order['status']] ?? 'bg-slate-100 text-slate-600'; ?> dark:bg-white/5">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <p class="font-black dark:text-white">LKR <?php echo number_format($order['total_amount']); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex justify-center items-center gap-2">
                                        <?php if ($user['role'] === 'RDC_STAFF' && $order['status'] === 'Pending'): ?>
                                            <button onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'Processing')" class="px-3 py-1.5 bg-celadon-100 text-celadon-700 rounded-lg text-[10px] font-bold hover:bg-celadon-600 hover:text-white transition-all">Process</button>
                                        <?php elseif ($user['role'] === 'RDC_STAFF' && $order['status'] === 'Processing'): ?>
                                            <button onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'Dispatched')" class="px-3 py-1.5 bg-indigo-100 text-indigo-700 rounded-lg text-[10px] font-bold hover:bg-indigo-600 hover:text-white transition-all">Dispatch</button>
                                        <?php elseif ($user['role'] === 'LOGISTICS' && $order['status'] === 'Dispatched'): ?>
                                            <button onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'In Transit')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg text-[10px] font-bold hover:bg-blue-600 hover:text-white transition-all">Ship</button>
                                        <?php endif; ?>

                                        <button onclick="window.location.href='?page=order_details&id=<?php echo $order['order_id']; ?>'" class="p-2.5 text-slate-400 hover:text-celadon-600 transition-all duration-300 hover:bg-slate-50 dark:hover:bg-hunter-green-900 rounded-xl" title="View Details">
                                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function updateOrderStatus(orderId, newStatus) {
    if (!confirm(`Mark order #ISDN-${orderId} as ${newStatus}?`)) return;
    try {
        const response = await fetch('api/update_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, status: newStatus })
        });
        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert("Error: " + result.message);
        }
    } catch (e) {
        alert("Failed to update status.");
    }
}
</script>
