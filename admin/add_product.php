<?php
ob_start();
require_once __DIR__ . '/../includes/admin_auth.php';
include __DIR__ . '/../includes/Product.inc.php';

$page_title = 'Add Product';
include __DIR__ . '/../includes/admin_header.php';

$errors  = [];
$success = '';

if (isset($_POST['add_product'])) {

    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token. Please try again.";
    } else {

        $name        = trim($_POST['name']        ?? '');
        $tagline     = trim($_POST['tagline']     ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = trim($_POST['price']       ?? '');
        $stock       = trim($_POST['stock']       ?? '');
        $category    = trim($_POST['category']    ?? '');
        $on_sale     = isset($_POST['on_sale']) ? 1 : 0;
        $discount    = isset($_POST['discount_percent']) ? (int)$_POST['discount_percent'] : 0;

        if (empty($name))  $errors[] = "Product name is required.";
        if (empty($price)) $errors[] = "Price is required.";
        if (empty($stock)) $errors[] = "Stock quantity is required.";

        if (!empty($price) && !is_numeric($price)) $errors[] = "Price must be a number.";
        if (!empty($stock) && !is_numeric($stock)) $errors[] = "Stock must be a number.";
        if (is_numeric($price) && $price < 0) $errors[] = "Price cannot be negative.";
        if (is_numeric($stock) && $stock < 0) $errors[] = "Stock cannot be negative.";
        if (strlen($name) > 100) $errors[] = "Product name is too long (max 100 characters).";
        if ($discount < 0 || $discount > 100) $errors[] = "Discount must be between 0 and 100.";

        $image_name = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type     = mime_content_type($_FILES['image']['tmp_name']); // Use mime_content_type for security
            $file_size     = $_FILES['image']['size'];
            $tmp_name      = $_FILES['image']['tmp_name'];

            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Only JPG, PNG, GIF and WEBP images are allowed.";
            }
            if ($file_size > 2 * 1024 * 1024) {
                $errors[] = "Image must be smaller than 2MB.";
            }

            if (empty($errors)) {
                $ext        = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_name = date('YmdHis') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', basename($_FILES['image']['name']));
                $save_path  = $_SERVER['DOCUMENT_ROOT'] . '/delina_store/uploads/' . $image_name;
                $image_data = file_get_contents($tmp_name);

                if (function_exists('imagecreatefromstring')) {
                    $source_image = imagecreatefromstring($image_data);
                    if ($source_image) {
                        $orig_width  = imagesx($source_image);
                        $orig_height = imagesy($source_image);
                        $new_height  = 400;
                        $new_width   = (int)($new_height * ($orig_width / $orig_height));
                        $new_image   = imagecreatetruecolor($new_width, $new_height);

                        // Preserve transparency for PNG
                        imagealphablending($new_image, false);
                        imagesavealpha($new_image, true);
                        $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
                        imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);

                        imagecopyresampled($new_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);

                        if ($file_type === 'image/png') {
                            imagepng($new_image, $save_path, 8);
                        } else {
                            imagejpeg($new_image, $save_path, 90);
                        }
                        imagedestroy($source_image);
                        imagedestroy($new_image);
                    } else {
                        if (!move_uploaded_file($tmp_name, $save_path)) {
                            $errors[] = "Failed to save uploaded image.";
                        }
                    }
                } else {
                    if (!move_uploaded_file($tmp_name, $save_path)) {
                        $errors[] = "Failed to save uploaded image.";
                    }
                }
            }
        }

        if (empty($errors)) {
            $prod = new Product($name, $tagline, $description, (float)$price, (int)$stock, $image_name);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO products (name, tagline, description, price, stock, image, category, on_sale, discount_percent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if ($stmt) {
                $p_name  = $prod->name; $p_tag   = $prod->tagline;
                $p_desc  = $prod->description; $p_price = $prod->price;
                $p_stock = $prod->stock; $p_image = $prod->image;

                mysqli_stmt_bind_param($stmt, "sssdissii",
                    $p_name, $p_tag, $p_desc, $p_price, $p_stock,
                    $p_image, $category, $on_sale, $discount);

                if (mysqli_stmt_execute($stmt)) {
                    header('Location: /delina_store/admin/inventory.php?msg=added');
                    exit();
                } else {
                    $errors[] = "Database error: " . mysqli_stmt_error($stmt);
                }
            } else {
                $errors[] = "Database error: could not prepare statement.";
            }
        }
    }
}
?>

