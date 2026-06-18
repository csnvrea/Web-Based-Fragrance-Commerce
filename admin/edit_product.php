<?php
ob_start();
require_once __DIR__ . '/../includes/admin_auth.php';
include __DIR__ . '/../includes/Product.inc.php';

$page_title = 'Edit Product';
include __DIR__ . '/../includes/admin_header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /delina_store/admin/inventory.php');
    exit();
}

$product_id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    header('Location: /delina_store/admin/inventory.php');
    exit();
}

$errors = [];

if (isset($_POST['update_product'])) {

    // CSRF validation first
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token. Please try again.";
    } else {

        $name             = trim($_POST['name']             ?? '');
        $tagline          = trim($_POST['tagline']          ?? '');
        $description      = trim($_POST['description']      ?? '');
        $price            = trim($_POST['price']            ?? '');
        $stock            = trim($_POST['stock']            ?? '');
        $category         = trim($_POST['category']         ?? '');
        $on_sale          = isset($_POST['on_sale']) ? 1 : 0;
        $discount_percent = isset($_POST['discount_percent']) ? (float)$_POST['discount_percent'] : 0;

        if (empty($name))  $errors[] = "Product name is required.";
        if (empty($price)) $errors[] = "Price is required.";
        if (empty($stock)) $errors[] = "Stock is required.";

        if (!empty($price) && !is_numeric($price)) $errors[] = "Price must be a number.";
        if (!empty($stock) && !is_numeric($stock)) $errors[] = "Stock must be a number.";
        if (is_numeric($price) && $price < 0) $errors[] = "Price cannot be negative.";
        if (is_numeric($stock) && $stock < 0) $errors[] = "Stock cannot be negative.";

        $image_name = $row['image'];

        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type     = mime_content_type($_FILES['image']['tmp_name']);
            $file_size     = $_FILES['image']['size'];
            $tmp_name      = $_FILES['image']['tmp_name'];

            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Only JPG, PNG, GIF and WEBP images are allowed.";
            }
            if ($file_size > 2 * 1024 * 1024) {
                $errors[] = "Image must be smaller than 2MB.";
            }

            if (empty($errors)) {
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

            $upd_stmt = mysqli_prepare($conn,
                "UPDATE products SET name=?, tagline=?, description=?, price=?, stock=?, image=?, category=?, on_sale=?, discount_percent=? WHERE id=?");

            if ($upd_stmt) {
                $p_name  = $prod->name; $p_tag   = $prod->tagline;
                $p_desc  = $prod->description; $p_price = $prod->price;
                $p_stock = $prod->stock; $p_image = $prod->image;

                mysqli_stmt_bind_param($upd_stmt, "sssdissiii",
                    $p_name, $p_tag, $p_desc, $p_price, $p_stock,
                    $p_image, $category, $on_sale, $discount_percent, $product_id);

                if (mysqli_stmt_execute($upd_stmt)) {
                    header('Location: /delina_store/admin/inventory.php?msg=updated');
                    exit();
                } else {
                    $errors[] = "Database error: " . mysqli_stmt_error($upd_stmt);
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
       onmouseover="this.style.color='var(--rose)'" onmouseout="this.style.color='var(--blush3)'">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Inventory
    </a>
    <h1 class="page-header-title">Edit Product</h1>
    <p class="page-header-sub">
        Editing: <em><?php echo htmlspecialchars($row['name']); ?></em>
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert-error reveal" role="alert">
        <?php foreach ($errors as $error): ?>
            <p>&bull; <?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="admin-form-wrap reveal reveal-delay-1">
    <form method="POST" enctype="multipart/form-data"
          action="/delina_store/admin/edit_product.php?id=<?php echo $product_id; ?>"
          aria-label="Edit product form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="field-group">

            <div>
                <label class="field-label" for="edit_name">Product Name <span aria-hidden="true">*</span></label>
                <input type="text" id="edit_name" name="name" class="field-input" required maxlength="100"
                       value="<?php echo htmlspecialchars($row['name']); ?>">
            </div>

            <div>
                <label class="field-label" for="edit_tagline">Tagline</label>
                <input type="text" id="edit_tagline" name="tagline" class="field-input"
                       value="<?php echo htmlspecialchars($row['tagline']); ?>">
            </div>

            <div>
                <label class="field-label" for="edit_desc">Description</label>
                <textarea id="edit_desc" name="description" rows="4" class="field-textarea"><?php echo htmlspecialchars($row['description']); ?></textarea>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="edit_price">Price (&#8369;) <span aria-hidden="true">*</span></label>
                    <input type="number" id="edit_price" name="price" step="0.01" min="0" class="field-input" required
                           value="<?php echo htmlspecialchars($row['price']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="edit_stock">Stock Quantity <span aria-hidden="true">*</span></label>
                    <input type="number" id="edit_stock" name="stock" min="0" class="field-input" required
                           value="<?php echo htmlspecialchars($row['stock']); ?>">
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="edit_discount">Discount (%)</label>
                    <input type="number" id="edit_discount" name="discount_percent" min="0" max="100" class="field-input"
                           value="<?php echo htmlspecialchars($row['discount_percent']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="edit_category">Category</label>
                    <select id="edit_category" name="category" class="admin-select" style="width:100%;">
                        <option value="eau-de-parfum"   <?php echo $row['category']==='eau-de-parfum'   ? 'selected' : ''; ?>>Eau de Parfum</option>
                        <option value="eau-de-toilette" <?php echo $row['category']==='eau-de-toilette' ? 'selected' : ''; ?>>Eau de Toilette</option>
                        <option value="gift-set"        <?php echo $row['category']==='gift-set'        ? 'selected' : ''; ?>>Gift Set</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="on_sale" value="1"
                           <?php echo $row['on_sale'] ? 'checked' : ''; ?>
                           style="width:16px;height:16px;accent-color:var(--rose2);">
                    Mark as On Sale
                </label>
            </div>

            <?php if (!empty($row['image'])): ?>
                <div>
                    <label class="field-label">Current Image</label>
                    <div style="margin-top:8px;display:flex;align-items:center;gap:16px;">
                        <img src="/delina_store/uploads/<?php echo htmlspecialchars($row['image']); ?>"
                             alt="Current product image"
                             style="width:88px;height:88px;object-fit:contain;border-radius:var(--radius-md);
                                    background:var(--petal2);padding:8px;mix-blend-mode:multiply;
                                    border:1px solid var(--glass-border);">
                        <span style="font-size:9px;color:var(--blush3);">Upload a new image to replace</span>
                    </div>
                </div>
            <?php endif; ?>

            <div>
                <label class="field-label" for="edit_image">
                    <?php echo !empty($row['image']) ? 'Replace Image (optional)' : 'Product Image'; ?>
                    &mdash; JPG, PNG, max 2MB
                </label>
                <input type="file" id="edit_image" name="image"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       class="field-input" style="padding:10px;">
            </div>

            <button type="submit" name="update_product"
                    class="btn-primary-rose" style="align-self:flex-start;">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                Update Product
            </button>

        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ob_end_flush(); ?>
