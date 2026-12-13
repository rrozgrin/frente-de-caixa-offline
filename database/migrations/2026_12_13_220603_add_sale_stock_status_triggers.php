<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER sales_finalize_stock
AFTER UPDATE OF status ON sales
WHEN OLD.status = 'open' AND NEW.status = 'finalized'
BEGIN
    SELECT CASE WHEN NOT EXISTS (SELECT 1 FROM sale_items WHERE sale_id = NEW.id)
        OR EXISTS (
            SELECT 1 FROM sale_items i JOIN products p ON p.id = i.product_id
            WHERE i.sale_id = NEW.id AND (i.quantity <= 0 OR p.stock_quantity < i.quantity
                OR i.quantity <> COALESCE((SELECT SUM(a.quantity) FROM sale_item_allocations a WHERE a.sale_item_id = i.id), 0))
        ) THEN RAISE(ABORT, 'sale_stock_invalid') END;
    UPDATE products SET stock_quantity = stock_quantity - (
        SELECT quantity FROM sale_items WHERE sale_id = NEW.id AND product_id = products.id
    ) WHERE id IN (SELECT product_id FROM sale_items WHERE sale_id = NEW.id);
END
SQL);
        DB::unprepared(<<<'SQL'
CREATE TRIGGER sales_cancel_stock
AFTER UPDATE OF status ON sales
WHEN OLD.status = 'finalized' AND NEW.status = 'canceled'
BEGIN
    SELECT CASE WHEN EXISTS (
        SELECT 1 FROM sale_items i WHERE i.sale_id = NEW.id
        AND i.quantity <> COALESCE((SELECT SUM(a.quantity) FROM sale_item_allocations a WHERE a.sale_item_id = i.id), 0)
    ) THEN RAISE(ABORT, 'sale_stock_allocation_invalid') END;
    UPDATE products SET stock_quantity = stock_quantity + (
        SELECT quantity FROM sale_items WHERE sale_id = NEW.id AND product_id = products.id
    ) WHERE id IN (SELECT product_id FROM sale_items WHERE sale_id = NEW.id);
    UPDATE stock_entries SET remaining_quantity = remaining_quantity + (
        SELECT SUM(a.quantity) FROM sale_item_allocations a JOIN sale_items i ON i.id = a.sale_item_id
        WHERE i.sale_id = NEW.id AND a.stock_entry_id = stock_entries.id
    ) WHERE id IN (
        SELECT a.stock_entry_id FROM sale_item_allocations a JOIN sale_items i ON i.id = a.sale_item_id WHERE i.sale_id = NEW.id
    );
    UPDATE cash_sessions SET expected_cash_cents = expected_cash_cents - COALESCE((
        SELECT SUM(p.amount_cents) FROM sale_payments p JOIN payment_methods m ON m.id = p.payment_method_id
        WHERE p.sale_id = NEW.id AND m.code = 'cash'
    ), 0), updated_at = CURRENT_TIMESTAMP
    WHERE id = NEW.cash_session_id AND status = 'closed';
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS sales_cancel_stock');
        DB::unprepared('DROP TRIGGER IF EXISTS sales_finalize_stock');
    }
};
