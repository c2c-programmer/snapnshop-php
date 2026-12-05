
<?php

header("Content-Type: application/json");

require_once "db.php";

// =========================================
// SEND JSON RESPONSE
// =========================================

function respond($success, $message, $extra = [], $status = 200)
{
    http_response_code($status);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

// =========================================
// SEND ORDER CONFIRMATION USING RESEND
// =========================================

function sendOrderConfirmation($customer, $orderNumber, $items, $subtotal, $tax, $total)
{
    $apiKey = getenv("RESEND_API_KEY");

    if (!$apiKey) {
        error_log("SNAPNSHOP: RESEND_API_KEY is not configured.");
        return false;
    }

    $safeName = htmlspecialchars($customer["full_name"], ENT_QUOTES, "UTF-8");
    $safeOrderNumber = htmlspecialchars($orderNumber, ENT_QUOTES, "UTF-8");

    $itemRows = "";

    foreach ($items as $item) {
        $safeProductName = htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8");

        $itemRows .= "
            <tr>
                <td style='padding:10px;border-bottom:1px solid #ddd;'>
                    {$safeProductName}
                </td>
                <td style='padding:10px;border-bottom:1px solid #ddd;text-align:center;'>
                    {$item["quantity"]}
                </td>
                <td style='padding:10px;border-bottom:1px solid #ddd;text-align:right;'>
                    $" . number_format($item["line_total"], 2) . "
                </td>
            </tr>
        ";
    }

    $html = "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#222;'>
        <h1 style='color:#c99b45;'>SNAPNSHOP</h1>

        <h2>Thank you for your order, {$safeName}!</h2>

        <p>Your order has been successfully placed.</p>

        <p><strong>Order Number:</strong> {$safeOrderNumber}</p>

        <h3>Order Summary</h3>

        <table style='width:100%;border-collapse:collapse;'>
            <thead>
                <tr>
                    <th style='text-align:left;padding:10px;border-bottom:2px solid #222;'>Product</th>
                    <th style='text-align:center;padding:10px;border-bottom:2px solid #222;'>Qty</th>
                    <th style='text-align:right;padding:10px;border-bottom:2px solid #222;'>Price</th>
                </tr>
            </thead>
            <tbody>
                {$itemRows}
            </tbody>
        </table>

        <div style='margin-top:20px;text-align:right;'>
            <p>Subtotal: $" . number_format($subtotal, 2) . "</p>
            <p>Tax: $" . number_format($tax, 2) . "</p>
            <h2>Total: $" . number_format($total, 2) . "</h2>
        </div>

        <p>Thank you for shopping with SNAPNSHOP!</p>
    </div>
    ";

    $payload = [
        "from" => "SNAPNSHOP <onboarding@resend.dev>",
        "to" => [$customer["email"]],
        "subject" => "SNAPNSHOP Order Confirmation - " . $orderNumber,
        "html" => $html
    ];

    $ch = curl_init("https://api.resend.com/emails");

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

   

    if ($response === false || $httpStatus < 200 || $httpStatus >= 300) {
        error_log(
            "SNAPNSHOP Resend Error. HTTP: " .
            $httpStatus . " Response: " .
            ($response ?: $curlError)
        );

        return false;
    }

    return true;
}

// =========================================
// CHECK REQUEST METHOD
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Invalid request method.", [], 405);
}

// =========================================
// READ CUSTOMER AND ORDER DATA
// =========================================

$data = json_decode(file_get_contents("php://input"), true);

if (
    !is_array($data) ||
    !isset($data["customer"]) ||
    !is_array($data["customer"]) ||
    !isset($data["items"]) ||
    !is_array($data["items"]) ||
    count($data["items"]) === 0
) {
    respond(false, "Invalid order information.", [], 400);
}

$customer = $data["customer"];

// =========================================
// VALIDATE CUSTOMER INFORMATION
// =========================================

$requiredFields = [
    "full_name",
    "email",
    "phone",
    "address",
    "city",
    "state",
    "zip_code"
];

foreach ($requiredFields as $field) {
    if (
        !isset($customer[$field]) ||
        !is_string($customer[$field]) ||
        trim($customer[$field]) === ""
    ) {
        respond(false, "Please complete all customer information.", [], 400);
    }
}

$customer["email"] = trim($customer["email"]);

if (!filter_var($customer["email"], FILTER_VALIDATE_EMAIL)) {
    respond(false, "Please enter a valid email address.", [], 400);
}

// =========================================
// PROCESS ORDER
// =========================================

