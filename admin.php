
<?php

session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Strict",
    "secure" => !empty($_SERVER["HTTPS"])
]);

session_start();
require_once "db.php";

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function redirectToAdmin(): void {
    header("Location: admin.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

// Handle all form submissions.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    // ADMIN LOGIN
    if ($action === "login") {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = $pdo->prepare(
            "SELECT id, username, password_hash
             FROM admin
             WHERE username = :username"
        );

        $stmt->execute([":username" => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin["password_hash"])) {
            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["admin_username"] = $admin["username"];
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            redirectToAdmin();
        } else {
            $error = "Incorrect username or password.";
        }
    }

    // LOGOUT
    elseif ($action === "logout" && !empty($_SESSION["admin_id"])) {
        $_SESSION = [];
        session_destroy();

        redirectToAdmin();
    }

    // ALL OTHER ACTIONS REQUIRE ADMIN LOGIN
    elseif (!empty($_SESSION["admin_id"])) {

        // ADD PRODUCT
        if ($action === "add_product") {
            $name = trim($_POST["name"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $price = $_POST["price"] ?? "";
            $stock = $_POST["stock"] ?? "";
            $image = trim($_POST["image_url"] ?? "");

            if (
                $name === "" ||
                $category === "" ||
                !is_numeric($price) ||
                (float)$price < 0 ||
                filter_var($stock, FILTER_VALIDATE_INT) === false ||
                (int)$stock < 0
            ) {
                $error = "Please enter valid product details, price and stock.";
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                    (name, category, description, price, stock, image_url, is_active)
                    VALUES
                    (:name, :category, :description, :price, :stock, :image_url, TRUE)"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":category" => $category,
                    ":description" => $description,
                    ":price" => $price,
                    ":stock" => $stock,
                    ":image_url" => $image
                ]);

                $_SESSION["flash"] = "Product added successfully.";
                redirectToAdmin();
            }
        }

        // UPDATE PRODUCT
        elseif ($action === "update_product") {
            $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
            $name = trim($_POST["name"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $price = $_POST["price"] ?? "";
            $stock = $_POST["stock"] ?? "";
            $image = trim($_POST["image_url"] ?? "");

            if (
                !$id ||
                $name === "" ||
                $category === "" ||
                !is_numeric($price) ||
                (float)$price < 0 ||
                filter_var($stock, FILTER_VALIDATE_INT) === false ||
                (int)$stock < 0
            ) {
                $error = "Please enter valid product details.";
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET name = :name,
                         category = :category,
                         description = :description,
                         price = :price,
                         stock = :stock,
                         image_url = :image_url,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":category" => $category,
                    ":description" => $description,
                    ":price" => $price,
                    ":stock" => $stock,
                    ":image_url" => $image,
                    ":id" => $id
                ]);

                $_SESSION["flash"] = "Product updated successfully.";
                redirectToAdmin();
            }
        }

        // ARCHIVE PRODUCT (SOFT DELETE)
        elseif ($action === "archive_product") {
            $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

            if ($id) {
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET is_active = FALSE,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id"
                );

                $stmt->execute([":id" => $id]);

                $_SESSION["flash"] = "Product removed from the active store.";
                redirectToAdmin();
            }
        }

        // RESTORE PRODUCT
        elseif ($action === "restore_product") {
            $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

            if ($id) {
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET is_active = TRUE,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id"
                );

                $stmt->execute([":id" => $id]);

                $_SESSION["flash"] = "Product restored successfully.";
                redirectToAdmin();
            }
        }
    }
}

