
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// ================================
// ADMIN AUTHENTICATION
// ================================

if (
    empty($_SESSION['admin_logged_in']) ||
    empty($_SESSION['admin_id'])
) {
    header('Location: login.php');
    exit;
}

// ================================
// HELPERS
// ================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function createSlug(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');

    return $slug ?: 'product-' . time();
}

// ================================
// PRODUCT ID
// ================================

if (
    !isset($_GET['id']) ||
    !ctype_digit((string) $_GET['id']) ||
    (int) $_GET['id'] < 1
) {
    header('Location: products.php');
    exit;
}

$productId = (int) $_GET['id'];

// ================================
// FETCH PRODUCT
// ================================

$stmt = $pdo->prepare("
    SELECT *
    FROM products
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $productId]);

$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

// ================================
// CSRF PROTECTION
// ================================

if (empty($_SESSION['product_edit_csrf'])) {
    $_SESSION['product_edit_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];

// ================================
// FORM VALUES
// ================================

$name = $product['name'];
$brand = $product['brand'];
$description = $product['description'] ?? '';
$price = $product['price'];
$gender = $product['gender'] ?? 'Unisex';
$volume = $product['volume'] ?? '';
$stock = $product['stock'];
$categoryId = $product['category_id'] !== null
    ? (string) $product['category_id']
    : '';

$isFeatured = (int) $product['is_featured'];

// ================================
// FORM SUBMISSION
// ================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['product_edit_csrf'], $token)
    ) {
        $errors[] = 'Invalid request. Please refresh the page.';
    }

    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $gender = $_POST['gender'] ?? 'Unisex';
    $volume = trim($_POST['volume'] ?? '');
    $stock = trim($_POST['stock'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

    // ================================
    // VALIDATION
    // ================================

    if ($name === '' || strlen($name) > 150) {
        $errors[] = 'Product name is required and must be under 150 characters.';
    }

    if ($brand === '' || strlen($brand) > 100) {
        $errors[] = 'Brand is required and must be under 100 characters.';
    }

    if (
        $price === '' ||
        !is_numeric($price) ||
        (float) $price < 0 ||
        (float) $price > 999999999999
    ) {
        $errors[] = 'Please enter a valid product price.';
    }

    if (!in_array($gender, ['Men', 'Women', 'Unisex'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    if (strlen($volume) > 30) {
        $errors[] = 'Volume must be under 30 characters.';
    }

    if (
        $stock === '' ||
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int) $stock < 0
    ) {
        $errors[] = 'Please enter a valid stock quantity.';
    }

    if (
        $categoryId !== '' &&
        !in_array((string) $categoryId, ['1', '2', '3'], true)
    ) {
        $errors[] = 'Please select a valid category.';
    }

    // ================================
    // IMAGE VALIDATION
    // ================================

    $uploadedFile = $_FILES['image'] ?? null;
    $newImagePath = null;

    if (
        $uploadedFile &&
        $uploadedFile['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Image upload failed.';

        } elseif ($uploadedFile['size'] > 5 * 1024 * 1024) {

            $errors[] = 'Image size must not exceed 5 MB.';

        } else {

            $allowedMimeTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($uploadedFile['tmp_name']);

            if (!isset($allowedMimeTypes[$mimeType])) {

                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';

            } elseif (@getimagesize($uploadedFile['tmp_name']) === false) {

                $errors[] = 'Invalid image file.';

            }

        }
    }

    // ================================
    // UPDATE PRODUCT
    // ================================

    if (empty($errors)) {

        try {

            // Generate unique slug

            $slugBase = createSlug($name);
            $slug = $slugBase;
            $counter = 1;

            $slugCheck = $pdo->prepare("
                SELECT COUNT(*)
                FROM products
                WHERE slug = :slug
                AND id != :id
            ");

            while (true) {

                $slugCheck->execute([
                    'slug' => $slug,
                    'id' => $productId
                ]);

                if ((int) $slugCheck->fetchColumn() === 0) {
                    break;
                }

                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            // Upload new image

            $imagePath = $product['image'];

            if (
                $uploadedFile &&
                $uploadedFile['error'] === UPLOAD_ERR_OK
            ) {

                $uploadDirectory = __DIR__ . '/../assets/images/products/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    throw new RuntimeException('Could not create image directory.');
                }

                $extension = $allowedMimeTypes[$mimeType];

                $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

                $destination = $uploadDirectory . $fileName;

                if (!move_uploaded_file($uploadedFile['tmp_name'], $destination)) {
                    throw new RuntimeException('Could not upload image.');
                }

                $newImagePath = 'assets/images/products/' . $fileName;
                $imagePath = $newImagePath;
            }

            // Update database

            $stmt = $pdo->prepare("
                UPDATE products SET
                    category_id = :category_id,
                    name = :name,
                    brand = :brand,
                    slug = :slug,
                    description = :description,
                    price = :price,
                    image = :image,
                    gender = :gender,
                    volume = :volume,
                    stock = :stock,
                    is_featured = :is_featured
                WHERE id = :id
            ");

            $stmt->execute([
                'category_id' => $categoryId !== ''
                    ? (int) $categoryId
                    : null,

                'name' => $name,
                'brand' => $brand,
                'slug' => $slug,
                'description' => $description,
                'price' => $price,
                'image' => $imagePath,
                'gender' => $gender,
                'volume' => $volume !== '' ? $volume : null,
                'stock' => (int) $stock,
                'is_featured' => $isFeatured,
                'id' => $productId
            ]);

            // Delete old image after successful update

            if ($newImagePath !== null && !empty($product['image'])) {

                $oldImage = $product['image'];

                if (
                    str_starts_with($oldImage, 'assets/images/products/') &&
                    !str_contains($oldImage, '..')
                ) {
                    $oldImagePath = __DIR__ . '/../' . $oldImage;

                    if (is_file($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
            }

            unset($_SESSION['product_edit_csrf']);

            header('Location: products.php?updated=1');
            exit;

        } catch (Throwable $exception) {

            // Remove newly uploaded image if update failed

            if ($newImagePath !== null) {

                $uploadedPath = __DIR__ . '/../' . $newImagePath;

                if (is_file($uploadedPath)) {
                    unlink($uploadedPath);
                }
            }

            error_log($exception->getMessage());

            $errors[] = 'Could not update the product. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Product | VELORA Admin</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --dark: #171916;
            --gold: #a18a65;
            --ivory: #f7f5ef;
            --white: #fff;
            --muted: #88877f;
            --border: #e5e1d8;
        }

        body {
            min-height: 100vh;
            padding: 40px 20px;
            background: var(--ivory);
            color: var(--dark);
            font-family: Arial, sans-serif;
        }

        .container {
            width: 100%;
            max-width: 850px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        h1 {
            font-family: Georgia, serif;
            font-size: 34px;
            font-weight: 400;
        }

        .back-link {
            color: var(--gold);
            text-decoration: none;
            font-size: 13px;
        }

        .form-card {
            padding: 35px;
            background: var(--white);
            border: 1px solid var(--border);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 12px;
            font-weight: 600;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 3px;
            outline: none;
            background: #fff;
            color: var(--dark);
            font: inherit;
            font-size: 13px;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--gold);
        }

        textarea {
            min-height: 130px;
            resize: vertical;
        }

        input[type="file"] {
            padding: 11px;
        }

        .current-image {
            width: 110px;
            height: 130px;
            object-fit: cover;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: #eee;
        }

        .checkbox-field {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-field input {
            width: 17px;
            height: 17px;
            accent-color: var(--gold);
        }

        .checkbox-field label {
            font-weight: 400;
        }

        .errors {
            padding: 16px;
            margin-bottom: 25px;
            background: #fae9e7;
            color: #a34b42;
            font-size: 13px;
            line-height: 1.8;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-top: 30px;
        }

        .submit-button {
            padding: 15px 25px;
            border: none;
            background: var(--dark);
            color: var(--white);
            font-size: 12px;
            letter-spacing: 1px;
            cursor: pointer;
            transition: background .2s ease;
        }

        .submit-button:hover {
            background: var(--gold);
        }

        .cancel-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 12px;
        }

        .hint {
            color: var(--muted);
            font-size: 11px;
        }

        @media (max-width: 600px) {

            body {
                padding: 25px 12px;
            }

            .form-card {
                padding: 22px 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <header class="header">

        <h1>Edit Product.</h1>

        <a href="products.php" class="back-link">
            ← Back to Products
        </a>

    </header>

    <div class="form-card">

        <?php if (!empty($errors)): ?>

            <div class="errors">

                <?php foreach ($errors as $error): ?>

                    <div><?= e($error) ?></div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['product_edit_csrf']) ?>"
            >

            <div class="form-grid">

                <div class="field">

                    <label for="name">Product Name *</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        value="<?= e($name) ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="brand">Brand *</label>

                    <input
                        type="text"
                        id="brand"
                        name="brand"
                        maxlength="100"
                        value="<?= e($brand) ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="category_id">Category</label>

                    <select id="category_id" name="category_id">

                        <option value="">Select Category</option>

                        <option value="1" <?= $categoryId === '1' ? 'selected' : '' ?>>
                            For Him
                        </option>

                        <option value="2" <?= $categoryId === '2' ? 'selected' : '' ?>>
                            For Her
                        </option>

                        <option value="3" <?= $categoryId === '3' ? 'selected' : '' ?>>
                            Unisex
                        </option>

                    </select>

                </div>

                <div class="field">

                    <label for="gender">Gender *</label>

                    <select id="gender" name="gender" required>

                        <option value="Men" <?= $gender === 'Men' ? 'selected' : '' ?>>
                            Men
                        </option>

                        <option value="Women" <?= $gender === 'Women' ? 'selected' : '' ?>>
                            Women
                        </option>

                        <option value="Unisex" <?= $gender === 'Unisex' ? 'selected' : '' ?>>
                            Unisex
                        </option>

                    </select>

                </div>

                <div class="field">

                    <label for="price">Price (T) *</label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        step="0.01"
                        value="<?= e($price) ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="volume">Volume</label>

                    <input
                        type="text"
                        id="volume"
                        name="volume"
                        maxlength="30"
                        value="<?= e($volume) ?>"
                        placeholder="e.g. 100ml"
                    >

                </div>

                <div class="field">

                    <label for="stock">Stock Quantity *</label>

                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        min="0"
                        step="1"
                        value="<?= e($stock) ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="image">New Product Image</label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <span class="hint">
                        Leave empty to keep the current image.
                    </span>

                </div>

                <?php if (!empty($product['image'])): ?>

                    <div class="field full">

                        <label>Current Image</label>

                        <img
                            class="current-image"
                            src="../<?= e(ltrim($product['image'], '/')) ?>"
                            alt="<?= e($product['name']) ?>"
                        >

                    </div>

                <?php endif; ?>

                <div class="field full">

                    <label for="description">Product Description</label>

                    <textarea
                        id="description"
                        name="description"
                    ><?= e($description) ?></textarea>

                </div>

                <div class="field full">

                    <div class="checkbox-field">

                        <input
                            type="checkbox"
                            id="is_featured"
                            name="is_featured"
                            value="1"
                            <?= $isFeatured ? 'checked' : '' ?>
                        >

                        <label for="is_featured">
                            Feature this product on the homepage
                        </label>

                    </div>

                </div>

            </div>

            <div class="actions">

                <button type="submit" class="submit-button">
                    UPDATE PRODUCT
                </button>

                <a href="products.php" class="cancel-link">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
