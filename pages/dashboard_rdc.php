<?php
$rdc_id = $user['rdc'];

// Fetch RDC Name
$rdc_q = $conn->prepare("SELECT name FROM rdcs WHERE rdc_id = ?");
$rdc_q->bind_param("s", $rdc_id);
$rdc_q->execute();
$rdc_name = $rdc_q->get_result()->fetch_assoc()['name'] ?? 'Regional RDC';

// 1. Pending Validation
$pending_q = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE rdc_id = ? AND status = 'Pending'");
$pending_q->bind_param("s", $rdc_id);
$pending_q->execute();
$pending_count = $pending_q->get_result()->fetch_assoc()['count'];

// 2. Total SKU Units
$stock_q = $conn->prepare("SELECT SUM(stock_on_hand) as total FROM inventory WHERE rdc_id = ?");
$stock_q->bind_param("s", $rdc_id);
$stock_q->execute();
$total_units = $stock_q->get_result()->fetch_assoc()['total'] ?? 0;

// 3. Stock Distribution by Category
$dist_q = $conn->prepare("
    SELECT c.name, SUM(i.stock_on_hand) as units 
    FROM inventory i 
    JOIN products p ON i.product_id = p.product_id 
    JOIN categories c ON p.category_id = c.category_id 
    WHERE i.rdc_id = ? 
    GROUP BY c.category_id
");
$dist_q->bind_param("s", $rdc_id);
$dist_q->execute();
$dist_res = $dist_q->get_result();
$chart_labels = [];
$chart_data = [];
while($row = $dist_res->fetch_assoc()) {
    $chart_labels[] = $row['name'];
    $chart_data[] = $row['units'];
}

// 4. Urgent Orders
$urgent_q = $conn->prepare("SELECT order_id, status FROM orders WHERE rdc_id = ? AND status IN ('Pending', 'Processing') ORDER BY order_date ASC LIMIT 3");
$urgent_q->bind_param("s", $rdc_id);
$urgent_q->execute();
$urgent_res = $urgent_q->get_result();

// 5. Low Stock Alerts (< 100 units)
$low_stock_q = $conn->prepare("SELECT COUNT(*) as count FROM inventory WHERE rdc_id = ? AND stock_on_hand < 100");
$low_stock_q->bind_param("s", $rdc_id);
$low_stock_q->execute();
$low_stock_count = $low_stock_q->get_result()->fetch_assoc()['count'];
?>

<div class="space-y-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black dark:text-white"><?php echo htmlspecialchars($rdc_name); ?> Operations</h2>
            <p class="text-slate-500 dark:text-celadon-500">Managing regional fulfillment and stock levels.</p>
        </div>
        <div class="flex gap-3">
            <a href="?page=inventory" class="px-5 py-3 bg-celadon-600 text-white rounded-2xl font-bold flex items-center gap-2 hover:bg-celadon-700 shadow-lg transition-all">
                <i data-lucide="plus" class="w-4.5 h-4.5"></i> Update Stock
            </a>
            <button class="px-5 py-3 bg-white dark:bg-hunter-green-900 border border-slate-200 dark:border-hunter-green-800 rounded-2xl font-bold hover:bg-slate-50 transition-all dark:text-white">
                Daily Report
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm flex items-center gap-4">
            <div class="p-4 bg-amber-50 dark:bg-amber-900/20 text-amber-600 rounded-2xl">
                <i data-lucide="shopping-cart" class="w-8 h-8"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Pending Validation</p>
                <p class="text-3xl font-black dark:text-white"><?php echo $pending_count; ?></p>
            </div>
        </div>
        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm flex items-center gap-4">
            <div class="p-4 bg-celadon-50 dark:bg-celadon-900/20 text-celadon-600 rounded-2xl">
                <i data-lucide="refresh-cw" class="w-8 h-8"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Total SKU Units</p>
                <p class="text-3xl font-black dark:text-white"><?php echo number_format($total_units / 1000, 1); ?>k</p>
            </div>
        </div>
        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm flex items-center gap-4">
            <div class="p-4 bg-rose-50 dark:bg-rose-900/20 text-rose-600 rounded-2xl">
                <i data-lucide="alert-circle" class="w-8 h-8"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Low Stock Alerts</p>
                <p class="text-3xl font-black dark:text-white"><?php echo $low_stock_count; ?></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white dark:bg-hunter-green-950 p-8 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <h3 class="text-lg font-bold mb-6 dark:text-white">Stock Distribution by Category</h3>
            <div class="h-64">
                <canvas id="rdcStockChart" height="250"></canvas>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('rdcStockChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: <?php echo json_encode($chart_labels); ?>,
                            datasets: [{
                                label: 'Stock Level',
                                data: <?php echo json_encode($chart_data); ?>,
                                backgroundColor: ['#59a661', '#629d6c', '#a5c0a7', '#87ab89'],
                                borderRadius: 12,
                                borderSkipped: false,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, grid: { display: false }, ticks: { display: false } },
                                x: { grid: { display: false }, ticks: { font: { weight: 'bold' } } }
                            }
                        }
                    });
                });
            </script>
        </div>

        <div class="bg-white dark:bg-hunter-green-950 p-8 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-bold dark:text-white">Urgent Orders to Dispatch</h3>
                <a href="?page=orders" class="text-celadon-600 dark:text-celadon-400 text-sm font-bold">See Queue</a>
            </div>
            <div class="space-y-4">
                <?php if ($urgent_res->num_rows === 0): ?>
                    <p class="text-center py-12 text-slate-400 font-bold">Queue is clear.</p>
                <?php else: ?>
                    <?php while ($o = $urgent_res->fetch_assoc()): ?>
                        <div class="p-4 rounded-2xl border border-slate-50 dark:border-hunter-green-900 hover:bg-slate-50 dark:hover:bg-hunter-green-900/20 transition-all flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-celadon-100 dark:bg-hunter-green-800 flex items-center justify-center text-celadon-600 font-bold">#</div>
                                <div>
                                    <p class="font-bold dark:text-white">#ISDN-<?php echo $o['order_id']; ?></p>
                                    <p class="text-xs text-slate-400"><?php echo $o['status']; ?></p>
                                </div>
                            </div>
                            <a href="?page=orders" class="px-4 py-2 bg-celadon-600 text-white rounded-xl text-sm font-bold">
                                Pick & Pack
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
