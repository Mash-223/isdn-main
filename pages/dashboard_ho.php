<?php
// HO Global Aggregations
$total_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status != 'Cancelled'")->fetch_row()[0] ?? 0;
$order_count = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0] ?? 0;
$stock_value = $conn->query("
    SELECT SUM(i.stock_on_hand * p.price) 
    FROM inventory i 
    JOIN products p ON i.product_id = p.product_id
")->fetch_row()[0] ?? 0;

// Sales trend (last 7 days)
$chart_labels = [];
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime($date));
    $val = $conn->query("SELECT SUM(total_amount) FROM orders WHERE DATE(order_date) = '$date' AND status != 'Cancelled'")->fetch_row()[0] ?? 0;
    
    $chart_labels[] = $label;
    $chart_data[] = $val;
}

// RDC Status
$rdc_res = $conn->query("
    SELECT r.name, 
           SUM(i.stock_on_hand) as total_stock,
           (SUM(i.stock_on_hand) / 2500 * 100) as load_pct
    FROM rdcs r
    LEFT JOIN inventory i ON r.rdc_id = i.rdc_id
    GROUP BY r.rdc_id
");
$rdcs = [];
while($row = $rdc_res->fetch_assoc()) $rdcs[] = $row;
?>

<div class="space-y-8">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-black dark:text-white">Island-wide Performance</h2>
            <p class="text-slate-500 dark:text-celadon-500">Real-time oversight of all regional operations.</p>
        </div>
        <div class="bg-white dark:bg-hunter-green-900 p-2 rounded-2xl border border-slate-200 dark:border-hunter-green-800 flex gap-2">
            <button class="px-4 py-2 rounded-xl bg-celadon-600 text-white font-bold text-sm shadow-md">Real-time</button>
            <button onclick="window.location.reload()" class="p-2 rounded-xl text-slate-500 dark:text-celadon-400 hover:bg-slate-50 transition-all"><i data-lucide="refresh-cw" class="w-4 h-4"></i></button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 rounded-2xl bg-celadon-50 dark:bg-hunter-green-900/50 text-celadon-600">
                    <i data-lucide="credit-card" class="w-6 h-6"></i>
                </div>
            </div>
            <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Island-wide Revenue</p>
            <h3 class="text-2xl font-black dark:text-white">LKR <?php echo number_format($total_revenue / 1000000, 1); ?>M</h3>
        </div>
        
        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 rounded-2xl bg-blue-50 dark:bg-hunter-green-900/50 text-blue-600">
                    <i data-lucide="shopping-cart" class="w-6 h-6"></i>
                </div>
            </div>
            <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Processed Orders</p>
            <h3 class="text-2xl font-black dark:text-white"><?php echo number_format($order_count); ?></h3>
        </div>

        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-hunter-green-900/50 text-amber-600">
                    <i data-lucide="package" class="w-6 h-6"></i>
                </div>
            </div>
            <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Gross Stock Value</p>
            <h3 class="text-2xl font-black dark:text-white">LKR <?php echo number_format($stock_value / 1000000, 1); ?>M</h3>
        </div>

        <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 rounded-2xl bg-purple-50 dark:bg-hunter-green-900/50 text-purple-600">
                    <i data-lucide="activity" class="w-6 h-6"></i>
                </div>
            </div>
            <p class="text-sm font-medium text-slate-500 dark:text-celadon-500">Active RDC Nodes</p>
            <h3 class="text-2xl font-black dark:text-white"><?php echo count($rdcs); ?></h3>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 bg-white dark:bg-hunter-green-950 p-8 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <h3 class="text-lg font-bold mb-8 dark:text-white">Revenue Velocity (Last 7 Days)</h3>
            <div class="h-80">
                <canvas id="hoSalesChart"></canvas>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('hoSalesChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode($chart_labels); ?>,
                            datasets: [{
                                label: 'Revenue (LKR)',
                                data: <?php echo json_encode($chart_data); ?>,
                                borderColor: '#59a661',
                                backgroundColor: 'rgba(89, 166, 97, 0.1)',
                                fill: true,
                                tension: 0.4,
                                pointRadius: 4,
                                pointBackgroundColor: '#59a661'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                                x: { grid: { display: false } }
                            }
                        }
                    });
                });
            </script>
        </div>

        <div class="bg-white dark:bg-hunter-green-950 p-8 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
            <h3 class="text-lg font-bold mb-6 dark:text-white">Regional Load Balancer</h3>
            <div class="space-y-6">
                <?php foreach ($rdcs as $rdc): 
                    $load = min(100, round($rdc['load_pct']));
                    $status = $load > 90 ? 'Critical' : ($load > 70 ? 'High' : 'Optimal');
                ?>
                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-sm dark:text-white"><?php echo $rdc['name']; ?></span>
                            <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full <?php echo $load > 90 ? 'bg-rose-100 text-rose-700' : 'bg-celadon-100 text-celadon-700'; ?>"><?php echo $status; ?></span>
                        </div>
                        <div class="h-2 bg-slate-100 dark:bg-hunter-green-900 rounded-full overflow-hidden">
                            <div class="h-full transition-all duration-1000 <?php echo $load > 90 ? 'bg-rose-500' : ($load > 70 ? 'bg-amber-500' : 'bg-celadon-500'); ?>" style="width: <?php echo $load; ?>%;"></div>
                        </div>
                        <p class="text-[10px] text-slate-400 font-bold"><?php echo number_format($rdc['total_stock']); ?> Units in Inventory</p>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="w-full mt-8 py-4 border-2 border-dashed border-slate-200 dark:border-hunter-green-800 rounded-2xl text-slate-400 dark:text-celadon-700 font-bold hover:bg-slate-50 transition-all flex items-center justify-center gap-2">
                <i data-lucide="plus" class="w-5 h-5"></i> Expand Regional Network
            </button>
        </div>
    </div>
</div>
