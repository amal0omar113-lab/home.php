<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = isLoggedIn() ? getLoggedInUser() : null;

if ($user && $user['type'] === 'donor') {
    header("Location: ../donor/home.php");
    exit();
}

$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM products WHERE (status = 'available' OR status = 'requested') AND approval_status = 'approved'";
$params = [];

if ($category !== 'all' && $category !== 'recent') {
    $query .= " AND category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= ($category === 'recent') ? " ORDER BY created_at DESC LIMIT 10" : " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$wishlist_ids = [];
if ($user) {
    $wish_stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $wish_stmt->execute([$user['id']]);
    $wishlist_ids = $wish_stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>يداً بيد - الصفحة الرئيسية</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container">
    <?php include '../includes/header.php'; ?>
    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 20px;">
        <form action="home.php" method="GET" class="search-section" style="flex: 1; margin-bottom: 0;">
            <input type="text" name="search" placeholder="ابحث عن قطعة فريدة.." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" style="background:none; border:none; cursor:pointer;"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <?php if ($user): ?><a href="../logout.php" class="btn-primary" style="background: #cc0000; text-decoration: none; padding: 12px 20px;"><i class="fa-solid fa-right-from-bracket"></i> خروج</a><?php endif; ?>
    </div>
    <div class="categories">
        <a href="home.php?category=all" class="btn-primary <?php echo $category === 'all' ? 'active' : ''; ?>" style="text-decoration:none;">الكل</a>
        <a href="home.php?category=recent" class="btn-primary <?php echo $category === 'recent' ? 'active' : ''; ?>" style="text-decoration:none;">مضاف حديثاً</a>
        <a href="home.php?category=women" class="btn-primary <?php echo $category === 'women' ? 'active' : ''; ?>" style="text-decoration:none;">نسائي</a>
        <a href="home.php?category=men" class="btn-primary <?php echo $category === 'men' ? 'active' : ''; ?>" style="text-decoration:none;">رجالي</a>
        <a href="home.php?category=kids" class="btn-primary <?php echo $category === 'kids' ? 'active' : ''; ?>" style="text-decoration:none;">أطفال</a>
        <?php if ($user): ?>
            <a href="wishlist.php" class="btn-primary" style="text-decoration:none; background: #cc0000; color: white;"><i class="fa-solid fa-heart"></i> مفضلاتي</a>
        <?php endif; ?>
    </div>
    <main class="products-grid">
        <?php if (empty($products)): ?><p style="text-align:center; grid-column: 1 / -1;">لا توجد منتجات متاحة حالياً.</p>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="card" onclick="location.href='../product_details.php?id=<?php echo $product['id']; ?>'" style="cursor: pointer;">
                    <?php if ($product['status'] !== 'available'): ?>
                        <div class="status-badge">لا يتوفر</div>
                    <?php endif; ?>
                    <i class="fa-heart <?php echo in_array($product['id'], $wishlist_ids) ? 'fa-solid active' : 'fa-regular'; ?> wishlist-heart" 
                       onclick="event.stopPropagation(); <?php echo $user ? "toggleWishlist({$product['id']}, this)" : "showLoginModal()"; ?>"></i>
                    <div class="img-container"><img src="../<?php echo htmlspecialchars($product['image']); ?>" alt="p"></div>
                    <div class="card-footer">
                        <?php if ($product['status'] === 'available'): ?>
                            <span class="add-btn">+</span>
                        <?php endif; ?>
                        <p><?php echo htmlspecialchars($product['name']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>
<!-- Login Modal -->
<div id="loginModal" class="modal-overlay"><div class="modal-content"><i class="fa fa-user-circle" style="font-size: 50px; color: var(--dark-green); margin-bottom: 20px;"></i><h3>يجب تسجيل الدخول أولاً</h3><p>لإضافة هذه القطعة إلى مفضلتك، يرجى تسجيل الدخول أو إنشاء حساب.</p><div style="display: flex; gap: 10px;"><a href="../login.php" class="btn-primary" style="flex: 1; text-decoration: none;">تسجيل الدخول</a><a href="../register.php" class="btn-primary" style="flex: 1; background: #666; text-decoration: none;">إنشاء حساب</a></div><button onclick="closeLoginModal()" style="margin-top: 15px; background: none; border: none; color: #999; cursor: pointer;">إغلاق</button></div></div>
<script>
    function toggleWishlist(productId, element) {
        fetch('toggle_wishlist.php?id=' + productId)
            .then(response => response.json())
            .then(data => {
            if (data.status === 'added') { element.classList.remove('fa-regular'); element.classList.add('fa-solid', 'active'); }
            else if (data.status === 'removed') { element.classList.remove('fa-solid', 'active'); element.classList.add('fa-regular'); }
        });
    }
    function showLoginModal() { document.getElementById('loginModal').style.display = 'flex'; }
    function closeLoginModal() { document.getElementById('loginModal').style.display = 'none'; }
</script>
</body>
</html>
