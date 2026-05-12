<?php
// ── QuickMart Retail Checkout App ──────────────────────────────────────────
// PHP handles any server-side logic (session, order processing, etc.)
// All UI is driven by vanilla JS state management

session_start();

// Simulate order storage in session
if (!isset($_SESSION['orders'])) {
    $_SESSION['orders'] = [
        ['id' => 'QM491823', 'date' => '11 May 2026', 'total' => 342.50, 'items' => 5, 'method' => 'UPI',    'status' => 'Completed'],
        ['id' => 'QM388104', 'date' => '09 May 2026', 'total' => 118.00, 'items' => 2, 'method' => 'Card',   'status' => 'Completed'],
        ['id' => 'QM271293', 'date' => '05 May 2026', 'total' => 576.25, 'items' => 8, 'method' => 'Wallet', 'status' => 'Completed'],
    ];
}

// Handle AJAX: save new order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'save_order') {
        $order = [
            'id'     => 'QM' . substr(time(), -6),
            'date'   => date('d M Y'),
            'total'  => floatval($_POST['total']  ?? 0),
            'items'  => intval($_POST['items']    ?? 0),
            'method' => htmlspecialchars($_POST['method'] ?? 'Cash'),
            'status' => 'Completed',
        ];
        array_unshift($_SESSION['orders'], $order);
        echo json_encode(['success' => true, 'order' => $order]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// Pass PHP orders to JS
$ordersJson = json_encode($_SESSION['orders']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<title>QuickMart</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet" />
<style>
/* ── Reset & Variables ──────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg:       #F7F5F0;
  --surface:  #FFFFFF;
  --card:     #FFFDF9;
  --border:   #E8E4DC;
  --accent:   #1A3A2A;
  --accent2:  #2D6A4F;
  --gold:     #C8963C;
  --gold-lt:  #FDF3E3;
  --text:     #1C1C1A;
  --muted:    #6B6860;
  --danger:   #C0392B;
  --success:  #1A7A45;
  --radius:   14px;
  --shadow:   0 2px 16px rgba(0,0,0,0.07);
  --shadow-lg:0 8px 40px rgba(0,0,0,0.12);
  --font:     'DM Sans', sans-serif;
  --mono:     'DM Mono', monospace;
  --serif:    'Playfair Display', serif;
  --nav-h:    68px;
}
html, body { height: 100%; background: #e8e4dc; font-family: var(--font); color: var(--text); }
button { cursor: pointer; border: none; background: none; font-family: var(--font); }
input  { font-family: var(--font); }
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

/* ── Animations ─────────────────────────────────────────────────────── */
@keyframes fadeUp  { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeIn  { from { opacity:0; } to { opacity:1; } }
@keyframes slideUp { from { transform:translateY(100%); } to { transform:translateY(0); } }
@keyframes pulse   { 0%,100%{transform:scale(1);} 50%{transform:scale(1.12);} }
@keyframes scanline{ 0%{top:20%;} 100%{top:80%;} }
.fade-up  { animation: fadeUp  0.35s ease both; }
.fade-in  { animation: fadeIn  0.25s ease both; }
.slide-up { animation: slideUp 0.4s cubic-bezier(.32,.72,0,1) both; }

/* ── App Shell ──────────────────────────────────────────────────────── */
#app {
  height: 100vh;
  max-width: 430px;
  margin: 0 auto;
  background: var(--bg);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  position: relative;
  box-shadow: 0 0 60px rgba(0,0,0,0.25);
}
#screen-wrap {
  flex: 1;
  overflow: hidden;
  padding-bottom: var(--nav-h);
  display: flex;
  flex-direction: column;
}
.screen { display: none; flex-direction: column; height: 100%; overflow: hidden; }
.screen.active { display: flex; }

/* ── Bottom Nav ─────────────────────────────────────────────────────── */
#nav-bar {
  position: absolute;
  bottom: 0; left: 0; right: 0;
  background: var(--surface);
  border-top: 1px solid var(--border);
  display: flex;
  height: var(--nav-h);
  z-index: 100;
  box-shadow: 0 -4px 24px rgba(0,0,0,0.07);
}
.nav-btn {
  flex: 1; display: flex; flex-direction: column; align-items: center;
  justify-content: center; gap: 3px; position: relative;
  color: var(--muted); transition: color 0.2s; font-size: 10px; font-weight: 400;
}
.nav-btn.active { color: var(--accent); font-weight: 600; }
.nav-btn::after {
  content: ''; position: absolute; top: 0; left: 25%; right: 25%;
  height: 2px; background: var(--accent); border-radius: 0 0 4px 4px;
  opacity: 0; transition: opacity 0.2s;
}
.nav-btn.active::after { opacity: 1; }
.nav-icon { font-size: 20px; line-height: 1; position: relative; }
.nav-badge {
  position: absolute; top: -5px; right: -8px;
  background: var(--gold); color: #fff;
  font-size: 9px; font-weight: 700; font-family: var(--mono);
  border-radius: 10px; padding: 1px 4px; line-height: 14px;
  display: none;
}
.nav-badge.show { display: block; }