<div class="page-header reveal">
    <a href="/delina_store/admin/inventory.php"
       style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;color:var(--blush3);
              text-decoration:none;display:inline-flex;align-items:center;gap:6px;margin-bottom:16px;
              transition:color .3s;"
       onmouseover="this.style.color='var(--rose)'"
       onmouseout="this.style.color='var(--blush3)'">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Inventory
    </a>
    <h1 class="page-header-title">Add New Product</h1>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert-error reveal" role="alert">
        <?php foreach ($errors as $error): ?>
            <p>&bull; <?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="admin-form-wrap reveal reveal-delay-1">
    <form method="POST" enctype="multipart/form-data" action="/delina_store/admin/add_product.php"
          aria-label="Add product form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="field-group">

            <div>
                <label class="field-label" for="prod_name">Product Name <span aria-hidden="true">*</span></label>
                <input type="text" id="prod_name" name="name" class="field-input" required maxlength="100"
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>

            <div>
                <label class="field-label" for="prod_tagline">Tagline</label>
                <input type="text" id="prod_tagline" name="tagline" class="field-input"
                       value="<?php echo isset($_POST['tagline']) ? htmlspecialchars($_POST['tagline']) : ''; ?>">
            </div>

            <div>
                <label class="field-label" for="prod_desc">Description</label>
                <textarea id="prod_desc" name="description" rows="4" class="field-textarea"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="prod_price">Price (&#8369;) <span aria-hidden="true">*</span></label>
                    <input type="number" id="prod_price" name="price" step="0.01" min="0" class="field-input" required
                           value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="prod_stock">Stock Quantity <span aria-hidden="true">*</span></label>
                    <input type="number" id="prod_stock" name="stock" min="0" class="field-input" required
                           value="<?php echo isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : ''; ?>">
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="prod_discount">Discount (%)</label>
                    <input type="number" id="prod_discount" name="discount_percent" min="0" max="100" class="field-input"
                           value="<?php echo isset($_POST['discount_percent']) ? htmlspecialchars($_POST['discount_percent']) : '0'; ?>">
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="prod_category">Category</label>
                    <select id="prod_category" name="category" class="admin-select" style="width:100%;">
                        <option value="eau-de-parfum"   <?= (($_POST['category'] ?? '') === 'eau-de-parfum')   ? 'selected' : '' ?>>Eau de Parfum</option>
                        <option value="eau-de-toilette" <?= (($_POST['category'] ?? '') === 'eau-de-toilette') ? 'selected' : '' ?>>Eau de Toilette</option>
                        <option value="gift-set"        <?= (($_POST['category'] ?? '') === 'gift-set')        ? 'selected' : '' ?>>Gift Set</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="on_sale" value="1"
                           <?php echo isset($_POST['on_sale']) ? 'checked' : ''; ?>
                           style="width:16px;height:16px;accent-color:var(--rose2);">
                    Mark as On Sale
                </label>
            </div>

            <div>
                <label class="field-label" for="prod_image">Product Image (JPG, PNG, max 2MB)</label>
                <input type="file" id="prod_image" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
                       class="field-input" style="padding:10px;">
                <p style="font-size:9px;color:var(--blush3);margin-top:6px;">
                    Recommended: square image, at least 400&times;400px
                </p>
            </div>

            <button type="submit" name="add_product"
                    class="btn-primary-rose" style="align-self:flex-start;">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Add Product
            </button>

        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ob_end_flush(); ?>
