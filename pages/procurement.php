<?php
// Handle procurement request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'order_stock') {
    $vendor_id = $_POST['vendor_id'];
    $product_id = $_POST['product_id'];
    $rdc_id = $_POST['rdc_id'];
    $quantity = intval($_POST['quantity']);

    // Simplification: Direct inventory injection (since HO 'procures' and it arrives at RDC)
    $stmt = $conn->prepare("INSERT INTO inventory (product_id, rdc_id, stock_on_hand) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE stock_on_hand = stock_on_hand + ?");
    $stmt->bind_param("ssii", $product_id, $rdc_id, $quantity, $quantity);
    
    if ($stmt->execute()) {
        $msg = "Successfully procured $quantity units and delivered to RDC.";
    } else {
        $error = "Failed to process procurement.";
    }
}

$vendors_res = $conn->query("SELECT * FROM vendors");
$products_res = $conn->query("SELECT * FROM products");
$rdcs_res = $conn->query("SELECT * FROM rdcs");
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-black dark:text-white">Supply Chain & Procurement</h2>
            <p class="text-slate-500 dark:text-celadon-500">Manage vendor relationships and network restocking.</p>
        </div>
        <button onclick="document.getElementById('procModal').classList.remove('hidden')" class="bg-celadon-600 text-white px-6 py-3 rounded-2xl font-black flex items-center gap-2 shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">
            <i data-lucide="plus" class="w-5 h-5"></i> New Purchase Order
        </button>
    </div>

    <?php if (isset($msg)): ?>
        <div class="bg-celadon-100 border border-celadon-200 text-celadon-700 px-6 py-4 rounded-2xl font-bold flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i> <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Vendors List -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-hunter-green-900 flex justify-between items-center">
                    <h3 class="font-black dark:text-white">Active Vendors</h3>
                    <span class="text-xs font-bold text-slate-400"><?php echo $vendors_res->num_rows; ?> Total</span>
                </div>
                <div class="divide-y divide-slate-50 dark:divide-hunter-green-900">
                    <?php while ($v = $vendors_res->fetch_assoc()): ?>
                        <div class="p-6 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-hunter-green-900/20 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-celadon-100 dark:bg-celadon-900/30 rounded-2xl flex items-center justify-center text-celadon-600">
                                    <i data-lucide="factory" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="font-bold dark:text-white"><?php echo $v['name']; ?></p>
                                    <p class="text-xs text-slate-400"><?php echo $v['category']; ?> • <?php echo $v['contact_person']; ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="flex items-center gap-1 text-sm font-black text-amber-500">
                                    <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                                    <span><?php echo $v['rating']; ?></span>
                                </div>
                                <p class="text-[10px] uppercase font-black text-slate-400"><?php echo $v['email']; ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- Procurement Insights -->
        <div class="space-y-6">
            <div class="bg-hunter-green-900 p-8 rounded-[40px] text-white shadow-2xl relative overflow-hidden group">
                 <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-celadon-500/20 rounded-full blur-2xl group-hover:scale-150 transition-all duration-700"></div>
                 <h4 class="text-lg font-black mb-4 flex items-center gap-2">
                     <i data-lucide="trending-up" class="text-celadon-400"></i> Lead Times
                 </h4>
                 <div class="space-y-4">
                     <div class="flex justify-between items-center">
                         <span class="text-sm text-hunter-green-200">Ceylon Foods</span>
                         <span class="text-sm font-bold">2.5 Days</span>
                     </div>
                     <div class="flex justify-between items-center">
                         <span class="text-sm text-hunter-green-200">Pure Sip</span>
                         <span class="text-sm font-bold">1.2 Days</span>
                     </div>
                     <div class="flex justify-between items-center">
                         <span class="text-sm text-hunter-green-200">EcoClean</span>
                         <span class="text-sm font-bold">4.0 Days</span>
                     </div>
                 </div>
            </div>
        </div>
    </div>
</div>

<!-- Procurement Modal -->
<div id="procModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold dark:text-white">Purchase Stock</h3>
            <button onclick="document.getElementById('procModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="order_stock">
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Vendor</label>
                <select name="vendor_id" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
                    <?php 
                    $vendors_res->data_seek(0);
                    while($v = $vendors_res->fetch_assoc()): ?>
                        <option value="<?php echo $v['vendor_id']; ?>"><?php echo $v['name']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Product</label>
                <select name="product_id" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
                    <?php while($p = $products_res->fetch_assoc()): ?>
                        <option value="<?php echo $p['product_id']; ?>"><?php echo $p['name']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Destination RDC</label>
                <select name="rdc_id" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
                    <?php while($r = $rdcs_res->fetch_assoc()): ?>
                        <option value="<?php echo $r['rdc_id']; ?>"><?php echo $r['name']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Quantity</label>
                <input type="number" name="quantity" placeholder="e.g. 1000" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <button type="submit" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-bold active:scale-95 transition-all mt-4">Confirm Purchase</button>
        </form>
    </div>
</div>
