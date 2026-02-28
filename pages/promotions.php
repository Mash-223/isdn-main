<?php
// Handle new promo creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_promo') {
    $code = strtoupper($_POST['code']);
    $discount = intval($_POST['discount']);
    $expiry = $_POST['expiry'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO promotions (code, discount_pct, expiry_date, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $code, $discount, $expiry, $desc);
    $stmt->execute();
}

$promos_res = $conn->query("SELECT * FROM promotions ORDER BY created_at DESC");
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-black dark:text-white">Campaign & Promotions</h2>
            <p class="text-slate-500 dark:text-celadon-500">Create discount codes and seasonal marketing campaigns.</p>
        </div>
        <button onclick="document.getElementById('promoModal').classList.remove('hidden')" class="bg-celadon-600 text-white px-6 py-3 rounded-2xl font-black flex items-center gap-2 shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">
            <i data-lucide="plus" class="w-5 h-5"></i> New Campaign
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 text-[10px] font-black uppercase tracking-widest">
                    <tr>
                        <th class="px-8 py-5 text-left">Code</th>
                        <th class="px-8 py-5 text-left">Discount</th>
                        <th class="px-8 py-5 text-left">Expiry</th>
                        <th class="px-8 py-5 text-left">Status</th>
                        <th class="px-8 py-5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                    <?php if ($promos_res->num_rows === 0): ?>
                        <tr><td colspan="5" class="px-8 py-12 text-center text-slate-400 font-bold">No active campaigns.</td></tr>
                    <?php else: ?>
                        <?php while ($p = $promos_res->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors">
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1.5 bg-slate-100 dark:bg-hunter-green-900 text-hunter-green-800 dark:text-celadon-400 rounded-lg font-black text-sm"><?php echo $p['code']; ?></span>
                                </td>
                                <td class="px-8 py-6 font-bold dark:text-white"><?php echo $p['discount_pct']; ?>% OFF</td>
                                <td class="px-8 py-6 text-sm text-slate-500 dark:text-celadon-500"><?php echo date('M d, Y', strtotime($p['expiry_date'])); ?></td>
                                <td class="px-8 py-6">
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-celadon-100 text-celadon-700"><?php echo $p['status']; ?></span>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <button class="text-slate-400 hover:text-rose-500 p-2"><i data-lucide="trash-2" class="w-4.5 h-4.5"></i></button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="space-y-6">
            <div class="bg-celadon-600 p-8 rounded-[40px] text-white shadow-2xl shadow-celadon-900/40 relative overflow-hidden group">
                <div class="absolute -right-12 -top-12 w-48 h-48 bg-white/10 rounded-full blur-3xl group-hover:bg-white/20 transition-all duration-700"></div>
                <h4 class="text-xl font-black mb-2 relative">Pro Tip 💡</h4>
                <p class="text-celadon-100 text-sm leading-relaxed relative">Seasonal codes increase customer retention by 24% on average. Try creating a 'FESTIVE15' code for the upcoming holidays!</p>
            </div>
        </div>
    </div>
</div>

<!-- Promo Modal -->
<div id="promoModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold dark:text-white">New Promotion</h3>
            <button onclick="document.getElementById('promoModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="create_promo">
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Promo Code</label>
                <input type="text" name="code" placeholder="e.g. SUMMER20" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white uppercase font-black">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Discount (%)</label>
                <input type="number" name="discount" placeholder="e.g. 15" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Expiry Date</label>
                <input type="date" name="expiry" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Description</label>
                <textarea name="description" placeholder="Optional details..." class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white h-24"></textarea>
            </div>
            <button type="submit" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-bold active:scale-95 transition-all mt-4">Launch Campaign</button>
        </form>
    </div>
</div>
