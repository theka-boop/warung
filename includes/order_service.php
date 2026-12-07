<?php

function order_status_label(string $status): string
{
    $labels = [
        'pending' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'paid' => 'Sudah Dibayar',
        'cancelled' => 'Dibatalkan',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function order_payment_label(?string $method): string
{
    return ($method ?? 'cod') === 'qris' ? 'QRIS (Pakasir)' : 'COD / Bayar di Tempat';
}

function ensure_orders_payment_schema(PDO $pdo): void
{
    try {
        $columns = [
            'metode_pembayaran' => "VARCHAR(20) NOT NULL DEFAULT 'cod'",
            'pakasir_order_id' => 'VARCHAR(64) NULL',
            'payment_status' => "VARCHAR(20) NOT NULL DEFAULT 'pending'",
            'price_type' => "VARCHAR(20) NOT NULL DEFAULT 'eceran'",
        ];

        foreach ($columns as $column => $definition) {
            $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE " . $pdo->quote($column));
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN {$column} {$definition}");
            }
        }

        // Pastikan tabel transactions memiliki kolom order_id
        $stmt = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'order_id'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE transactions ADD COLUMN order_id INT NULL AFTER id");
        }
    } catch (PDOException $e) {
        // Abaikan error jika kolom sudah ada atau user tidak memiliki hak akses ALTER di shared hosting
    }
}

/**
 * @return int|bool
 */
function complete_order_payment(PDO $pdo, int $orderId)
{
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        return false;
    }

    if (in_array($order['status'], ['paid', 'cancelled'], true)) {
        if ($order['status'] === 'paid') {
            // Cari transaction_id yang terasosiasi dengan order_id ini
            $stmtTx = $pdo->prepare("SELECT id FROM transactions WHERE order_id = ?");
            $stmtTx->execute([$orderId]);
            $tx = $stmtTx->fetch(PDO::FETCH_ASSOC);
            if ($tx) {
                return (int) $tx['id'];
            }
            return true;
        }
        return false;
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'paid', payment_status = 'paid', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$orderId]);

        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $priceType = isset($order['price_type']) ? $order['price_type'] : 'eceran';
        $stmt = $pdo->prepare("INSERT INTO transactions (order_id, total_amount, price_type, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$orderId, $order['total_amount'], $priceType]);
        $transactionId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($orderItems as $item) {
            $stmt->execute([
                $transactionId,
                $item['product_id'],
                $item['quantity'],
                $item['price'],
            ]);

            $stmtUpdate = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $stmtUpdate->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->commit();
        return (int) $transactionId;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function build_whatsapp_order_message(
    array $itemsDetail,
    float $total,
    int $totalItems,
    string $metodePengiriman,
    ?string $alamatTujuan,
    string $metodePembayaran,
    int $orderId
): string {
    $message = "Halo, saya ingin memesan:\n\n";
    $message .= "📦 *Daftar Produk:*\n";
    $no = 1;
    $subtotal_produk = 0;
    foreach ($itemsDetail as $item) {
        $message .= $no++ . ". " . $item['nama'] . "\n";
        $message .= "   Qty: " . $item['quantity'] . " x Rp " . number_format($item['harga'], 0, ',', '.') . "\n";
        $message .= "   Subtotal: Rp " . number_format($item['subtotal'], 0, ',', '.') . "\n\n";
        $subtotal_produk += $item['subtotal'];
    }
    
    if ($metodePengiriman === 'antar') {
        $message .= "💵 Subtotal Produk: Rp " . number_format($subtotal_produk, 0, ',', '.') . "\n";
        $message .= "🏍️ Ongkos Kirim: Rp 1.000\n";
    }
    
    $message .= "💰 *Total Bayar: Rp " . number_format($total, 0, ',', '.') . "*\n";
    $message .= "📊 Total Item: " . $totalItems . " item\n\n";

    $message .= "🚚 *Metode Pengiriman:*\n";
    if ($metodePengiriman === 'antar') {
        $message .= "Antar langsung ke alamat\n";
        $message .= "📍 *Alamat Tujuan:*\n" . $alamatTujuan . "\n\n";
    } else {
        $message .= "Ambil di tempat\n\n";
    }

    $message .= "💳 *Metode Pembayaran:*\n";
    if ($metodePembayaran === 'qris') {
        $message .= "QRIS via Pakasir\n\n";
    } else {
        $message .= "Cash on Delivery (COD) / Bayar di Tempat\n\n";
    }

    $message .= "Mohon konfirmasi ketersediaan dan total pembayaran. Terima kasih!";
    $message .= "\n\n📋 *Order ID: #" . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT) . "*";

    return $message;
}
