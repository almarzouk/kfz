<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION billing_documents_immutable_guard()
            RETURNS TRIGGER AS $$
            BEGIN
                IF OLD.status IS DISTINCT FROM 'draft' THEN
                    IF NEW.number IS DISTINCT FROM OLD.number
                        OR NEW.type IS DISTINCT FROM OLD.type
                        OR NEW.customer_id IS DISTINCT FROM OLD.customer_id
                        OR NEW.vehicle_id IS DISTINCT FROM OLD.vehicle_id
                        OR NEW.work_order_id IS DISTINCT FROM OLD.work_order_id
                        OR NEW.related_document_id IS DISTINCT FROM OLD.related_document_id
                        OR NEW.customer_snapshot::jsonb IS DISTINCT FROM OLD.customer_snapshot::jsonb
                        OR NEW.vehicle_snapshot::jsonb IS DISTINCT FROM OLD.vehicle_snapshot::jsonb
                        OR NEW.issue_date IS DISTINCT FROM OLD.issue_date
                        OR NEW.service_date IS DISTINCT FROM OLD.service_date
                        OR NEW.due_date IS DISTINCT FROM OLD.due_date
                        OR NEW.valid_until IS DISTINCT FROM OLD.valid_until
                        OR NEW.totals::jsonb IS DISTINCT FROM OLD.totals::jsonb
                        OR NEW.payment_terms::jsonb IS DISTINCT FROM OLD.payment_terms::jsonb
                        OR NEW.footer_text IS DISTINCT FROM OLD.footer_text
                        OR NEW.pdf_media_id IS DISTINCT FROM OLD.pdf_media_id
                        OR NEW.xml_media_id IS DISTINCT FROM OLD.xml_media_id
                        OR NEW.integrity_hash IS DISTINCT FROM OLD.integrity_hash
                        OR NEW.finalized_at IS DISTINCT FROM OLD.finalized_at
                        OR NEW.finalized_by IS DISTINCT FROM OLD.finalized_by
                    THEN
                        RAISE EXCEPTION 'billing_documents_immutable_violation';
                    END IF;
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
    }

    public function down(): void
    {
        // Forward-only fix; original trigger definition lives in 2026_07_16_350005.
    }
};
