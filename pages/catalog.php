<?php 
// No longer purely relying on mock_data.php for products
// require_once 'mock_data.php'; 

$cat_result = $conn->query("SELECT * FROM categories");
$db_categories = [];
while($row = $cat_result->fetch_assoc()) $db_categories[] = $row['name'];

$prod_query = "
    SELECT p.*, COALESCE(c.name, 'Uncategorized') as category_name, SUM(i.stock_on_hand) as total_stock 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN inventory i ON p.product_id = i.product_id
    GROUP BY p.product_id
";
$prod_result = $conn->query($prod_query);
$db_products = [];
while($row = $prod_result->fetch_assoc()) {
    $db_products[] = [
        'id' => $row['product_id'],
        'name' => $row['name'],
        'category' => $row['category_name'],
        'price' => (float)$row['price'],
        'stock' => (int)$row['total_stock'],
        'image' => $row['image_url'],
        'description' => $row['description'] ?? '' // Fetch description
    ];
}
?>

<div class="space-y-6">
    <!-- Featured Promotions -->
     <!--
    <div class="bg-gradient-to-r from-hunter-green-900 to-hunter-green-800 rounded-3xl p-8 text-white relative overflow-hidden mb-8">
        <div class="absolute right-0 top-0 w-1/3 h-full opacity-20 pointer-events-none">
             <i data-lucide="zap" style="width: 200px; height: 200px;" class="text-white transform rotate-12"></i>
        </div>
        <div class="relative z-10">
            <span class="bg-amber-500 text-white px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest mb-4 inline-block">Flash Sale!</span>
            <h2 class="text-4xl font-black mb-2">Island-wide Discounts</h2>
            <p class="text-celadon-100 text-lg mb-6">Up to 25% off on bulk orders of Home Cleaning & Beverages.</p>
            <div class="flex gap-4">
                <button class="bg-white text-hunter-green-950 px-6 py-3 rounded-2xl font-bold shadow-lg hover:bg-celadon-50 transition-all">Claim Offer</button>
                <div class="flex items-center gap-2 text-sm text-celadon-200">
                    <i data-lucide="clock" class="w-4 h-4"></i> Ends in 12h 45m
                </div>
            </div>
        </div>
    </div> -->

    <div class="flex flex-col md:flex-row gap-4 items-center justify-between">
        <div class="relative w-full md:w-96">
            <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
            <input 
                type="text" 
                id="catalogSearchInput"
                onkeyup="filterList('catalogSearchInput', 'productCard')"
                placeholder="Search products..." 
                class="w-full pl-12 pr-4 py-4 bg-white dark:bg-hunter-green-950 border border-slate-200 dark:border-hunter-green-800 rounded-2xl focus:ring-2 focus:ring-celadon-500 outline-none transition-all dark:text-white"
            >
        </div>

        <div class="flex gap-2 overflow-x-auto w-full pb-2 md:pb-0 scrollbar-hide">
            <button onclick="filterByCategory('All', this)" class="px-5 py-3 rounded-xl font-bold text-sm whitespace-nowrap transition-all bg-celadon-600 text-white shadow-lg cat-btn">All</button>
            <?php foreach ($db_categories as $cat): ?>
                <button onclick="filterByCategory('<?php echo $cat; ?>', this)" class="px-5 py-3 rounded-xl font-bold text-sm whitespace-nowrap transition-all bg-white dark:bg-hunter-green-900/50 text-slate-600 dark:text-celadon-400 hover:bg-celadon-50 cat-btn"><?php echo $cat; ?></button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($db_products as $product): ?>
            <div class="bg-white dark:bg-hunter-green-950 border border-slate-200 dark:border-hunter-green-800 rounded-3xl overflow-hidden group shadow-sm hover:shadow-xl transition-all flex flex-col productCard" 
                 data-search="<?php echo strtolower($product['name'] . ' ' . $product['category']); ?>"
                 data-category="<?php echo $product['category']; ?>">
                <div class="relative h-56 overflow-hidden">
                    <img 
                        src="<?php echo $product['image']; ?>" 
                        alt="<?php echo $product['name']; ?>" 
                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" 
                    >
                    <div class="absolute top-4 right-4 flex flex-col items-end gap-2">
                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?php echo $product['stock'] > 100 ? 'bg-celadon-500 text-white' : ($product['stock'] > 0 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white'); ?>">
                            <?php echo $product['stock'] > 100 ? 'In Stock' : ($product['stock'] > 0 ? "Low Stock: {$product['stock']}" : 'Out of Stock'); ?>
                        </span>
                        <?php if ($user && $user['role'] === 'HEAD_OFFICE'): ?>
                            <button 
                                onclick='openEditModal(<?php echo json_encode($product); ?>)'
                                class="bg-white/90 backdrop-blur text-hunter-green-900 p-2 rounded-full hover:bg-celadon-500 hover:text-white transition-all shadow-md"
                                title="Edit Product Details"
                            >
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="p-6 flex flex-col flex-1">
                    <p class="text-[10px] uppercase font-black tracking-widest text-slate-400 dark:text-celadon-600 mb-1"><?php echo $product['category']; ?></p>
                    <h4 class="font-bold text-hunter-green-950 dark:text-white mb-2 line-clamp-1"><?php echo $product['name']; ?></h4>
                    <?php if(!empty($product['description'])): ?>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 line-clamp-2" title="<?php echo htmlspecialchars($product['description']); ?>"><?php echo htmlspecialchars($product['description']); ?></p>
                    <?php endif; ?>
                    
                    <div class="mb-4 mt-auto">
                        <label class="text-[9px] font-black uppercase text-slate-400 mb-1 block">Purchase Unit</label>
                        <select id="lot-<?php echo $product['id']; ?>" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-2.5 rounded-xl border-none outline-none text-xs font-bold dark:text-celadon-400">
                            <option value="1" data-label="Single Unit">Single Unit</option>
                            <option value="12" data-label="Retail Lot (12)">Retail Lot (12)</option>
                            <option value="50" data-label="Bulk Pack (50)">Bulk Pack (50)</option>
                            <option value="144" data-label="Full Carton (144)">Full Carton (144)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-400 dark:text-celadon-600 font-medium">Unit Price</p>
                            <p class="text-xl font-black text-hunter-green-900 dark:text-celadon-400">LKR <?php echo number_format($product['price']); ?></p>
                        </div>
                        <?php if ($product['stock'] > 0): ?>
                            <button 
                                onclick='const sel = document.getElementById("lot-<?php echo $product["id"]; ?>"); addToCart(<?php echo json_encode($product); ?>, sel.value, sel.options[sel.selectedIndex].getAttribute("data-label"))'
                                class="p-4 bg-celadon-100 dark:bg-celadon-900 text-celadon-700 dark:text-celadon-200 rounded-2xl hover:bg-celadon-600 hover:text-white transition-all shadow-md active:scale-90"
                                title="Add to Cart"
                            >
                                <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                            </button>
                        <?php else: ?>
                            <button disabled class="p-4 bg-slate-100 dark:bg-hunter-green-900 text-slate-400 dark:text-hunter-green-700 rounded-2xl cursor-not-allowed">
                                <i data-lucide="minus-circle" class="w-5 h-5"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Edit Product Modal -->
<div id="editProductModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8 animate-in zoom-in duration-300">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold dark:text-white">Edit Product Details</h3>
            <button onclick="document.getElementById('editProductModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500 transition-all"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <form id="editProductForm" class="space-y-4">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="product_id" id="edit_prod_id">
            
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Product Name (Read-only)</label>
                <input type="text" id="edit_prod_name" readonly class="w-full bg-slate-100 dark:bg-hunter-green-900/30 p-4 rounded-2xl outline-none border-none dark:text-slate-400">
            </div>
            
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Unit Price (LKR)</label>
                <input type="number" name="price" id="edit_prod_price" step="0.01" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>

            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Image URL</label>
                <input type="text" name="image" id="edit_prod_image" placeholder="https://..." class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white text-xs">
            </div>

            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Description</label>
                <textarea name="description" id="edit_prod_desc" rows="3" placeholder="Add product details..." class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white text-sm"></textarea>
            </div>

            <button type="submit" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-bold shadow-lg shadow-celadon-900/20 active:scale-95 transition-all mt-4">Save Changes</button>
        </form>
    </div>
</div>

<script>
function openEditModal(product) {
    document.getElementById('edit_prod_id').value = product.id;
    document.getElementById('edit_prod_name').value = product.name;
    document.getElementById('edit_prod_price').value = product.price;
    document.getElementById('edit_prod_image').value = product.image;
    document.getElementById('edit_prod_desc').value = product.description || '';
    
    document.getElementById('editProductModal').classList.remove('hidden');
}

document.getElementById('editProductForm').onsubmit = async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('api/manage_products.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message);
        }
    } catch (err) {
        alert("Update failed.");
    }
};
</script>
