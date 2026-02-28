<?php
$user_id = $user['id'];

// 1. Fetch Stats
// Active Orders
$active_orders_q = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE customer_id = ? AND status NOT IN ('Delivered', 'Cancelled')");
$active_orders_q->bind_param("i", $user_id);
$active_orders_q->execute();
$active_orders_count = $active_orders_q->get_result()->fetch_assoc()['count'];

// In Transit
$in_transit_q = $conn->prepare("SELECT COUNT(*) as count FROM deliveries d JOIN orders o ON d.order_id = o.order_id WHERE o.customer_id = ? AND d.status = 'In Transit'");
$in_transit_q->bind_param("i", $user_id);
$in_transit_q->execute();
$in_transit_count = $in_transit_q->get_result()->fetch_assoc()['count'];

// Total Invoices
$total_invoices_q = $conn->prepare("SELECT COUNT(*) as count FROM invoices i JOIN orders o ON i.order_id = o.order_id WHERE o.customer_id = ?");
$total_invoices_q->bind_param("i", $user_id);
$total_invoices_q->execute();
$total_invoices_count = $total_invoices_q->get_result()->fetch_assoc()['count'];

// Rewards Points (1 point per 1000 LKR spent)
$points_q = $conn->prepare("SELECT SUM(total_amount) as total FROM orders WHERE customer_id = ? AND status = 'Delivered'");
$points_q->bind_param("i", $user_id);
$points_q->execute();
$total_spent = $points_q->get_result()->fetch_assoc()['total'] ?? 0;
$rewards_points = floor($total_spent / 1000);

// 2. Fetch Recent Orders
$recent_orders_q = $conn->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC LIMIT 5");
$recent_orders_q->bind_param("i", $user_id);
$recent_orders_q->execute();
$recent_orders_res = $recent_orders_q->get_result();

// 3. Fetch Latest Promotion
$promo_res = $conn->query("SELECT * FROM promotions WHERE status = 'Active' AND expiry_date >= CURDATE() ORDER BY created_at DESC LIMIT 1");
$promo = $promo_res->fetch_assoc();

$stats = [
    ['label' => 'Active Orders', 'value' => $active_orders_count, 'icon' => 'shopping-cart', 'color' => 'text-blue-500', 'bg' => 'bg-blue-50'],
    ['label' => 'In Transit', 'value' => $in_transit_count, 'icon' => 'truck', 'color' => 'text-celadon-600', 'bg' => 'bg-celadon-50'],
    ['label' => 'Total Invoices', 'value' => $total_invoices_count, 'icon' => 'credit-card', 'color' => 'text-amber-500', 'bg' => 'bg-amber-50'],
    ['label' => 'Rewards Points', 'value' => number_format($rewards_points), 'icon' => 'shield', 'color' => 'text-rose-500', 'bg' => 'bg-rose-50'],
];
?>