// LOGIN PAGE
if (empty($_SESSION["admin_id"])) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SNAPNSHOP | Admin Login</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f5f5f3;
            font-family: Arial, sans-serif;
        }
        .login-box {
            width: min(420px, 92%);
            padding: 38px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 35px rgba(0,0,0,.08);
        }
        h1 { text-align: center; letter-spacing: 2px; }
        h2 { text-align: center; margin-top: 30px; }
        label { display: block; margin: 18px 0 7px; }
        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        button {
            width: 100%;
            margin-top: 24px;
            padding: 14px;
            background: #171717;
            color: white;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover { background: #d4a95b; color: #171717; }
        .message { color: #b42318; text-align: center; }
        a { color: #171717; }
        .back { text-align: center; margin-top: 22px; }
    </style>
</head>
<body>

<div class="login-box">
    <h1>SNAPNSHOP</h1>
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="message"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= h($_SESSION["csrf_token"]) ?>">
        <input type="hidden" name="action" value="login">

        <label>Username</label>
        <input type="text" name="username" required autocomplete="username">

        <label>Password</label>
        <input type="password" name="password" required
               autocomplete="current-password">

        <button type="submit">Login to Dashboard</button>
    </form>

    <p class="back"><a href="index.php">Back to Store</a></p>
</div>

</body>
</html>
<?php
exit;
}

// LOAD PRODUCTS
$stmt = $pdo->query(
    "SELECT * FROM products ORDER BY id DESC"
);
$products = $stmt->fetchAll();

$activeCount = 0;
foreach ($products as $p) {
    if ($p["is_active"]) {
        $activeCount++;
    }
}

// LOAD PRODUCT FOR EDITING
$editProduct = null;
$editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([":id" => $editId]);
    $editProduct = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>SNAPNSHOP | Admin Dashboard</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #f5f5f3;
    color: #171717;
    font-family: Arial, sans-serif;
}

header {
    background: #171717;
    color: white;
    padding: 22px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 24px;
    font-weight: bold;
    letter-spacing: 2px;
}

header a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
}

header a:hover { color: #d4a95b; }

.container {
    width: 90%;
    max-width: 1250px;
    margin: 40px auto;
}

h1, h2 { margin-top: 0; }

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 18px;
    margin: 25px 0;
}

.stat, .panel {
    background: white;
    padding: 24px;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.stat strong {
    display: block;
    font-size: 30px;
    margin-top: 10px;
}

.panel { margin: 25px 0; }

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.field.full { grid-column: 1 / -1; }

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font: inherit;
}

textarea { min-height: 85px; resize: vertical; }

button, .button {
    display: inline-block;
    padding: 11px 16px;
    border: 0;
    border-radius: 5px;
    background: #171717;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-weight: bold;
}

button:hover, .button:hover {
    background: #d4a95b;
    color: #171717;
}

.gold { background: #d4a95b; color: #171717; }

.danger { background: #a52a2a; color: white; }

.secondary { background: #666; color: white; }

.actions {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.actions form { margin: 0; }

.table-wrap { overflow-x: auto; }

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    min-width: 760px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th { background: #171717; color: white; }

tr:hover td { background: #faf9f5; }

.status {
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    background: #e5f4e8;
    color: #246b36;
}

.inactive {
    background: #eee;
    color: #666;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin: 15px 0;
    background: #e5f4e8;
    color: #246b36;
}

.error {
    background: #fce8e6;
    color: #a52a2a;
}

footer {
    background: #171717;
    color: white;
    text-align: center;
    padding: 25px;
    margin-top: 60px;
}

@media(max-width: 650px) {
    .form-grid { grid-template-columns: 1fr; }
    .field.full { grid-column: auto; }
    header { padding: 20px; }
    .container { width: 94%; }
}
</style>
</head>

<body>

<header>
    <div class="logo">SNAPNSHOP ADMIN</div>

    <nav>
        <a href="index.php">View Store</a>
        <a href="admin.php">Dashboard</a>

        <form method="POST" style="display:inline-block;">
            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="gold">Logout</button>
        </form>
    </nav>
</header>

<main class="container">

    <h1>Welcome, <?= h($_SESSION["admin_username"]) ?></h1>
    <p>Manage your SNAPNSHOP products and inventory.</p>

    <?php if ($success): ?>
        <div class="message"><?= h($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="stats">
        <div class="stat">
            Active Products
            <strong><?= $activeCount ?></strong>
        </div>

        <div class="stat">
            Total Products
            <strong><?= count($products) ?></strong>
        </div>

        <div class="stat">
            Archived Products
            <strong><?= count($products) - $activeCount ?></strong>
        </div>
    </section>

    <section class="panel">
        <h2><?= $editProduct ? "Edit Product" : "Add New Product" ?></h2>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action"
                   value="<?= $editProduct ? "update_product" : "add_product" ?>">

            <?php if ($editProduct): ?>
                <input type="hidden" name="id"
                       value="<?= h($editProduct["id"]) ?>">
            <?php endif; ?>

            <div class="form-grid">

                <div class="field">
                    <label>Product Name</label>
                    <input type="text" name="name" required maxlength="150"
                           value="<?= h($editProduct["name"] ?? "") ?>">
                </div>

                <div class="field">
                    <label>Category</label>
                    <select name="category" required>
                        <?php
                        $categories = [
                            "Electronics",
                            "Accessories",
                            "Beauty",
                            "Fashion"
                        ];
                        $selectedCategory = $editProduct["category"] ?? "";
                        ?>
                        <option value="">Choose Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= h($category) ?>"
                                <?= $selectedCategory === $category ? "selected" : "" ?>>
                                <?= h($category) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Price ($)</label>
                    <input type="number" name="price" min="0" step="0.01"
                           required value="<?= h($editProduct["price"] ?? "") ?>">
                </div>

                <div class="field">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" min="0" step="1"
                           required value="<?= h($editProduct["stock"] ?? "0") ?>">
                </div>

                <div class="field full">
                    <label>Product Image URL</label>
                    <input type="url" name="image_url"
                           placeholder="https://example.com/image.jpg"
                           value="<?= h($editProduct["image_url"] ?? "") ?>">
                </div>

                <div class="field full">
                    <label>Description</label>
                    <textarea name="description"><?= h($editProduct["description"] ?? "") ?></textarea>
                </div>

            </div>

            <br>

            <button type="submit" class="gold">
                <?= $editProduct ? "Save Changes" : "Add Product" ?>
            </button>

            <?php if ($editProduct): ?>
                <a href="admin.php" class="button secondary">Cancel</a>
            <?php endif; ?>

        </form>
    </section>

    <section class="panel">
        <h2>Product Inventory</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$products): ?>
                    <tr>
                        <td colspan="7">No products in your database yet.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= h($product["id"]) ?></td>
                        <td><?= h($product["name"]) ?></td>
                        <td><?= h($product["category"]) ?></td>
                        <td>$<?= number_format((float)$product["price"], 2) ?></td>
                        <td><?= h($product["stock"]) ?></td>

                        <td>
                            <?php if ($product["is_active"]): ?>
                                <span class="status">Active</span>
                            <?php else: ?>
                                <span class="status inactive">Archived</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="actions">
                                <a class="button"
                                   href="admin.php?edit=<?= h($product["id"]) ?>">
                                    Edit
                                </a>

                                <?php if ($product["is_active"]): ?>
                                    <form method="POST"
                                          onsubmit="return confirm('Archive this product?');">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= h($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action"
                                               value="archive_product">
                                        <input type="hidden" name="id"
                                               value="<?= h($product["id"]) ?>">
                                        <button type="submit" class="danger">
                                            Archive
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= h($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action"
                                               value="restore_product">
                                        <input type="hidden" name="id"
                                               value="<?= h($product["id"]) ?>">
                                        <button type="submit" class="gold">
                                            Restore
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                </tbody>
            </table>
        </div>
    </section>

</main>

<footer>
    <p>SNAPNSHOP Admin Dashboard &copy; 2026</p>
</footer>

</body>
</html>
