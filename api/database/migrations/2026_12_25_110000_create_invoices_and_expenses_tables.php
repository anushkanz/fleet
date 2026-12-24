<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('supplier_id')->constrained('list_items');
            $table->string('invoice_number');
            $table->date('invoice_date');
            $table->unsignedInteger('total_cents');
            $table->foreignId('file_id')->constrained('stored_files');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('expense_date');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('category_id')->constrained('list_items');
            $table->foreignId('supplier_id')->constrained('list_items');
            $table->string('description');
            $table->unsignedInteger('amount_cents');
            $table->foreignId('invoice_id')->nullable()->constrained('invoices');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_total_positive CHECK (total_cents > 0)');
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_positive CHECK (amount_cents > 0)');
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fleet_invoice_lines_add_up() RETURNS trigger AS $$
DECLARE
    invoice_ids bigint[];
    invoice_id bigint;
    expected integer;
    actual integer;
    cancelled timestamptz;
BEGIN
    IF TG_TABLE_NAME = 'invoices' THEN
        invoice_ids := ARRAY[NEW.id];
    ELSIF TG_OP = 'INSERT' THEN
        invoice_ids := ARRAY[NEW.invoice_id];
    ELSIF TG_OP = 'DELETE' THEN
        invoice_ids := ARRAY[OLD.invoice_id];
    ELSE
        invoice_ids := ARRAY[NEW.invoice_id, OLD.invoice_id];
    END IF;

    FOREACH invoice_id IN ARRAY invoice_ids LOOP
        IF invoice_id IS NULL THEN
            CONTINUE;
        END IF;

        SELECT total_cents, cancelled_at INTO expected, cancelled FROM invoices WHERE id = invoice_id;
        IF cancelled IS NOT NULL THEN
            CONTINUE;
        END IF;

        SELECT COALESCE(SUM(amount_cents), 0) INTO actual
        FROM expenses
        WHERE invoice_id = invoice_id AND cancelled_at IS NULL;

        IF actual <> expected THEN
            RAISE EXCEPTION 'Invoice lines must add up to the total';
        END IF;
    END LOOP;

    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE CONSTRAINT TRIGGER invoices_total_matches_lines
AFTER INSERT OR UPDATE OF total_cents, cancelled_at ON invoices
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION fleet_invoice_lines_add_up();

CREATE CONSTRAINT TRIGGER expenses_match_invoice_total
AFTER INSERT OR UPDATE OF amount_cents, invoice_id, cancelled_at OR DELETE ON expenses
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION fleet_invoice_lines_add_up();
SQL);
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS expenses_match_invoice_total ON expenses');
            DB::unprepared('DROP TRIGGER IF EXISTS invoices_total_matches_lines ON invoices');
            DB::unprepared('DROP FUNCTION IF EXISTS fleet_invoice_lines_add_up()');
        }

        Schema::dropIfExists('expenses');
        Schema::dropIfExists('invoices');
    }
};