<div class="space-y-8">
    <!-- Welcome Hero -->
    <div class="relative bg-celadon-600 dark:bg-hunter-green-800 rounded-3xl p-8 overflow-hidden shadow-xl shadow-celadon-900/20">
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -mr-20 -mt-20 blur-3xl"></div>
        <div class="relative z-10 md:flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-black text-white mb-2">Replenish Your Stock Faster</h2>
                <p class="text-celadon-100 text-lg mb-6">Real-time availability from 5 regional distribution centers.</p>
                <a href="?page=catalog" class="inline-flex items-center gap-2 bg-white text-celadon-700 font-bold px-8 py-4 rounded-2xl hover:bg-celadon-50 transition-all shadow-lg">
                    Browse Catalog <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            </div>
            <div class="hidden md:block opacity-20 transform rotate-12">
                <i data-lucide="shopping-cart" style="width: 160px; height: 160px;" class="text-white"></i>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($stats as $s): ?>
            <div class="bg-white dark:bg-hunter-green-900/50 border border-slate-100 dark:border-hunter-green-800 p-6 rounded-3xl flex items-center gap-4">
                <div class="p-4 rounded-2xl <?php echo $s['bg']; ?> dark:bg-white/5 <?php echo $s['color']; ?>">
                    <i data-lucide="<?php echo $s['icon']; ?>" class="w-7 h-7"></i>
                </div>
                <div>
                    <p class="text-sm text-slate-500 dark:text-celadon-400 font-medium"><?php echo $s['label']; ?></p>
                    <h3 class="text-2xl font-bold dark:text-white"><?php echo $s['value']; ?></h3>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Orders Table -->
        <div class="lg:col-span-2 bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-100 dark:border-hunter-green-800 overflow-hidden shadow-sm">
            <div class="p-6 border-b border-slate-100 dark:border-hunter-green-900 flex justify-between items-center">
                <h3 class="text-lg font-bold dark:text-white">Recent Orders</h3>
                <a href="?page=orders" class="text-celadon-600 dark:text-celadon-400 text-sm font-bold hover:underline">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 dark:text-celadon-400 text-xs font-bold uppercase">
                        <tr>
                            <th class="px-6 py-4 text-left">Order ID</th>
                            <th class="px-6 py-4 text-left">Date</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                        <?php if ($recent_orders_res->num_rows === 0): ?>
                            <tr><td colspan="4" class="px-6 py-12 text-center text-slate-400 font-bold">No recent orders.</td></tr>
                        <?php else: ?>
                            <?php while ($row = $recent_orders_res->fetch_assoc()): 
                                $status_color = match($row['status']) {
                                    'Pending' => 'bg-amber-100 text-amber-700',
                                    'Processing' => 'bg-blue-100 text-blue-700',
                                    'Dispatched', 'In Transit' => 'bg-celadon-100 text-celadon-700',
                                    'Delivered' => 'bg-emerald-100 text-emerald-700',
                                    default => 'bg-slate-100 text-slate-700'
                                };
                            ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/20 transition-colors">
                                    <td class="px-6 py-5 font-bold dark:text-white">#ISDN-<?php echo $row['order_id']; ?></td>
                                    <td class="px-6 py-5 text-sm text-slate-500 dark:text-celadon-300"><?php echo date('M d, Y', strtotime($row['order_date'])); ?></td>
                                    <td class="px-6 py-5">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase <?php echo $status_color; ?>"><?php echo $row['status']; ?></span>
                                    </td>
                                    <td class="px-6 py-5 text-right font-black dark:text-white">LKR <?php echo number_format($row['total_amount']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Promotions Card -->
        <div class="bg-gradient-to-br from-hunter-green-900 to-black rounded-3xl p-8 text-white relative overflow-hidden flex flex-col justify-end min-h-[400px]">
            <div class="absolute top-0 left-0 w-full h-full opacity-40">
                <img src="https://picsum.photos/seed/promo/600/600" alt="promo" class="w-full h-full object-cover">
            </div>
            <div class="relative z-10">
                <?php if ($promo): ?>
                    <div class="inline-block px-3 py-1 bg-amber-500 rounded-full text-xs font-bold mb-4">ACTIVE CAMPAIGN</div>
                    <h4 class="text-3xl font-black leading-tight mb-2"><?php echo $promo['discount_pct']; ?>% OFF Storewide</h4>
                    <p class="text-hunter-green-200 mb-6">Use code <span class="text-white font-bold"><?php echo $promo['code']; ?></span> at checkout. <?php echo htmlspecialchars($promo['description'] ?? ''); ?></p>
                    <a href="?page=catalog" class="block w-full text-center bg-white text-hunter-green-950 py-4 rounded-2xl font-black hover:scale-[1.02] active:scale-95 transition-all">Claim Now</a>
                <?php else: ?>
                    <div class="inline-block px-3 py-1 bg-slate-500 rounded-full text-xs font-bold mb-4">NO ACTIVE PROMO</div>
                    <h4 class="text-3xl font-black leading-tight mb-2">Check Back Soon!</h4>
                    <p class="text-hunter-green-200 mb-6">We're brewing some exciting seasonal offers just for you.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
