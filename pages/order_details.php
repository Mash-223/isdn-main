<?php
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    echo '<div class="p-8 text-center text-rose-500 font-bold">Invalid Order ID.</div>';
    return;
}

// Fetch Order Info
$order_res = $conn->query("
    SELECT o.*, u.name as customer_name, r.name as rdc_name 
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    JOIN rdcs r ON o.rdc_id = r.rdc_id
    WHERE o.order_id = $order_id
");
$order = $order_res->fetch_assoc();

if (!$order) {
    echo '<div class="p-8 text-center text-rose-500 font-bold">Order not found.</div>';
    return;
}

// Fetch Order Items
$items_res = $conn->query("
    SELECT oi.*, p.name as product_name, p.image_url 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = $order_id
");
$items = [];
while($row = $items_res->fetch_assoc()) $items[] = $row;
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <button onclick="window.location.href='?page=orders'" class="flex items-center gap-2 text-slate-400 hover:text-celadon-600 transition-colors mb-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span class="text-sm font-bold">Back to Orders</span>
            </button>
            <h2 class="text-3xl font-black dark:text-white">Order #ISDN-<?php echo $order_id; ?></h2>
        </div>
        <div class="flex gap-3">
             <button onclick="window.open('pages/invoice_print.php?id=<?php echo $order_id; ?>', '_blank')" class="px-5 py-3 rounded-2xl text-sm font-bold bg-white dark:bg-hunter-green-900 border border-slate-200 dark:border-hunter-green-800 dark:text-celadon-400 hover:bg-slate-50 transition-all flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                Print Invoice
             </button>
             <button class="px-5 py-3 rounded-2xl text-sm font-bold bg-celadon-600 text-white shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">Reorder</button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
                <div class="p-6 border-b border-slate-100 dark:border-hunter-green-900 bg-slate-50/50 dark:bg-hunter-green-900/10">
                    <h3 class="font-black text-hunter-green-950 dark:text-white uppercase tracking-widest text-xs">Items in Order</h3>
                </div>
                <div class="p-6 space-y-4">
                    <?php foreach ($items as $item): ?>
                        <div class="flex items-center gap-4 p-4 bg-slate-50 dark:bg-white/5 rounded-2xl border border-slate-100 dark:border-hunter-green-800">
                            <div class="w-20 h-20 bg-white dark:bg-hunter-green-900 rounded-xl overflow-hidden border border-slate-100 dark:border-hunter-green-800">
                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo $item['product_name']; ?>" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1">
                                <h4 class="font-bold dark:text-white"><?php echo $item['product_name']; ?></h4>
                                <p class="text-xs text-slate-400 font-bold">SKU: <?php echo $item['product_id']; ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-slate-500 mb-1">Quantity: <?php echo $item['quantity']; ?></p>
                                <p class="font-black text-celadon-600">LKR <?php echo number_format($item['unit_price'] * $item['quantity']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="p-8 bg-slate-50 dark:bg-hunter-green-900/30 border-t border-slate-100 dark:border-hunter-green-900">
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-bold text-slate-500 dark:text-celadon-600">Total Order Amount</span>
                        <span class="font-black text-hunter-green-950 dark:text-white text-2xl">LKR <?php echo number_format($order['total_amount']); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-6">
            <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 p-8 shadow-sm">
                <h3 class="font-black text-hunter-green-950 dark:text-white uppercase tracking-widest text-xs mb-6 px-2">Order Status</h3>
                
                <div class="relative pl-8 space-y-8 before:content-[''] before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-100 dark:before:bg-hunter-green-800">
                    <div class="relative">
                        <div class="absolute -left-9 w-6 h-6 rounded-full bg-celadon-600 flex items-center justify-center text-white ring-8 ring-celadon-50 dark:ring-celadon-900/20 z-10 transition-all shadow-lg scale-110">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        </div>
                        <div>
                            <p class="font-black text-sm dark:text-white">Order Placed</p>
                            <p class="text-xs text-slate-400"><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
                        </div>
                    </div>

                    <div class="relative <?php echo in_array($order['status'], ['Processing', 'Dispatched', 'In Transit', 'Delivered']) ? '' : 'opacity-40'; ?>">
                        <div class="absolute -left-9 w-6 h-6 rounded-full <?php echo in_array($order['status'], ['Processing', 'Dispatched', 'In Transit', 'Delivered']) ? 'bg-celadon-600' : 'bg-slate-100 dark:bg-hunter-green-900'; ?> flex items-center justify-center text-white z-10">
                            <i data-lucide="<?php echo in_array($order['status'], ['Processing', 'Dispatched', 'In Transit', 'Delivered']) ? 'check' : 'circle'; ?>" class="w-3.5 h-3.5"></i>
                        </div>
                        <div>
                            <p class="font-black text-sm dark:text-white">Processing</p>
                            <p class="text-xs text-slate-400">Preparation & Packing</p>
                        </div>
                    </div>

                    <div class="relative <?php echo in_array($order['status'], ['Dispatched', 'In Transit', 'Delivered']) ? '' : 'opacity-40'; ?>">
                        <div class="absolute -left-9 w-6 h-6 rounded-full <?php echo in_array($order['status'], ['Dispatched', 'In Transit', 'Delivered']) ? 'bg-celadon-600' : 'bg-slate-50 dark:bg-hunter-green-900'; ?> flex items-center justify-center text-white z-10">
                             <i data-lucide="<?php echo in_array($order['status'], ['Dispatched', 'In Transit', 'Delivered']) ? 'check' : 'circle'; ?>" class="w-3.5 h-3.5"></i>
                        </div>
                        <div>
                            <p class="font-black text-sm dark:text-white">In Transit</p>
                            <p class="text-xs text-slate-400">On the way to customer</p>
                        </div>
                    </div>
                </div>

                <!-- Status Update Actions -->
                <?php if ($user['role'] !== 'CUSTOMER'): ?>
                    <div class="mt-8 pt-8 border-t border-slate-100 dark:border-hunter-green-900">
                        <p class="text-[10px] font-black uppercase text-slate-400 mb-4 tracking-widest">Administrative Actions</p>
                        <div class="grid grid-cols-1 gap-2">
                            <?php if ($user['role'] === 'RDC_STAFF' || $user['role'] === 'HEAD_OFFICE'): ?>
                                <?php if ($order['status'] === 'Pending'): ?>
                                    <button onclick="updateStatus('Processing')" class="w-full py-3 bg-celadon-100 text-celadon-700 rounded-xl font-bold text-sm hover:bg-celadon-600 hover:text-white transition-all">Start Processing</button>
                                <?php elseif ($order['status'] === 'Processing'): ?>
                                    <button onclick="updateStatus('Dispatched')" class="w-full py-3 bg-indigo-100 text-indigo-700 rounded-xl font-bold text-sm hover:bg-indigo-600 hover:text-white transition-all">Mark as Dispatched</button>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($user['role'] === 'LOGISTICS' || $user['role'] === 'HEAD_OFFICE'): ?>
                                <?php if ($order['status'] === 'Dispatched'): ?>
                                    <button onclick="updateStatus('In Transit')" class="w-full py-3 bg-blue-100 text-blue-700 rounded-xl font-bold text-sm hover:bg-blue-600 hover:text-white transition-all">Start Delivery</button>
                                <?php elseif ($order['status'] === 'In Transit'): ?>
                                    <button onclick="updateStatus('Delivered')" class="w-full py-3 bg-celadon-600 text-white rounded-xl font-bold text-sm hover:bg-celadon-700 transition-all">Confirm Delivery</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-gradient-to-br from-celadon-600 to-hunter-green-700 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
                <div class="absolute -right-4 -bottom-4 opacity-10">
                    <i data-lucide="truck" style="width: 120px; height: 120px;"></i>
                </div>
                <div class="relative z-10">
                    <h3 class="font-black uppercase tracking-widest text-xs mb-4 text-celadon-200">Shipping Details</h3>
                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="map-pin" class="w-5 h-5 text-celadon-300"></i>
                            <div class="text-sm">
                                <p class="font-bold"><?php echo $order['rdc_name']; ?></p>
                                <p class="text-celadon-100 opacity-80"><?php echo $order['customer_name']; ?>'s Default Address</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function updateStatus(newStatus) {
    if (!confirm(`Are you sure you want to mark this order as ${newStatus}?`)) return;

    try {
        const response = await fetch('api/update_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: <?php echo $order_id; ?>, status: newStatus })
        });
        const result = await response.json();

        if (result.success) {
            window.location.reload();
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        console.error("Update error:", error);
        alert("Failed to update status.");
    }
}
</script>