/* ── Header ─────────────────────────────────────────────────────────── */
.app-header {
  background: var(--accent); padding: 16px 20px 12px;
  display: flex; align-items: center; justify-content: space-between;
  flex-shrink: 0;
}
.header-brand { color: #a8c5b5; font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 2px; }
.header-title { color: #fff; font-size: 18px; font-weight: 600; font-family: var(--serif); }
.header-cart-btn {
  position: relative; background: rgba(255,255,255,0.12);
  border-radius: 12px; padding: 8px 14px;
  display: flex; align-items: center; gap: 6px;
  color: #fff; font-size: 14px;
}
.header-cart-count {
  background: var(--gold); color: #fff; font-size: 11px; font-weight: 700;
  border-radius: 20px; padding: 1px 7px; font-family: var(--mono);
  display: none;
}
.header-cart-count.show { display: inline; animation: pulse 0.3s ease; }

/* ── Search Bar ─────────────────────────────────────────────────────── */
.search-wrap {
  padding: 12px 16px; background: var(--accent); flex-shrink: 0;
}
.search-inner {
  background: rgba(255,255,255,0.1); border-radius: 10px;
  padding: 9px 14px; display: flex; align-items: center; gap: 8px;
}
.search-inner input {
  background: transparent; border: none; outline: none;
  flex: 1; color: #fff; font-size: 14px;
}
.search-inner input::placeholder { color: rgba(255,255,255,0.45); }

/* ── Category Pills ─────────────────────────────────────────────────── */
.cats-wrap {
  padding: 12px 16px 0; background: var(--surface); flex-shrink: 0;
}
.cats-inner {
  display: flex; gap: 8px; overflow-x: auto; padding-bottom: 12px;
  scrollbar-width: none;
}
.cats-inner::-webkit-scrollbar { display: none; }
.cat-pill {
  padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 500;
  white-space: nowrap; cursor: pointer; transition: all 0.2s;
  background: var(--bg); color: var(--muted); border: 1px solid var(--border);
}
.cat-pill.active {
  background: var(--accent); color: #fff; border-color: transparent;
}

/* ── Product Grid ───────────────────────────────────────────────────── */
.product-grid {
  flex: 1; overflow-y: auto; padding: 12px 16px 100px; background: var(--bg);
}
.grid-inner {
  display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
}
.product-card {
  background: var(--card); border-radius: var(--radius);
  border: 1px solid var(--border); overflow: hidden;
  box-shadow: var(--shadow); transition: box-shadow 0.2s;
}
.product-card.in-cart { box-shadow: 0 0 0 2px var(--accent2); }
.product-color-band { height: 6px; }
.product-body { padding: 12px 12px 10px; }
.offer-tag {
  display: inline-block; font-size: 10px; font-weight: 600;
  background: var(--gold-lt); color: var(--gold);
  padding: 2px 7px; border-radius: 20px; margin-bottom: 6px;
  letter-spacing: 0.06em;
}
.product-name { font-size: 13px; font-weight: 600; line-height: 1.3; margin-bottom: 3px; }
.product-cat  { font-size: 11px; color: var(--muted); margin-bottom: 8px; }
.product-foot { display: flex; align-items: center; justify-content: space-between; }
.product-price { font-family: var(--mono); font-weight: 600; font-size: 15px; color: var(--accent); }
.add-btn {
  background: var(--accent); color: #fff;
  border-radius: 8px; padding: 5px 10px; font-size: 13px; font-weight: 600;
  transition: transform 0.15s;
}
.add-btn:active { transform: scale(0.95); }
.qty-ctrl { display: flex; align-items: center; gap: 6px; }
.qty-btn {
  background: var(--bg); border: 1px solid var(--border);
  border-radius: 6px; width: 26px; height: 26px; font-size: 14px;
  display: flex; align-items: center; justify-content: center;
}
.qty-btn.plus { background: var(--accent); color: #fff; border-color: transparent; }
.qty-num { font-family: var(--mono); font-weight: 600; font-size: 13px; min-width: 16px; text-align: center; }

/* ── Toast ──────────────────────────────────────────────────────────── */
#toast {
  position: fixed; bottom: 90px; left: 50%; transform: translateX(-50%);
  background: var(--accent); color: #fff; padding: 10px 20px;
  border-radius: 30px; font-size: 13px; font-weight: 500; white-space: nowrap;
  box-shadow: var(--shadow-lg); z-index: 999; display: none;
}
#toast.show { display: block; animation: fadeIn 0.25s ease both; }

/* ── Empty State ────────────────────────────────────────────────────── */
.empty-state {
  display: flex; flex-direction: column; align-items: center;
  justify-content: center; height: 100%; color: var(--muted); gap: 12px;
  text-align: center;
}
.empty-icon { font-size: 60px; margin-bottom: 4px; }

/* ── Scanner ────────────────────────────────────────────────────────── */
.scanner-view {
  position: relative; background: var(--accent); height: 280px;
  overflow: hidden; flex-shrink: 0;
}
.scanner-corner {
  position: absolute; width: 22px; height: 22px;
}
.scanner-label {
  position: absolute; top: 16px; left: 0; right: 0;
  text-align: center; color: rgba(255,255,255,0.5);
  font-size: 11px; letter-spacing: 0.1em;
}
.scanline {
  position: absolute; left: 62px; right: 62px; height: 2px;
  background: rgba(200,150,60,0.85);
  box-shadow: 0 0 8px rgba(200,150,60,0.5);
  animation: scanline 1.6s ease-in-out infinite alternate;
  top: 35%;
}
.scanner-ghost {
  position: absolute; inset: 0; display: flex; align-items: center;
  justify-content: center; text-align: center;
  color: rgba(255,255,255,0.35); user-select: none;
}
.scanner-body { flex: 1; overflow-y: auto; padding: 20px; }
.scanner-box {
  background: var(--surface); border-radius: var(--radius);
  border: 1px solid var(--border); padding: 16px; margin-bottom: 16px;
}
.scanner-label-sm { font-size: 12px; color: var(--muted); margin-bottom: 8px; letter-spacing: 0.06em; }
.scanner-input-row { display: flex; gap: 8px; }
.scanner-input {
  flex: 1; padding: 10px 14px; border-radius: 10px;
  border: 1px solid var(--border); font-size: 14px;
  font-family: var(--mono); background: var(--bg); outline: none;
}
.scanner-search-btn {
  background: var(--accent); color: #fff;
  border-radius: 10px; padding: 0 18px; font-size: 13px; font-weight: 600;
}
.demo-btn {
  width: 100%; padding: 12px; border-radius: var(--radius);
  border: 1px dashed var(--border); font-size: 13px; color: var(--muted);
  margin-bottom: 16px;
}
.scan-error {
  background: #FDECEA; border: 1px solid #f5c6c6; border-radius: 10px;
  padding: 12px 16px; color: var(--danger); font-size: 14px; margin-bottom: 16px;
  display: none;
}
.scan-result {
  background: var(--surface); border-radius: var(--radius);
  border: 1px solid var(--border); padding: 18px;
  box-shadow: var(--shadow); display: none;
}
.scan-result-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
.scan-result-name { font-size: 16px; font-weight: 700; margin-bottom: 4px; }
.scan-result-sub  { font-size: 12px; color: var(--muted); }
.scan-result-price { font-family: var(--mono); font-size: 22px; font-weight: 700; color: var(--accent); }
.scan-barcode { font-size: 11px; font-family: var(--mono); color: var(--muted); margin-bottom: 16px; }
.scan-add-btn {
  width: 100%; padding: 13px; border-radius: 12px;
  background: var(--accent); color: #fff; font-size: 15px; font-weight: 600;
  transition: background 0.3s;
}
.scan-add-btn.added { background: var(--success); }

/* ── Cart ───────────────────────────────────────────────────────────── */
.cart-header {
  padding: 14px 20px; background: var(--surface);
  border-bottom: 1px solid var(--border); flex-shrink: 0;
}
.cart-title { font-size: 17px; font-weight: 700; }
.cart-subtitle { font-size: 12px; color: var(--muted); }
.cart-items { flex: 1; overflow-y: auto; padding: 12px 16px; }
.cart-item {
  display: flex; align-items: center; gap: 12px;
  background: var(--surface); border-radius: 12px;
  border: 1px solid var(--border); padding: 12px 14px; margin-bottom: 10px;
}
.cart-item-icon {
  width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px;
}
.cart-item-info { flex: 1; min-width: 0; }
.cart-item-name { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cart-item-each { font-size: 12px; color: var(--muted); }
.cart-item-ctrl { display: flex; align-items: center; gap: 8px; }
.cart-item-btn {
  background: var(--bg); border: 1px solid var(--border);
  border-radius: 7px; width: 28px; height: 28px; font-size: 14px;
  display: flex; align-items: center; justify-content: center;
}
.cart-item-btn.plus { background: var(--accent); color: #fff; border-color: transparent; }
.cart-item-qty { font-family: var(--mono); font-weight: 700; min-width: 18px; text-align: center; }
.cart-item-total { text-align: right; min-width: 56px; }
.cart-item-price { font-family: var(--mono); font-weight: 700; font-size: 14px; }
.cart-item-remove { color: var(--danger); font-size: 11px; margin-top: 2px; cursor: pointer; }
.cart-summary {
  background: var(--surface); border-top: 1px solid var(--border);
  padding: 16px 20px 8px; flex-shrink: 0;
}
.summary-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px; }
.summary-row.green { color: var(--success); }
.summary-row.muted { color: var(--muted); }
.summary-total {
  border-top: 1px solid var(--border); padding-top: 10px;
  display: flex; justify-content: space-between;
  font-size: 17px; font-weight: 700; margin-bottom: 14px;
}
.summary-total-amt { font-family: var(--mono); color: var(--accent); }
.checkout-btn {
  width: 100%; padding: 15px; border-radius: 14px;
  background: var(--accent); color: #fff; font-size: 15px; font-weight: 700;
  letter-spacing: 0.03em; transition: opacity 0.2s;
}
.checkout-btn:active { opacity: 0.85; }

/* ── Payment ────────────────────────────────────────────────────────── */
.pay-header {
  padding: 14px 20px; background: var(--surface);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 12px; flex-shrink: 0;
}
.pay-back { font-size: 20px; color: var(--muted); cursor: pointer; }
.pay-amount-box {
  text-align: center; padding: 24px 0 28px;
  background: var(--accent); border-radius: var(--radius);
  margin-bottom: 20px; color: #fff;
}
.pay-amount-label { font-size: 12px; opacity: 0.6; letter-spacing: 0.1em; margin-bottom: 6px; }
.pay-amount-val { font-family: var(--mono); font-size: 36px; font-weight: 700; letter-spacing: -0.02em; }
.pay-section-label { font-size: 12px; color: var(--muted); letter-spacing: 0.08em; margin-bottom: 10px; }
.pay-methods { display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; }
.pay-method-btn {
  display: flex; align-items: center; gap: 14px;
  background: var(--surface); color: var(--text);
  border: 1px solid var(--border); border-radius: 14px;
  padding: 14px 16px; text-align: left; transition: all 0.2s; width: 100%;
}
.pay-method-btn.selected {
  background: var(--accent); color: #fff;
  border: 2px solid var(--accent);
}
.pay-method-icon { font-size: 22px; width: 36px; text-align: center; opacity: 0.5; }
.pay-method-btn.selected .pay-method-icon { opacity: 1; }
.pay-method-name { font-size: 14px; font-weight: 600; }
.pay-method-desc { font-size: 12px; opacity: 0.6; margin-top: 1px; }
.pay-method-check { font-size: 18px; margin-left: auto; display: none; }
.pay-method-btn.selected .pay-method-check { display: block; }
.upi-input-box {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 14px; padding: 16px; margin-bottom: 20px;
  display: none;
}
.upi-input-box.show { display: block; animation: fadeUp 0.3s ease both; }
.upi-input {
  width: 100%; padding: 10px 14px; border-radius: 10px;
  border: 1px solid var(--border); font-size: 14px;
  background: var(--bg); outline: none;
}
.security-note {
  background: var(--bg); border-radius: 10px; padding: 10px 14px;
  font-size: 12px; color: var(--muted); display: flex; gap: 8px;
  align-items: center; margin-bottom: 8px;
}
.pay-footer {
  padding: 12px 20px 8px; border-top: 1px solid var(--border);
  background: var(--surface); flex-shrink: 0;
}
.pay-btn {
  width: 100%; padding: 15px; border-radius: 14px;
  background: var(--border); color: var(--muted);
  font-size: 15px; font-weight: 700; transition: all 0.2s;
  display: flex; align-items: center; justify-content: center; gap: 10px;
}
.pay-btn.ready { background: var(--accent); color: #fff; }

/* ── Confirmation ───────────────────────────────────────────────────── */
.confirm-banner {
  background: var(--accent); padding: 40px 20px 28px;
  text-align: center; color: #fff; flex-shrink: 0;
}
.confirm-check {
  width: 64px; height: 64px; border-radius: 50%;
  background: rgba(255,255,255,0.15); margin: 0 auto 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 30px; animation: pulse 0.4s ease;
}
.confirm-title { font-family: var(--serif); font-size: 24px; margin-bottom: 6px; }
.confirm-sub   { opacity: 0.7; font-size: 13px; }
.confirm-body  { padding: 0 16px 100px; overflow-y: auto; flex: 1; }
.confirm-order-row {
  background: var(--surface); border-radius: var(--radius);
  border: 1px solid var(--border); padding: 18px 20px;
  margin-top: 20px; margin-bottom: 14px;
  display: flex; justify-content: space-between; align-items: center;
}
.confirm-order-label { font-size: 11px; color: var(--muted); letter-spacing: 0.08em; }
.confirm-order-id { font-family: var(--mono); font-weight: 700; font-size: 18px; margin-top: 2px; }
.confirm-order-date { font-size: 13px; margin-top: 2px; }
.confirm-receipt {
  background: var(--surface); border-radius: var(--radius);
  border: 1px solid var(--border); overflow: hidden; margin-bottom: 14px;
}
.confirm-receipt-header {
  padding: 12px 20px; border-bottom: 1px solid var(--border);
  font-size: 12px; color: var(--muted); letter-spacing: 0.08em;
}
.confirm-item {
  display: flex; justify-content: space-between; padding: 10px 20px;
  border-bottom: 1px solid var(--border); font-size: 13px;
}
.confirm-item-amt { font-family: var(--mono); font-weight: 600; }
.confirm-row { display: flex; justify-content: space-between; padding: 8px 20px; font-size: 12px; }
.confirm-row.muted { color: var(--muted); }
.confirm-row.green { color: var(--success); }
.confirm-row .mono { font-family: var(--mono); }
.confirm-total {
  display: flex; justify-content: space-between; padding: 14px 20px;
  background: var(--accent); color: #fff; font-size: 15px; font-weight: 700;
}
.confirm-total .mono { font-family: var(--mono); }
.confirm-actions { display: flex; gap: 10px; margin-bottom: 14px; }
.confirm-action-btn {
  flex: 1; padding: 12px; border-radius: 12px;
  border: 1px solid var(--border); background: var(--surface);
  font-size: 13px; font-weight: 600; color: var(--muted);
}
.confirm-done-btn {
  width: 100%; padding: 15px; border-radius: 14px;
  background: var(--accent); color: #fff; font-size: 15px; font-weight: 700;
}

/* ── Orders ─────────────────────────────────────────────────────────── */
.orders-wrap { height: 100%; overflow-y: auto; padding: 16px; }
.orders-title { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
.orders-count { font-size: 12px; color: var(--muted); margin-bottom: 16px; }
.order-card {
  background: var(--surface); border-radius: var(--radius);
  border: 1px solid var(--border); padding: 16px 18px; margin-bottom: 12px;
}
.order-card-head { display: flex; justify-content: space-between; margin-bottom: 8px; }
.order-id   { font-family: var(--mono); font-weight: 700; font-size: 14px; }
.order-meta { font-size: 12px; color: var(--muted); margin-top: 2px; }
.order-amt  { font-family: var(--mono); font-weight: 700; color: var(--accent); }
.order-status { font-size: 11px; color: var(--success); margin-top: 2px; }
.order-foot { display: flex; gap: 8px; }
.order-method-tag {
  font-size: 11px; background: var(--bg); border: 1px solid var(--border);
  padding: 3px 8px; border-radius: 20px; color: var(--muted);
}
.order-view-btn { font-size: 11px; color: var(--accent2); font-weight: 600; cursor: pointer; }

/* ── Profile ────────────────────────────────────────────────────────── */
.profile-wrap { height: 100%; overflow-y: auto; }
.profile-hero { background: var(--accent); padding: 28px 20px 24px; color: #fff; }
.profile-avatar-row { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
.profile-avatar {
  width: 54px; height: 54px; border-radius: 50%;
  background: rgba(255,255,255,0.15);
  display: flex; align-items: center; justify-content: center; font-size: 22px;
}
.profile-name  { font-weight: 700; font-size: 17px; }
.profile-email { opacity: 0.65; font-size: 13px; margin-top: 2px; }
.profile-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.profile-stat {
  background: rgba(255,255,255,0.1); border-radius: 10px;
  padding: 10px 8px; text-align: center;
}
.profile-stat-val { font-family: var(--mono); font-weight: 700; font-size: 16px; }
.profile-stat-lbl { font-size: 10px; opacity: 0.65; margin-top: 2px; }
.loyalty-card {
  margin: 16px 16px 0;
  background: var(--gold-lt); border: 1px solid rgba(200,150,60,0.25);
  border-radius: var(--radius); padding: 14px 18px;
  display: flex; justify-content: space-between; align-items: center;
}
.loyalty-tier   { font-size: 11px; color: var(--gold); font-weight: 600; letter-spacing: 0.08em; }
.loyalty-points { font-size: 14px; font-weight: 700; margin-top: 3px; }
.loyalty-next   { font-size: 11px; color: var(--muted); text-align: right; }
.loyalty-bar-wrap { margin-top: 6px; height: 6px; width: 120px; background: var(--border); border-radius: 3px; overflow: hidden; }
.loyalty-bar    { height: 100%; width: 62%; background: var(--gold); border-radius: 3px; }
.profile-menu   { padding: 16px 16px 80px; }
.profile-menu-item {
  background: var(--surface); border-radius: 12px;
  border: 1px solid var(--border); padding: 14px 16px; margin-bottom: 10px;
  display: flex; align-items: center; gap: 12px; cursor: pointer;
}
.profile-menu-icon  { font-size: 18px; color: var(--accent); width: 24px; }
.profile-menu-label { font-size: 14px; font-weight: 500; flex: 1; }
.profile-menu-arrow { color: var(--muted); font-size: 16px; }
.signout-btn {
  width: 100%; padding: 14px; border-radius: 12px;
  border: 1px solid rgba(192,57,43,0.25);
  color: var(--danger); font-size: 14px; font-weight: 600;
  background: #FDECEA; margin-top: 4px;
}

/* ── Flow screens (no nav) ──────────────────────────────────────────── */
#flow-wrap {
  position: absolute; inset: 0; z-index: 200;
  background: var(--bg); display: none;
  flex-direction: column; overflow: hidden;
}
#flow-wrap.show { display: flex; }
.flow-screen { display: none; flex-direction: column; height: 100%; overflow: hidden; }
.flow-screen.active { display: flex; }

/* ── No-products message ────────────────────────────────────────────── */
.no-products {
  text-align: center; padding: 60px 20px; color: var(--muted);
}
.no-products-icon { font-size: 40px; margin-bottom: 12px; }
</style>
</head>
<body>
<div id="app">

  <!-- ── Main nav screens ── -->
  <div id="screen-wrap">

    <!-- HOME -->
    <div id="screen-home" class="screen active">
      <div class="app-header">
        <div>
          <div class="header-brand">QuickMart</div>
          <div class="header-title">Good morning ✦</div>
        </div>
        <button class="header-cart-btn" onclick="goScreen('cart')">
          Cart
          <span id="header-cart-count" class="header-cart-count">0</span>
        </button>
      </div>
      <div class="search-wrap">
        <div class="search-inner">
          <span style="color:#a8c5b5;font-size:14px;">⊕</span>
          <input id="search-input" type="text" placeholder="Search products, categories…" oninput="renderProducts()" />
        </div>
      </div>
      <div class="cats-wrap">
        <div class="cats-inner" id="cats-row"></div>
      </div>
      <div class="product-grid">
        <div class="grid-inner" id="product-grid"></div>
      </div>
    </div>

    <!-- SCANNER -->
    <div id="screen-scan" class="screen">
      <div class="scanner-view">
        <!-- corners -->
        <div class="scanner-corner" style="top:50px;left:60px;border-top:2px solid #fff;border-left:2px solid #fff;"></div>
        <div class="scanner-corner" style="top:50px;right:60px;border-top:2px solid #fff;border-right:2px solid #fff;"></div>
        <div class="scanner-corner" style="bottom:50px;left:60px;border-bottom:2px solid #fff;border-left:2px solid #fff;"></div>
        <div class="scanner-corner" style="bottom:50px;right:60px;border-bottom:2px solid #fff;border-right:2px solid #fff;"></div>
        <div class="scanline"></div>
        <div class="scanner-ghost">
          <div><div style="font-size:48px;margin-bottom:8px;">◉</div><div style="font-size:12px;letter-spacing:0.1em;">POINT AT BARCODE</div></div>
        </div>
        <div class="scanner-label">BARCODE SCANNER</div>
      </div>
      <div class="scanner-body">
        <div class="scanner-box">
          <div class="scanner-label-sm">ENTER BARCODE MANUALLY</div>
          <div class="scanner-input-row">
            <input id="barcode-input" class="scanner-input" type="text" placeholder="e.g. 8901234567890" onkeydown="if(event.key==='Enter')doScan()" />
            <button class="scanner-search-btn" onclick="doScan()">Search</button>
          </div>
        </div>
        <button class="demo-btn" onclick="demoScan()">✦ Simulate a random scan (demo)</button>
        <div id="scan-error" class="scan-error"></div>
        <div id="scan-result" class="scan-result">
          <div class="scan-result-head">
            <div>
              <div class="scan-result-name" id="sr-name"></div>
              <div class="scan-result-sub" id="sr-sub"></div>
            </div>
            <div class="scan-result-price" id="sr-price"></div>
          </div>
          <div id="sr-offer" style="display:none;font-size:12px;background:var(--gold-lt);color:var(--gold);padding:4px 10px;border-radius:20px;display:inline-block;margin-bottom:12px;"></div>
          <div class="scan-barcode" id="sr-barcode"></div>
          <button class="scan-add-btn" id="scan-add-btn" onclick="scanAddToCart()">Add to Cart</button>
        </div>
      </div>
    </div>

    <!-- CART -->
    <div id="screen-cart" class="screen">
      <div id="cart-empty" class="empty-state" style="display:none;">
        <div class="empty-icon">⊡</div>
        <div style="font-size:16px;font-weight:500;">Your cart is empty</div>
        <div style="font-size:13px;">Scan or browse to add items</div>
      </div>
      <div id="cart-content" style="display:flex;flex-direction:column;height:100%;overflow:hidden;">
        <div class="cart-header">
          <div class="cart-title">My Cart</div>
          <div class="cart-subtitle" id="cart-count-label">0 items</div>
        </div>
        <div class="cart-items" id="cart-items-list"></div>
        <div class="cart-summary">
          <div class="summary-row muted"><span>Subtotal</span><span class="mono" id="sum-subtotal"></span></div>
          <div class="summary-row green"><span>Discount</span><span class="mono" id="sum-discount"></span></div>
          <div class="summary-row muted"><span>Tax (5%)</span><span class="mono" id="sum-tax"></span></div>
          <div class="summary-total"><span>Total</span><span class="summary-total-amt" id="sum-total"></span></div>
          <button class="checkout-btn" onclick="goFlow('payment')">Proceed to Payment →</button>
        </div>
      </div>
    </div>

    <!-- ORDERS -->
    <div id="screen-orders" class="screen">
      <div class="orders-wrap">
        <div class="orders-title">Order History</div>
        <div class="orders-count" id="orders-count-label"></div>
        <div id="orders-list"></div>
      </div>
    </div>

    <!-- PROFILE -->
    <div id="screen-profile" class="screen">
      <div class="profile-wrap">
        <div class="profile-hero">
          <div class="profile-avatar-row">
            <div class="profile-avatar">⊙</div>
            <div>
              <div class="profile-name">Arjun Kumar</div>
              <div class="profile-email">arjun.kumar@email.com</div>
            </div>
          </div>
          <div class="profile-stats">
            <div class="profile-stat"><div class="profile-stat-val">24</div><div class="profile-stat-lbl">Total Orders</div></div>
            <div class="profile-stat"><div class="profile-stat-val">₹386</div><div class="profile-stat-lbl">Money Saved</div></div>
            <div class="profile-stat"><div class="profile-stat-val">1,240</div><div class="profile-stat-lbl">Points</div></div>
          </div>
        </div>
        <div class="loyalty-card">
          <div>
            <div class="loyalty-tier">LOYALTY · SILVER</div>
            <div class="loyalty-points">1,240 points</div>
          </div>
          <div>
            <div class="loyalty-next">Next: Gold at 2,000</div>
            <div class="loyalty-bar-wrap"><div class="loyalty-bar"></div></div>
          </div>
        </div>
        <div class="profile-menu">
          <?php
          $menuItems = [
            ['◈','Saved Payment Methods'],
            ['▣','Addresses'],
            ['◉','Notifications'],
            ['≡','Help &amp; Support'],
            ['◆','Privacy &amp; Security'],
          ];
          foreach ($menuItems as $item): ?>
          <div class="profile-menu-item">
            <span class="profile-menu-icon"><?= $item[0] ?></span>
            <span class="profile-menu-label"><?= $item[1] ?></span>
            <span class="profile-menu-arrow">›</span>
          </div>
          <?php endforeach; ?>
          <button class="signout-btn">Sign Out</button>
        </div>
      </div>
    </div>

  </div><!-- /screen-wrap -->

  <!-- ── Bottom Nav ── -->
  <nav id="nav-bar">
    <button class="nav-btn active" onclick="goScreen('home')" data-tab="home">
      <div class="nav-icon">⊞</div>Home
    </button>
    <button class="nav-btn" onclick="goScreen('scan')" data-tab="scan">
      <div class="nav-icon">⬡</div>Scan
    </button>
    <button class="nav-btn" onclick="goScreen('cart')" data-tab="cart">
      <div class="nav-icon">⊡<span id="nav-cart-badge" class="nav-badge">0</span></div>Cart
    </button>
    <button class="nav-btn" onclick="goScreen('orders')" data-tab="orders">
      <div class="nav-icon">≡</div>Orders
    </button>
    <button class="nav-btn" onclick="goScreen('profile')" data-tab="profile">
      <div class="nav-icon">⊙</div>Profile
    </button>
  </nav>

  <!-- ── Flow overlay (Payment + Confirmation) ── -->
  <div id="flow-wrap">
    <!-- PAYMENT -->
    <div id="flow-payment" class="flow-screen active">
      <div class="pay-header">
        <button class="pay-back" onclick="closeFlow()">←</button>
        <div>
          <div style="font-size:17px;font-weight:700;">Payment</div>
          <div style="font-size:12px;color:var(--muted);">Choose payment method</div>
        </div>
      </div>
      <div style="flex:1;overflow-y:auto;padding:20px;">
        <div class="pay-amount-box">
          <div class="pay-amount-label">AMOUNT TO PAY</div>
          <div class="pay-amount-val" id="pay-amount">₹0.00</div>
        </div>
        <div class="pay-section-label">SELECT METHOD</div>
        <div class="pay-methods" id="pay-methods-list"></div>
        <div class="upi-input-box" id="upi-box">
          <div style="font-size:12px;color:var(--muted);margin-bottom:8px;">ENTER UPI ID</div>
          <input class="upi-input" type="text" placeholder="yourname@upi" id="upi-id-input" />
        </div>
        <div class="security-note">
          <span style="font-size:14px;">◈</span> All transactions are encrypted and secured
        </div>
      </div>
      <div class="pay-footer">
        <button class="pay-btn" id="pay-btn" onclick="handlePay()">Select a payment method</button>
      </div>
    </div>

    <!-- CONFIRMATION -->
    <div id="flow-confirm" class="flow-screen">
      <div class="confirm-banner fade-in">
        <div class="confirm-check">✓</div>
        <div class="confirm-title">Payment Successful!</div>
        <div class="confirm-sub" id="confirm-method-label">via UPI</div>
      </div>
      <div class="confirm-body">
        <div class="confirm-order-row fade-up">
          <div>
            <div class="confirm-order-label">ORDER ID</div>
            <div class="confirm-order-id" id="confirm-order-id">#QM000000</div>
          </div>
          <div style="text-align:right;">
            <div class="confirm-order-label">DATE</div>
            <div class="confirm-order-date" id="confirm-date"></div>
          </div>
        </div>
        <div class="confirm-receipt fade-up" style="animation-delay:0.05s">
          <div class="confirm-receipt-header">ITEMS PURCHASED</div>
          <div id="confirm-items-list"></div>
          <div class="confirm-row muted"><span>Subtotal</span><span class="mono" id="cf-subtotal"></span></div>
          <div class="confirm-row green"><span>Discount</span><span class="mono" id="cf-discount"></span></div>
          <div class="confirm-row muted"><span>Tax (5%)</span><span class="mono" id="cf-tax"></span></div>
          <div class="confirm-total"><span>Total Paid</span><span class="mono" id="cf-total"></span></div>
        </div>
        <div class="confirm-actions fade-up" style="animation-delay:0.1s">
          <button class="confirm-action-btn">▤ Download PDF</button>
          <button class="confirm-action-btn">✉ Email Receipt</button>
        </div>
        <button class="confirm-done-btn fade-up" style="animation-delay:0.15s" onclick="confirmDone()">Continue Shopping</button>
      </div>
    </div>
  </div><!-- /flow-wrap -->

  <!-- Toast -->
  <div id="toast"></div>

</div><!-- /app -->

<script>
// ── Data ──────────────────────────────────────────────────────────────
const PRODUCTS = [
  { id:1,  name:"Basmati Rice 1kg",    price:89,  category:"Grocery",   barcode:"8901234567890", stock:42, offer:"5% off" },
  { id:2,  name:"Full Cream Milk 1L",  price:68,  category:"Dairy",     barcode:"8907654321098", stock:28, offer:null },
  { id:3,  name:"Whole Wheat Bread",   price:45,  category:"Bakery",    barcode:"8901122334455", stock:15, offer:"Buy 2 Get 1" },
  { id:4,  name:"Farm Fresh Eggs 12",  price:96,  category:"Dairy",     barcode:"8906677889900", stock:30, offer:null },
  { id:5,  name:"Sunflower Oil 1L",    price:148, category:"Grocery",   barcode:"8902233445566", stock:20, offer:"10% off" },
  { id:6,  name:"Tata Salt 1kg",       price:24,  category:"Grocery",   barcode:"8903344556677", stock:80, offer:null },
  { id:7,  name:"Amul Butter 500g",    price:260, category:"Dairy",     barcode:"8904455667788", stock:12, offer:null },
  { id:8,  name:"Maggi Noodles 70g",   price:14,  category:"Snacks",    barcode:"8905566778899", stock:60, offer:"3 for ₹40" },
  { id:9,  name:"Haldiram Namkeen",    price:55,  category:"Snacks",    barcode:"8900011223344", stock:35, offer:null },
  { id:10, name:"Tropicana Orange 1L", price:115, category:"Beverages", barcode:"8901111222333", stock:18, offer:"5% off" },
  { id:11, name:"Parle-G Biscuits",    price:20,  category:"Snacks",    barcode:"8902222333444", stock:100,offer:null },
  { id:12, name:"Dove Soap 75g",       price:44,  category:"Personal",  barcode:"8903333444555", stock:50, offer:null },
];

const CATEGORIES = ["All","Grocery","Dairy","Bakery","Snacks","Beverages","Personal"];

const PAYMENT_METHODS = [
  { id:"upi",    label:"UPI",             icon:"◈", desc:"Google Pay · PhonePe · Paytm" },
  { id:"card",   label:"Card",            icon:"▣", desc:"Credit & Debit cards" },
  { id:"wallet", label:"Wallet",          icon:"◉", desc:"Paytm · Amazon Pay" },
  { id:"cash",   label:"Pay at Counter",  icon:"◎", desc:"Cash / hand to cashier" },
];

// PHP-seeded order history
let orders = <?= $ordersJson ?>;

// ── State ─────────────────────────────────────────────────────────────
let cart          = [];
let activeCat     = "All";
let currentScreen = "home";
let scanResult    = null;
let selectedPayMethod = null;
let payLoading    = false;

// ── Helpers ───────────────────────────────────────────────────────────
const fmt = n => `₹${Number(n).toFixed(2)}`;

function calcTotals(c) {
  const subtotal = c.reduce((s,i) => s + i.price * i.qty, 0);
  const discount = c.reduce((s,i) => s + (i.offer && i.offer.includes('%') ? i.price * i.qty * 0.05 : 0), 0);
  const tax      = (subtotal - discount) * 0.05;
  const total    = subtotal - discount + tax;
  return { subtotal, discount, tax, total };
}

function cartCount() { return cart.reduce((s,i) => s + i.qty, 0); }
function getQty(id)  { return (cart.find(i => i.id === id) || {}).qty || 0; }

function hsl(id) { return `hsl(${(id * 47) % 360}, 40%, 70%)`; }
function hslText(id) { return `hsl(${(id * 47) % 360}, 50%, 45%)`; }

// ── Navigation ────────────────────────────────────────────────────────
function goScreen(name) {
  document.querySelectorAll('.screen').forEach(s => s.classList.remove('active'));
  document.getElementById('screen-' + name).classList.add('active');
  document.querySelectorAll('.nav-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.tab === name);
  });
  currentScreen = name;
  if (name === 'cart')   renderCart();
  if (name === 'orders') renderOrders();
}

function goFlow(name) {
  document.getElementById('flow-wrap').classList.add('show');
  document.querySelectorAll('.flow-screen').forEach(s => s.classList.remove('active'));
  document.getElementById('flow-' + name).classList.add('active');
  if (name === 'payment') renderPayment();
  if (name === 'confirm') renderConfirmation();
}

function closeFlow() {
  document.getElementById('flow-wrap').classList.remove('show');
  selectedPayMethod = null;
  payLoading = false;
}

// ── Toast ─────────────────────────────────────────────────────────────
let toastTimer;
function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = '✓ ' + msg + ' added';
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 1800);
}

// ── Cart operations ───────────────────────────────────────────────────
function addToCart(product) {
  const idx = cart.findIndex(i => i.id === product.id);
  if (idx >= 0) cart[idx].qty++;
  else cart.push({ ...product, qty: 1 });
  updateBadges();
}

function removeFromCart(id) {
  const idx = cart.findIndex(i => i.id === id);
  if (idx < 0) return;
  cart[idx].qty--;
  if (cart[idx].qty <= 0) cart.splice(idx, 1);
  updateBadges();
  if (currentScreen === 'cart') renderCart();
}

function deleteFromCart(id) {
  cart = cart.filter(i => i.id !== id);
  updateBadges();
  if (currentScreen === 'cart') renderCart();
}

function updateBadges() {
  const cnt = cartCount();
  const badge = document.getElementById('nav-cart-badge');
  const hdrBadge = document.getElementById('header-cart-count');
  badge.textContent = cnt;
  badge.classList.toggle('show', cnt > 0);
  hdrBadge.textContent = cnt;
  hdrBadge.classList.toggle('show', cnt > 0);
  // Re-render product grid to update in-cart state
  renderProducts();
}

// ── HOME: render products ─────────────────────────────────────────────
function renderCategories() {
  const row = document.getElementById('cats-row');
  row.innerHTML = CATEGORIES.map(cat =>
    `<button class="cat-pill ${cat === activeCat ? 'active' : ''}"
      onclick="activeCat='${cat}';renderCategories();renderProducts();">${cat}</button>`
  ).join('');
}

function renderProducts() {
  const search = document.getElementById('search-input').value.toLowerCase();
  const filtered = PRODUCTS.filter(p =>
    (activeCat === 'All' || p.category === activeCat) &&
    (p.name.toLowerCase().includes(search) || p.category.toLowerCase().includes(search))
  );
  const grid = document.getElementById('product-grid');
  if (!filtered.length) {
    grid.innerHTML = `<div class="no-products" style="grid-column:1/-1;">
      <div class="no-products-icon">◈</div>
      <div style="font-size:15px;">No products found</div>
    </div>`;
    return;
  }
  grid.innerHTML = filtered.map((p, i) => {
    const qty = getQty(p.id);
    return `
    <div class="product-card ${qty > 0 ? 'in-cart' : ''} fade-up" style="animation-delay:${i*0.04}s">
      <div class="product-color-band" style="background:${hsl(p.id)}"></div>
      <div class="product-body">
        ${p.offer ? `<div class="offer-tag">${p.offer}</div>` : ''}
        <div class="product-name">${p.name}</div>
        <div class="product-cat">${p.category}</div>
        <div class="product-foot">
          <span class="product-price">${fmt(p.price)}</span>
          ${qty === 0
            ? `<button class="add-btn" onclick="addToCart(PRODUCTS[${PRODUCTS.indexOf(p)}]);showToast('${p.name.replace(/'/g,"\\'")}');renderProducts()">+ Add</button>`
            : `<div class="qty-ctrl">
                <button class="qty-btn" onclick="removeFromCart(${p.id});renderProducts()">−</button>
                <span class="qty-num">${qty}</span>
                <button class="qty-btn plus" onclick="addToCart(PRODUCTS[${PRODUCTS.indexOf(p)}]);renderProducts()">+</button>
              </div>`
          }
        </div>
      </div>
    </div>`;
  }).join('');
}

// ── SCANNER ───────────────────────────────────────────────────────────
function doScan(code) {
  code = code || document.getElementById('barcode-input').value.trim();
  document.getElementById('scan-error').style.display = 'none';
  document.getElementById('scan-result').style.display = 'none';
  scanResult = null;
  const product = PRODUCTS.find(p => p.barcode === code);
  if (product) {
    scanResult = product;
    document.getElementById('sr-name').textContent    = product.name;
    document.getElementById('sr-sub').textContent     = `${product.category} · Stock: ${product.stock}`;
    document.getElementById('sr-price').textContent   = fmt(product.price);
    document.getElementById('sr-barcode').textContent = product.barcode;
    const offerEl = document.getElementById('sr-offer');
    if (product.offer) { offerEl.textContent = '◆ ' + product.offer; offerEl.style.display = 'inline-block'; }
    else { offerEl.style.display = 'none'; }
    const addBtn = document.getElementById('scan-add-btn');
    addBtn.textContent = 'Add to Cart';
    addBtn.classList.remove('added');
    addBtn.disabled = false;
    document.getElementById('scan-result').style.display = 'block';
    document.getElementById('scan-result').classList.add('fade-up');
  } else {
    const err = document.getElementById('scan-error');
    err.textContent = 'No product found for this barcode.';
    err.style.display = 'block';
    err.classList.add('fade-in');
  }
}

function demoScan() {
  const random = PRODUCTS[Math.floor(Math.random() * PRODUCTS.length)];
  document.getElementById('barcode-input').value = random.barcode;
  setTimeout(() => doScan(random.barcode), 100);
}

function scanAddToCart() {
  if (!scanResult) return;
  addToCart(scanResult);
  const btn = document.getElementById('scan-add-btn');
  btn.textContent = '✓ Added to cart!';
  btn.classList.add('added');
  btn.disabled = true;
  setTimeout(() => {
    document.getElementById('scan-result').style.display = 'none';
    document.getElementById('barcode-input').value = '';
    scanResult = null;
  }, 1500);
}

// ── CART ──────────────────────────────────────────────────────────────
function renderCart() {
  const empty   = document.getElementById('cart-empty');
  const content = document.getElementById('cart-content');
  if (!cart.length) {
    empty.style.display   = 'flex';
    content.style.display = 'none';
    return;
  }
  empty.style.display   = 'none';
  content.style.display = 'flex';

  document.getElementById('cart-count-label').textContent = cartCount() + ' items';
  const list = document.getElementById('cart-items-list');
  list.innerHTML = cart.map((item, i) => `
    <div class="cart-item fade-up" style="animation-delay:${i*0.04}s">
      <div class="cart-item-icon" style="background:${hsl(item.id)};color:${hslText(item.id)}">◈</div>
      <div class="cart-item-info">
        <div class="cart-item-name">${item.name}</div>
        <div class="cart-item-each">${fmt(item.price)} each</div>
      </div>
      <div class="cart-item-ctrl">
        <button class="cart-item-btn" onclick="removeFromCart(${item.id})">−</button>
        <span class="cart-item-qty">${item.qty}</span>
        <button class="cart-item-btn plus" onclick="addToCart(cart.find(i=>i.id===${item.id}));renderCart()">+</button>
      </div>
      <div class="cart-item-total">
        <div class="cart-item-price">${fmt(item.price * item.qty)}</div>
        <div class="cart-item-remove" onclick="deleteFromCart(${item.id})">Remove</div>
      </div>
    </div>
  `).join('');

  const { subtotal, discount, tax, total } = calcTotals(cart);
  document.getElementById('sum-subtotal').textContent = fmt(subtotal);
  document.getElementById('sum-discount').textContent = `−${fmt(discount)}`;
  document.getElementById('sum-tax').textContent      = fmt(tax);
  document.getElementById('sum-total').textContent    = fmt(total);
}

// ── PAYMENT ───────────────────────────────────────────────────────────
function renderPayment() {
  const { total } = calcTotals(cart);
  document.getElementById('pay-amount').textContent = fmt(total);
  selectedPayMethod = null;
  document.getElementById('upi-box').classList.remove('show');

  const list = document.getElementById('pay-methods-list');
  list.innerHTML = PAYMENT_METHODS.map(pm => `
    <button class="pay-method-btn" id="pm-${pm.id}" onclick="selectPayMethod('${pm.id}')">
      <div class="pay-method-icon">${pm.icon}</div>
      <div style="flex:1;">
        <div class="pay-method-name">${pm.label}</div>
        <div class="pay-method-desc">${pm.desc}</div>
      </div>
      <div class="pay-method-check">✓</div>
    </button>
  `).join('');

  updatePayBtn();
}

function selectPayMethod(id) {
  selectedPayMethod = id;
  document.querySelectorAll('.pay-method-btn').forEach(b => b.classList.remove('selected'));
  document.getElementById('pm-' + id).classList.add('selected');
  document.getElementById('upi-box').classList.toggle('show', id === 'upi');
  updatePayBtn();
}

function updatePayBtn() {
  const btn = document.getElementById('pay-btn');
  const { total } = calcTotals(cart);
  if (!selectedPayMethod) {
    btn.textContent = 'Select a payment method';
    btn.classList.remove('ready');
    btn.disabled = true;
  } else if (payLoading) {
    btn.innerHTML = '<span style="animation:pulse 0.6s infinite">◉</span> Processing…';
    btn.disabled = true;
  } else {
    btn.textContent = `Pay ${fmt(total)}`;
    btn.classList.add('ready');
    btn.disabled = false;
  }
}

function handlePay() {
  if (!selectedPayMethod || payLoading) return;
  payLoading = true;
  updatePayBtn();
  setTimeout(() => {
    payLoading = false;
    // Save order via PHP AJAX
    const { total } = calcTotals(cart);
    const totalItems = cartCount();
    const method = PAYMENT_METHODS.find(m => m.id === selectedPayMethod)?.label || selectedPayMethod;

    const fd = new FormData();
    fd.append('action', 'save_order');
    fd.append('total',  total.toFixed(2));
    fd.append('items',  totalItems);
    fd.append('method', method);

    fetch('', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          orders.unshift(data.order);
        }
      })
      .catch(() => {
        // Fallback: add locally
        orders.unshift({
          id: 'QM' + String(Date.now()).slice(-6),
          date: new Date().toLocaleDateString('en-IN', {day:'2-digit',month:'short',year:'numeric'}),
          total, items: totalItems, method, status: 'Completed'
        });
      })
      .finally(() => {
        goFlow('confirm');
      });
  }, 2200);
}

// ── CONFIRMATION ──────────────────────────────────────────────────────
function renderConfirmation() {
  const method = PAYMENT_METHODS.find(m => m.id === selectedPayMethod)?.label || selectedPayMethod;
  const orderId = orders[0]?.id || ('QM' + String(Date.now()).slice(-6));
  document.getElementById('confirm-method-label').textContent = 'via ' + method;
  document.getElementById('confirm-order-id').textContent = '#' + orderId;
  document.getElementById('confirm-date').textContent = new Date().toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });

  const { subtotal, discount, tax, total } = calcTotals(cart);
  document.getElementById('confirm-items-list').innerHTML = cart.map(item => `
    <div class="confirm-item">
      <span>${item.name} × ${item.qty}</span>
      <span class="confirm-item-amt">${fmt(item.price * item.qty)}</span>
    </div>
  `).join('');
  document.getElementById('cf-subtotal').textContent = fmt(subtotal);
  document.getElementById('cf-discount').textContent = `−${fmt(discount)}`;
  document.getElementById('cf-tax').textContent      = fmt(tax);
  document.getElementById('cf-total').textContent    = fmt(total);
}

function confirmDone() {
  cart = [];
  updateBadges();
  closeFlow();
  goScreen('home');
}

// ── ORDERS ────────────────────────────────────────────────────────────
function renderOrders() {
  document.getElementById('orders-count-label').textContent = orders.length + ' past orders';
  document.getElementById('orders-list').innerHTML = orders.map((o, i) => `
    <div class="order-card fade-up" style="animation-delay:${i*0.06}s">
      <div class="order-card-head">
        <div>
          <div class="order-id">#${o.id}</div>
          <div class="order-meta">${o.date} · ${o.items} items</div>
        </div>
        <div style="text-align:right;">
          <div class="order-amt">${fmt(o.total)}</div>
          <div class="order-status">✓ ${o.status}</div>
        </div>
      </div>
      <div class="order-foot">
        <span class="order-method-tag">${o.method}</span>
        <button class="order-view-btn">View receipt →</button>
      </div>
    </div>
  `).join('');
}

// ── Init ──────────────────────────────────────────────────────────────
renderCategories();
renderProducts();
</script>
</body>
</html>