try {

    $pdo->beginTransaction();

    $subtotal = 0.00;
    $orderItems = [];

    // =====================================
    // VERIFY PRODUCTS AND STOCK
    // =====================================

    foreach ($data["items"] as $item) {

        if (!is_array($item)) {
            throw new Exception("Invalid item in your cart.");
        }

        $productId = filter_var(
            $item["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $item["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $productId === false ||
            $productId === null ||
            $productId < 1 ||
            $quantity === false ||
            $quantity === null ||
            $quantity < 1
        ) {
            throw new Exception("Invalid product or quantity.");
        }

        $stmt = $pdo->prepare("
            SELECT id, name, price, stock
            FROM products
            WHERE id = :id
            AND is_active = TRUE
            FOR UPDATE
        ");

        $stmt->execute(["id" => $productId]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("A selected product is unavailable.");
        }

        if ((int)$product["stock"] < $quantity) {
            throw new Exception(
                "Insufficient stock for " .
                $product["name"] .
                ". Available quantity: " .
                (int)$product["stock"]
            );
        }

        $unitPrice = (float)$product["price"];

        $lineTotal = round($unitPrice * $quantity, 2);

        $subtotal += $lineTotal;

        $orderItems[] = [
            "id" => (int)$product["id"],
            "name" => $product["name"],
            "quantity" => $quantity,
            "unit_price" => $unitPrice,
            "line_total" => $lineTotal
        ];
    }

    // =====================================
    // CALCULATE TOTALS
    // =====================================

    $subtotal = round($subtotal, 2);

    // Provisional project tax rate.
    $taxRate = 0.08875;

    $tax = round($subtotal * $taxRate, 2);

    $total = round($subtotal + $tax, 2);

    // =====================================
    // SAVE CUSTOMER
    // =====================================

    $stmt = $pdo->prepare("
        INSERT INTO customers
            (full_name, email, phone, address, city, state, zip_code)
        VALUES
            (:full_name, :email, :phone, :address, :city, :state, :zip_code)

        ON CONFLICT (email)
        DO UPDATE SET
            full_name = EXCLUDED.full_name,
            phone = EXCLUDED.phone,
            address = EXCLUDED.address,
            city = EXCLUDED.city,
            state = EXCLUDED.state,
            zip_code = EXCLUDED.zip_code

        RETURNING id
    ");

    $stmt->execute([
        "full_name" => trim($customer["full_name"]),
        "email" => $customer["email"],
        "phone" => trim($customer["phone"]),
        "address" => trim($customer["address"]),
        "city" => trim($customer["city"]),
        "state" => trim($customer["state"]),
        "zip_code" => trim($customer["zip_code"])
    ]);

    $customerId = $stmt->fetchColumn();

    // =====================================
    // GENERATE ORDER NUMBER
    // =====================================

    $orderNumber = "SNS-" . strtoupper(bin2hex(random_bytes(5)));

    $shippingAddress = implode(", ", [
        trim($customer["address"]),
        trim($customer["city"]),
        trim($customer["state"]),
        trim($customer["zip_code"])
    ]);

    // =====================================
    // SAVE ORDER
    // =====================================

    $stmt = $pdo->prepare("
        INSERT INTO orders
            (customer_id, order_number, subtotal, tax, total, status, shipping_address)
        VALUES
            (:customer_id, :order_number, :subtotal, :tax, :total, 'Pending', :shipping_address)
        RETURNING id
    ");

    $stmt->execute([
        "customer_id" => $customerId,
        "order_number" => $orderNumber,
        "subtotal" => $subtotal,
        "tax" => $tax,
        "total" => $total,
        "shipping_address" => $shippingAddress
    ]);

    $orderId = $stmt->fetchColumn();

    // =====================================
    // SAVE ORDER ITEMS AND UPDATE STOCK
    // =====================================

    foreach ($orderItems as $item) {

        $stmt = $pdo->prepare("
            INSERT INTO order_items
                (order_id, product_id, product_name, quantity, unit_price, line_total)
            VALUES
                (:order_id, :product_id, :product_name, :quantity, :unit_price, :line_total)
        ");

        $stmt->execute([
            "order_id" => $orderId,
            "product_id" => $item["id"],
            "product_name" => $item["name"],
            "quantity" => $item["quantity"],
            "unit_price" => $item["unit_price"],
            "line_total" => $item["line_total"]
        ]);

        $stmt = $pdo->prepare("
            UPDATE products
            SET stock = stock - :quantity,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");

        $stmt->execute([
            "quantity" => $item["quantity"],
            "id" => $item["id"]
        ]);
    }

    // =====================================
    // COMMIT DATABASE ORDER FIRST
    // =====================================

    $pdo->commit();

    // =====================================
    // SEND CONFIRMATION EMAIL
    // =====================================

    $emailSent = sendOrderConfirmation(
        $customer,
        $orderNumber,
        $orderItems,
        $subtotal,
        $tax,
        $total
    );

    if ($emailSent) {
        $message = "Your order was placed successfully. A confirmation email has been sent.";
    } else {
        $message = "Your order was placed successfully, but the confirmation email could not be sent.";
    }

    respond(
        true,
        $message,
        [
            "order_number" => $orderNumber,
            "subtotal" => $subtotal,
            "tax" => $tax,
            "total" => $total,
            "email_sent" => $emailSent
        ]
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("SNAPNSHOP Checkout Error: " . $e->getMessage());

    respond(
        false,
        "Something went wrong while processing your order. Please check the server error log.",
        [],
        500
    );
}
