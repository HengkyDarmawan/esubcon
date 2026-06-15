<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class InitialSchema extends Migration
{
    public function up()
    {
        $db = $this->db;

        $db->query(<<<'SQL_9c1538'
CREATE FUNCTION public.update_updated_at_column() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
            BEGIN
                NEW.updated_at = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$;
SQL_9c1538);

        $db->query(<<<'SQL_41b256'
CREATE TABLE public.boms (
    id integer NOT NULL,
    product_id integer NOT NULL,
    material_id integer NOT NULL,
    material_quantity numeric(10,2) DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_41b256);

        $db->query(<<<'SQL_fe2c45'
CREATE SEQUENCE public.boms_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_fe2c45);

        $db->query(<<<'SQL_569873'
ALTER SEQUENCE public.boms_id_seq OWNED BY public.boms.id;
SQL_569873);

        $db->query(<<<'SQL_bb241e'
CREATE TABLE public.checkups (
    id integer NOT NULL,
    date_fix date,
    date_use date,
    employee_id integer NOT NULL,
    machine_id integer NOT NULL,
    transaction_id integer NOT NULL,
    product_id integer NOT NULL,
    total_production integer DEFAULT 0 NOT NULL,
    total_ok1 integer DEFAULT 0 NOT NULL,
    total_ok2 integer DEFAULT 0 NOT NULL,
    total_ok3 integer DEFAULT 0 NOT NULL,
    total_ng1 integer DEFAULT 0 NOT NULL,
    total_ng2 integer DEFAULT 0 NOT NULL,
    total_ng3 integer DEFAULT 0 NOT NULL,
    confirm1_by integer,
    confirm2_by integer,
    confirm1_at timestamp without time zone,
    confirm2_at timestamp without time zone,
    confirm3_at timestamp without time zone,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    confirm3_by integer,
    status integer DEFAULT 1,
    note1 text,
    note2 text,
    note3 text,
    employee_id2 integer,
    employee_id3 integer,
    lot_produksi text,
    lot_compound text
);
SQL_bb241e);

        $db->query(<<<'SQL_35d717'
CREATE SEQUENCE public.checkups_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_35d717);

        $db->query(<<<'SQL_83d46f'
ALTER SEQUENCE public.checkups_id_seq OWNED BY public.checkups.id;
SQL_83d46f);

        $db->query(<<<'SQL_d40a9b'
CREATE TABLE public.delivery_material_details (
    id integer NOT NULL,
    delivery_material_id integer NOT NULL,
    material_id integer NOT NULL,
    qty numeric(10,2) NOT NULL,
    qty_received numeric(10,2) DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    price integer,
    price_service integer
);
SQL_d40a9b);

        $db->query(<<<'SQL_53c0b0'
CREATE SEQUENCE public.delivery_material_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_53c0b0);

        $db->query(<<<'SQL_2a8213'
ALTER SEQUENCE public.delivery_material_details_id_seq OWNED BY public.delivery_material_details.id;
SQL_2a8213);

        $db->query(<<<'SQL_4d89b8'
CREATE TABLE public.delivery_materials (
    id integer NOT NULL,
    date date NOT NULL,
    transaction_id integer NOT NULL,
    code character varying(100) NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_4d89b8);

        $db->query(<<<'SQL_4b6018'
CREATE SEQUENCE public.delivery_materials_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_4b6018);

        $db->query(<<<'SQL_1b4c33'
ALTER SEQUENCE public.delivery_materials_id_seq OWNED BY public.delivery_materials.id;
SQL_1b4c33);

        $db->query(<<<'SQL_01eb4e'
CREATE TABLE public.delivery_product_details (
    id integer NOT NULL,
    delivery_product_id integer NOT NULL,
    product_id integer NOT NULL,
    qty numeric(10,2) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    qty_received numeric(10,2) DEFAULT 0 NOT NULL,
    price integer,
    price_service integer
);
SQL_01eb4e);

        $db->query(<<<'SQL_802c8e'
CREATE SEQUENCE public.delivery_product_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_802c8e);

        $db->query(<<<'SQL_53d752'
ALTER SEQUENCE public.delivery_product_details_id_seq OWNED BY public.delivery_product_details.id;
SQL_53d752);

        $db->query(<<<'SQL_92ff76'
CREATE TABLE public.delivery_products (
    id integer NOT NULL,
    date date NOT NULL,
    transaction_id integer NOT NULL,
    code character varying(100) NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT check_status CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'confirm'::character varying])::text[])))
);
SQL_92ff76);

        $db->query(<<<'SQL_067947'
CREATE SEQUENCE public.delivery_products_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_067947);

        $db->query(<<<'SQL_e26bce'
ALTER SEQUENCE public.delivery_products_id_seq OWNED BY public.delivery_products.id;
SQL_e26bce);

        $db->query(<<<'SQL_d2e19d'
CREATE TABLE public.employees (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    "position" character varying(255) NOT NULL,
    notes text,
    created_by integer NOT NULL,
    updated_by integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_d2e19d);

        $db->query(<<<'SQL_cc7726'
CREATE SEQUENCE public.employees_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_cc7726);

        $db->query(<<<'SQL_4b6ce7'
ALTER SEQUENCE public.employees_id_seq OWNED BY public.employees.id;
SQL_4b6ce7);

        $db->query(<<<'SQL_440cf4'
CREATE TABLE public.finish_goods (
    id integer NOT NULL,
    product_id integer NOT NULL,
    quantity integer DEFAULT 0 NOT NULL,
    subcon_id integer,
    created_at timestamp without time zone
);
SQL_440cf4);

        $db->query(<<<'SQL_41b6bf'
CREATE SEQUENCE public.finish_goods_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_41b6bf);

        $db->query(<<<'SQL_529213'
ALTER SEQUENCE public.finish_goods_id_seq OWNED BY public.finish_goods.id;
SQL_529213);

        $db->query(<<<'SQL_f5cbbb'
CREATE TABLE public.log_histories (
    id integer NOT NULL,
    user_id integer NOT NULL,
    action character varying(50) NOT NULL,
    "table" character varying(50) NOT NULL,
    created_at timestamp without time zone DEFAULT '2025-08-29 22:55:42.309934'::timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_f5cbbb);

        $db->query(<<<'SQL_c18ff5'
CREATE SEQUENCE public.log_histories_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_c18ff5);

        $db->query(<<<'SQL_adc9af'
ALTER SEQUENCE public.log_histories_id_seq OWNED BY public.log_histories.id;
SQL_adc9af);

        $db->query(<<<'SQL_42d946'
CREATE TABLE public.login_attempts (
    id integer NOT NULL,
    ip_address character varying(45) NOT NULL,
    email character varying(50) NOT NULL,
    attempts integer DEFAULT 0 NOT NULL,
    last_attempt_at timestamp without time zone
);
SQL_42d946);

        $db->query(<<<'SQL_3a7bae'
CREATE SEQUENCE public.login_attempts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_3a7bae);

        $db->query(<<<'SQL_a28162'
ALTER SEQUENCE public.login_attempts_id_seq OWNED BY public.login_attempts.id;
SQL_a28162);

        $db->query(<<<'SQL_5c595d'
CREATE TABLE public.machines (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    notes text,
    created_by integer NOT NULL,
    updated_by integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    capacity integer
);
SQL_5c595d);

        $db->query(<<<'SQL_2ecc3b'
CREATE SEQUENCE public.machines_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_2ecc3b);

        $db->query(<<<'SQL_27e5fc'
ALTER SEQUENCE public.machines_id_seq OWNED BY public.machines.id;
SQL_27e5fc);

        $db->query(<<<'SQL_cc5674'
CREATE TABLE public.main_bom_details (
    id integer NOT NULL,
    main_bom_id integer NOT NULL,
    main_product_id integer NOT NULL,
    name character varying(100) NOT NULL,
    quantity numeric,
    unit_id integer NOT NULL,
    price character varying(100),
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    status character varying(100)
);
SQL_cc5674);

        $db->query(<<<'SQL_c97083'
CREATE SEQUENCE public.main_bom_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_c97083);

        $db->query(<<<'SQL_1296dd'
ALTER SEQUENCE public.main_bom_details_id_seq OWNED BY public.main_bom_details.id;
SQL_1296dd);

        $db->query(<<<'SQL_4962fe'
CREATE TABLE public.main_boms (
    id integer NOT NULL,
    main_product_id integer NOT NULL,
    code character varying(100) NOT NULL,
    date date,
    subcon_id integer NOT NULL,
    price integer,
    note text,
    expired_date date,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    status character varying(20)
);
SQL_4962fe);

        $db->query(<<<'SQL_5c5a07'
CREATE SEQUENCE public.main_boms_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_5c5a07);

        $db->query(<<<'SQL_693357'
ALTER SEQUENCE public.main_boms_id_seq OWNED BY public.main_boms.id;
SQL_693357);

        $db->query(<<<'SQL_c83ae4'
CREATE TABLE public.main_pricelist_details (
    id integer NOT NULL,
    main_pricelist_id integer,
    main_product_id integer,
    compound_price character varying(100),
    berat_bahan integer DEFAULT 0 NOT NULL,
    harga_material integer DEFAULT 0 NOT NULL,
    harga_proses integer DEFAULT 0 NOT NULL,
    harga_check integer DEFAULT 0 NOT NULL,
    harga_pack integer DEFAULT 0 NOT NULL,
    harga_reject integer DEFAULT 0 NOT NULL,
    harga_oh_cost integer DEFAULT 0 NOT NULL,
    total_price integer DEFAULT 0 NOT NULL,
    grand_total_price integer DEFAULT 0 NOT NULL,
    status integer DEFAULT 1 NOT NULL,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_c83ae4);

        $db->query(<<<'SQL_bd99db'
CREATE SEQUENCE public.main_pricelist_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_bd99db);

        $db->query(<<<'SQL_6fc604'
ALTER SEQUENCE public.main_pricelist_details_id_seq OWNED BY public.main_pricelist_details.id;
SQL_6fc604);

        $db->query(<<<'SQL_e7c234'
CREATE TABLE public.main_pricelist_service_details (
    id integer NOT NULL,
    main_pricelist_id integer,
    main_product_id integer,
    cutting integer,
    packing integer,
    finishing integer,
    checking integer,
    status integer DEFAULT 1 NOT NULL,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_e7c234);

        $db->query(<<<'SQL_5c5bb8'
CREATE SEQUENCE public.main_pricelist_service_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_5c5bb8);

        $db->query(<<<'SQL_f57781'
ALTER SEQUENCE public.main_pricelist_service_details_id_seq OWNED BY public.main_pricelist_service_details.id;
SQL_f57781);

        $db->query(<<<'SQL_7a560f'
CREATE TABLE public.main_pricelist_services (
    id integer NOT NULL,
    number character varying(255),
    subcon_id integer,
    start_date date,
    end_date date,
    status integer DEFAULT 1 NOT NULL,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_7a560f);

        $db->query(<<<'SQL_00a99b'
CREATE SEQUENCE public.main_pricelist_services_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_00a99b);

        $db->query(<<<'SQL_99d585'
ALTER SEQUENCE public.main_pricelist_services_id_seq OWNED BY public.main_pricelist_services.id;
SQL_99d585);

        $db->query(<<<'SQL_2a41bd'
CREATE TABLE public.main_pricelists (
    id integer NOT NULL,
    number character varying(255),
    subcon_id integer,
    start_date date,
    end_date date,
    status integer DEFAULT 1 NOT NULL,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    main_product_id integer
);
SQL_2a41bd);

        $db->query(<<<'SQL_b26c04'
CREATE SEQUENCE public.main_pricelists_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_b26c04);

        $db->query(<<<'SQL_0f65c5'
ALTER SEQUENCE public.main_pricelists_id_seq OWNED BY public.main_pricelists.id;
SQL_0f65c5);

        $db->query(<<<'SQL_7cd3b4'
CREATE TABLE public.main_product_details (
    id integer NOT NULL,
    main_product_id integer,
    subcon_id integer,
    quantity numeric,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    qty_temporary integer DEFAULT 0
);
SQL_7cd3b4);

        $db->query(<<<'SQL_973497'
CREATE SEQUENCE public.main_product_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_973497);

        $db->query(<<<'SQL_cdcb93'
ALTER SEQUENCE public.main_product_details_id_seq OWNED BY public.main_product_details.id;
SQL_cdcb93);

        $db->query(<<<'SQL_f10239'
CREATE TABLE public.main_products (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(100) NOT NULL,
    category character varying(100) NOT NULL,
    unit_id integer,
    quantity numeric,
    status character varying(20) NOT NULL,
    note text,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_f10239);

        $db->query(<<<'SQL_6bfe58'
CREATE SEQUENCE public.main_products_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_6bfe58);

        $db->query(<<<'SQL_b45f68'
ALTER SEQUENCE public.main_products_id_seq OWNED BY public.main_products.id;
SQL_b45f68);

        $db->query(<<<'SQL_5c5534'
CREATE TABLE public.master_checkups (
    id integer NOT NULL,
    name character varying(100) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_5c5534);

        $db->query(<<<'SQL_20c96a'
CREATE SEQUENCE public.master_checkups_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_20c96a);

        $db->query(<<<'SQL_08643c'
ALTER SEQUENCE public.master_checkups_id_seq OWNED BY public.master_checkups.id;
SQL_08643c);

        $db->query(<<<'SQL_27990f'
CREATE TABLE public.material_order_details (
    id integer NOT NULL,
    material_order_id integer NOT NULL,
    quantity_needed numeric(15,2) DEFAULT 0 NOT NULL,
    quantity_ordered numeric(15,2) DEFAULT 0 NOT NULL,
    quantity_received numeric(15,2) DEFAULT 0 NOT NULL,
    unit_price integer DEFAULT 0 NOT NULL,
    total_price integer DEFAULT 0 NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    notes text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    quantity_ordered2 numeric(12,2) DEFAULT 0,
    unit1 character varying(150),
    unit2 character varying(150),
    notes_received text,
    quantity_available numeric(15,2) DEFAULT 0,
    material_id integer,
    product_id integer,
    CONSTRAINT chk_material_order_details_status CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'ordered'::character varying, 'partial'::character varying, 'completed'::character varying, 'cancelled'::character varying])::text[])))
);
SQL_27990f);

        $db->query(<<<'SQL_37883e'
CREATE SEQUENCE public.material_order_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_37883e);

        $db->query(<<<'SQL_dae0a1'
ALTER SEQUENCE public.material_order_details_id_seq OWNED BY public.material_order_details.id;
SQL_dae0a1);

        $db->query(<<<'SQL_ecd4a6'
CREATE TABLE public.material_orders (
    id integer NOT NULL,
    order_number character varying(50) NOT NULL,
    purchase_order_id integer NOT NULL,
    supplier_name character varying(255),
    supplier_contact text,
    order_date date NOT NULL,
    expected_delivery date,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    total_amount numeric(15,2) DEFAULT 0 NOT NULL,
    notes text,
    created_by integer,
    approved_by integer,
    approved_at timestamp without time zone,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_material_orders_status CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'ordered'::character varying, 'delivered'::character varying, 'cancelled'::character varying])::text[])))
);
SQL_ecd4a6);

        $db->query(<<<'SQL_c5e781'
CREATE SEQUENCE public.material_orders_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_c5e781);

        $db->query(<<<'SQL_14bcf7'
ALTER SEQUENCE public.material_orders_id_seq OWNED BY public.material_orders.id;
SQL_14bcf7);

        $db->query(<<<'SQL_c3cf6b'
CREATE TABLE public.material_receipt_details (
    id integer NOT NULL,
    material_receipt_id integer NOT NULL,
    material_order_detail_id integer NOT NULL,
    quantity_received numeric(10,2) DEFAULT 0 NOT NULL,
    quality_status character varying(20) DEFAULT 'good'::character varying NOT NULL,
    notes text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_material_receipt_details_quality_status CHECK (((quality_status)::text = ANY ((ARRAY['good'::character varying, 'damaged'::character varying, 'rejected'::character varying])::text[])))
);
SQL_c3cf6b);

        $db->query(<<<'SQL_d214f2'
CREATE SEQUENCE public.material_receipt_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_d214f2);

        $db->query(<<<'SQL_0c3326'
ALTER SEQUENCE public.material_receipt_details_id_seq OWNED BY public.material_receipt_details.id;
SQL_0c3326);

        $db->query(<<<'SQL_f32bb2'
CREATE TABLE public.material_receipts (
    id integer NOT NULL,
    receipt_number character varying(50) NOT NULL,
    material_order_id integer NOT NULL,
    receipt_date date NOT NULL,
    received_by integer,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    notes text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_material_receipts_status CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'partial'::character varying, 'completed'::character varying])::text[])))
);
SQL_f32bb2);

        $db->query(<<<'SQL_517313'
CREATE SEQUENCE public.material_receipts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_517313);

        $db->query(<<<'SQL_6e0ae0'
ALTER SEQUENCE public.material_receipts_id_seq OWNED BY public.material_receipts.id;
SQL_6e0ae0);

        $db->query(<<<'SQL_df5032'
CREATE TABLE public.material_transactions (
    id integer NOT NULL,
    transaction_id integer NOT NULL,
    material_id integer NOT NULL,
    quantity numeric(12,2) DEFAULT 0 NOT NULL,
    bom_quantity numeric(10,2) DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    price numeric(12,2) DEFAULT 0,
    price2 numeric(12,2) DEFAULT 0
);
SQL_df5032);

        $db->query(<<<'SQL_e95799'
CREATE SEQUENCE public.material_transactions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_e95799);

        $db->query(<<<'SQL_ff5ab2'
ALTER SEQUENCE public.material_transactions_id_seq OWNED BY public.material_transactions.id;
SQL_ff5ab2);

        $db->query(<<<'SQL_0d19d2'
CREATE TABLE public.materials (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    quantity numeric(15,2) DEFAULT 0,
    unit_id integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    subcon_id integer,
    qty_temporary integer
);
SQL_0d19d2);

        $db->query(<<<'SQL_91f07f'
CREATE SEQUENCE public.materials_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_91f07f);

        $db->query(<<<'SQL_68d632'
ALTER SEQUENCE public.materials_id_seq OWNED BY public.materials.id;
SQL_68d632);

        $db->query(<<<'SQL_330975'
CREATE TABLE public.menu_categories (
    id integer NOT NULL,
    name character varying(255) NOT NULL,
    "order" integer DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_330975);

        $db->query(<<<'SQL_ef26a6'
CREATE SEQUENCE public.menu_categories_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_ef26a6);

        $db->query(<<<'SQL_569099'
ALTER SEQUENCE public.menu_categories_id_seq OWNED BY public.menu_categories.id;
SQL_569099);

        $db->query(<<<'SQL_bc2884'
CREATE TABLE public.menu_category_details (
    id integer NOT NULL,
    menu_category_id integer NOT NULL,
    menu_id integer NOT NULL,
    "order" integer DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_bc2884);

        $db->query(<<<'SQL_ab28c8'
CREATE SEQUENCE public.menu_category_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_ab28c8);

        $db->query(<<<'SQL_a276d5'
ALTER SEQUENCE public.menu_category_details_id_seq OWNED BY public.menu_category_details.id;
SQL_a276d5);

        $db->query(<<<'SQL_689cd0'
CREATE TABLE public.menus (
    id integer NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(100) NOT NULL,
    route character varying(255) NOT NULL,
    icon character varying(50) NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_689cd0);

        $db->query(<<<'SQL_ee27af'
CREATE SEQUENCE public.menus_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_ee27af);

        $db->query(<<<'SQL_6afddf'
ALTER SEQUENCE public.menus_id_seq OWNED BY public.menus.id;
SQL_6afddf);

        $db->query(<<<'SQL_4a006a'
CREATE TABLE public.migrations (
    id bigint NOT NULL,
    version character varying(255) NOT NULL,
    class character varying(255) NOT NULL,
    "group" character varying(255) NOT NULL,
    namespace character varying(255) NOT NULL,
    "time" integer NOT NULL,
    batch integer NOT NULL
);
SQL_4a006a);

        $db->query(<<<'SQL_fba7bd'
CREATE SEQUENCE public.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_fba7bd);

        $db->query(<<<'SQL_a03dea'
ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;
SQL_a03dea);

        $db->query(<<<'SQL_23c65b'
CREATE TABLE public.ng_checkups (
    id integer NOT NULL,
    checkup_id integer NOT NULL,
    master_checkup_id integer NOT NULL,
    note character varying(100) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_23c65b);

        $db->query(<<<'SQL_1234e0'
CREATE SEQUENCE public.ng_checkups_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_1234e0);

        $db->query(<<<'SQL_3f9a44'
ALTER SEQUENCE public.ng_checkups_id_seq OWNED BY public.ng_checkups.id;
SQL_3f9a44);

        $db->query(<<<'SQL_90a08d'
CREATE TABLE public.permissions (
    id integer NOT NULL,
    menu_id integer NOT NULL,
    name character varying(20) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_90a08d);

        $db->query(<<<'SQL_6e71c7'
CREATE SEQUENCE public.permissions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_6e71c7);

        $db->query(<<<'SQL_f42cbe'
ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;
SQL_f42cbe);

        $db->query(<<<'SQL_74cafa'
CREATE TABLE public.pricelists (
    id integer NOT NULL,
    price numeric(12,2) NOT NULL,
    start_date date NOT NULL,
    end_date date,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    berat_bahan_pcs numeric(15,2) DEFAULT 0,
    harga_material_pcs_incld_waste_5 numeric(15,2) DEFAULT 0,
    harga_proses_pcs numeric(15,2) DEFAULT 0,
    harga_check numeric(15,2) DEFAULT 0,
    harga_pack numeric(15,2) DEFAULT 0,
    harga_reject numeric(15,2) DEFAULT 0,
    oh_cost numeric(15,2) DEFAULT 0,
    total_price_per_pcs numeric(15,2) DEFAULT 0,
    grand_total_price_per_pcs numeric(15,2) DEFAULT 0,
    code_compd character varying(255) DEFAULT 'null'::character varying,
    code character varying(150),
    subcon_id integer,
    created_by integer,
    updated_by integer,
    product_id integer,
    material_id integer,
    service_id integer
);
SQL_74cafa);

        $db->query(<<<'SQL_3823c7'
CREATE SEQUENCE public.pricelists_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_3823c7);

        $db->query(<<<'SQL_2e910e'
ALTER SEQUENCE public.pricelists_id_seq OWNED BY public.pricelists.id;
SQL_2e910e);

        $db->query(<<<'SQL_4a0dd8'
CREATE TABLE public.product_transactions (
    id integer NOT NULL,
    transaction_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,2) DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    price numeric(12,2) DEFAULT 0
);
SQL_4a0dd8);

        $db->query(<<<'SQL_284278'
CREATE SEQUENCE public.product_transactions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_284278);

        $db->query(<<<'SQL_a049ea'
ALTER SEQUENCE public.product_transactions_id_seq OWNED BY public.product_transactions.id;
SQL_a049ea);

        $db->query(<<<'SQL_2a474b'
CREATE TABLE public.products (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    unit_id integer NOT NULL,
    parent_id integer,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    quantity numeric(15,2) DEFAULT 0,
    subcon_id integer,
    price numeric(15,2),
    created_by integer,
    updated_by integer,
    qty_temporary integer,
    service_id integer
);
SQL_2a474b);

        $db->query(<<<'SQL_b1b90a'
CREATE SEQUENCE public.products_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_b1b90a);

        $db->query(<<<'SQL_159ac1'
ALTER SEQUENCE public.products_id_seq OWNED BY public.products.id;
SQL_159ac1);

        $db->query(<<<'SQL_c8214a'
CREATE TABLE public.purchase_order_details (
    id integer NOT NULL,
    purchase_order_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity numeric(12,2) NOT NULL,
    delivery_schedule date,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_c8214a);

        $db->query(<<<'SQL_b05306'
CREATE SEQUENCE public.purchase_order_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_b05306);

        $db->query(<<<'SQL_9614bb'
ALTER SEQUENCE public.purchase_order_details_id_seq OWNED BY public.purchase_order_details.id;
SQL_9614bb);

        $db->query(<<<'SQL_0fb581'
CREATE TABLE public.purchase_orders (
    id integer NOT NULL,
    po_number character varying(50) NOT NULL,
    pr_number character varying(50),
    po_date date NOT NULL,
    delivery_date date,
    delivery_address text,
    payment_terms character varying(100),
    subtotal numeric(15,2) DEFAULT 0 NOT NULL,
    tax_amount numeric(15,2) DEFAULT 0 NOT NULL,
    tax_percentage numeric(5,2) DEFAULT 11 NOT NULL,
    total_amount numeric(15,2) DEFAULT 0 NOT NULL,
    currency character varying(3) DEFAULT 'IDR'::character varying NOT NULL,
    status character varying(40) DEFAULT 'draft'::character varying NOT NULL,
    buyer_name character varying(100),
    buyer_detail character varying(100),
    is_draft boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_0fb581);

        $db->query(<<<'SQL_8c898b'
CREATE SEQUENCE public.purchase_orders_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_8c898b);

        $db->query(<<<'SQL_08d5aa'
ALTER SEQUENCE public.purchase_orders_id_seq OWNED BY public.purchase_orders.id;
SQL_08d5aa);

        $db->query(<<<'SQL_99df67'
CREATE TABLE public.retur_details (
    id integer NOT NULL,
    retur_id integer NOT NULL,
    product_id integer,
    material_id integer,
    qty numeric(15,2) DEFAULT 0 NOT NULL,
    reason text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    unit_id integer
);
SQL_99df67);

        $db->query(<<<'SQL_8a44ea'
CREATE SEQUENCE public.retur_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_8a44ea);

        $db->query(<<<'SQL_abed46'
ALTER SEQUENCE public.retur_details_id_seq OWNED BY public.retur_details.id;
SQL_abed46);

        $db->query(<<<'SQL_1201de'
CREATE TABLE public.returs (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    date date NOT NULL,
    transaction_id integer,
    delivery_product_id integer,
    retur_type character varying(50) NOT NULL,
    status character varying(50) DEFAULT 'pending'::character varying NOT NULL,
    notes text,
    created_by integer,
    approved_by integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    deleted_at timestamp without time zone
);
SQL_1201de);

        $db->query(<<<'SQL_eb3b89'
CREATE SEQUENCE public.returs_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_eb3b89);

        $db->query(<<<'SQL_70b4f1'
ALTER SEQUENCE public.returs_id_seq OWNED BY public.returs.id;
SQL_70b4f1);

        $db->query(<<<'SQL_9b964d'
CREATE TABLE public.role_permissions (
    id integer NOT NULL,
    role_id integer NOT NULL,
    permission_id integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_9b964d);

        $db->query(<<<'SQL_8c67e0'
CREATE SEQUENCE public.role_permissions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_8c67e0);

        $db->query(<<<'SQL_de08ec'
ALTER SEQUENCE public.role_permissions_id_seq OWNED BY public.role_permissions.id;
SQL_de08ec);

        $db->query(<<<'SQL_1fd723'
CREATE TABLE public.roles (
    id integer NOT NULL,
    name character varying(50) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_1fd723);

        $db->query(<<<'SQL_428286'
CREATE SEQUENCE public.roles_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_428286);

        $db->query(<<<'SQL_440a39'
ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;
SQL_440a39);

        $db->query(<<<'SQL_9eedd8'
CREATE TABLE public.second_products (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    unit_id integer NOT NULL,
    subcon_id integer NOT NULL,
    quantity numeric(15,2) DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    main integer DEFAULT 0 NOT NULL
);
SQL_9eedd8);

        $db->query(<<<'SQL_abafc6'
CREATE SEQUENCE public.second_products_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_abafc6);

        $db->query(<<<'SQL_b61b60'
ALTER SEQUENCE public.second_products_id_seq OWNED BY public.second_products.id;
SQL_b61b60);

        $db->query(<<<'SQL_fcfe41'
CREATE TABLE public.services (
    id integer NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    subcon_id integer,
    created_by integer,
    updated_by integer,
    code character varying(150)
);
SQL_fcfe41);

        $db->query(<<<'SQL_834b37'
CREATE SEQUENCE public.services_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_834b37);

        $db->query(<<<'SQL_df11cb'
ALTER SEQUENCE public.services_id_seq OWNED BY public.services.id;
SQL_df11cb);

        $db->query(<<<'SQL_78e42a'
CREATE TABLE public.stock_reservations (
    id integer NOT NULL,
    material_id integer NOT NULL,
    transaction_id integer NOT NULL,
    material_order_detail_id integer,
    qty_reserved numeric(15,2) NOT NULL,
    status character varying(20) DEFAULT 'active'::character varying NOT NULL,
    released_reason character varying(30),
    released_at timestamp without time zone,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_78e42a);

        $db->query(<<<'SQL_8acde5'
CREATE SEQUENCE public.stock_reservations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_8acde5);

        $db->query(<<<'SQL_881879'
ALTER SEQUENCE public.stock_reservations_id_seq OWNED BY public.stock_reservations.id;
SQL_881879);

        $db->query(<<<'SQL_cd3318'
CREATE TABLE public.subcon_users (
    id integer NOT NULL,
    user_id integer NOT NULL,
    subcon_id integer NOT NULL,
    status character varying(20) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT subcon_users_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'banned'::character varying])::text[])))
);
SQL_cd3318);

        $db->query(<<<'SQL_82ad17'
CREATE SEQUENCE public.subcon_users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_82ad17);

        $db->query(<<<'SQL_811362'
ALTER SEQUENCE public.subcon_users_id_seq OWNED BY public.subcon_users.id;
SQL_811362);

        $db->query(<<<'SQL_06bf41'
CREATE TABLE public.subcons (
    id integer NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(100) NOT NULL,
    email character varying(100),
    phone character varying(255),
    address text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    created_by integer,
    updated_by integer,
    main integer DEFAULT 0
);
SQL_06bf41);

        $db->query(<<<'SQL_88a1d0'
CREATE SEQUENCE public.subcons_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_88a1d0);

        $db->query(<<<'SQL_c2f465'
ALTER SEQUENCE public.subcons_id_seq OWNED BY public.subcons.id;
SQL_c2f465);

        $db->query(<<<'SQL_3cf54e'
CREATE TABLE public.transaction_details (
    id integer NOT NULL,
    transaction_id integer NOT NULL,
    code character varying(150) NOT NULL,
    qty integer NOT NULL,
    description character varying(150) NOT NULL,
    total integer NOT NULL,
    balance integer NOT NULL,
    created_by integer NOT NULL,
    updated_by integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    product_id integer,
    product_code character varying(150),
    product_name character varying(150),
    detail text,
    detail_production character varying(200),
    qty_available integer DEFAULT 0,
    straight_cut integer DEFAULT 0,
    fix_main_bom_id integer,
    fix_main_pricelist_detail_id integer
);
SQL_3cf54e);

        $db->query(<<<'SQL_74d0ee'
CREATE SEQUENCE public.transaction_details_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_74d0ee);

        $db->query(<<<'SQL_1c8403'
ALTER SEQUENCE public.transaction_details_id_seq OWNED BY public.transaction_details.id;
SQL_1c8403);

        $db->query(<<<'SQL_29ced6'
CREATE TABLE public.transaction_reports (
    id integer NOT NULL,
    tgl_shift date,
    employee_id integer,
    machine_id integer,
    item_id integer,
    total_production numeric(15,2) DEFAULT 0 NOT NULL,
    total_ok numeric(15,2) DEFAULT 0 NOT NULL,
    total_ng numeric(15,2) DEFAULT 0 NOT NULL,
    created_by integer NOT NULL,
    updated_by integer NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_29ced6);

        $db->query(<<<'SQL_fced35'
CREATE TABLE public.transactions (
    id integer NOT NULL,
    code character varying(100) NOT NULL,
    name_sj character varying(150) NOT NULL,
    status_sj smallint DEFAULT 0 NOT NULL,
    status_accept_item smallint DEFAULT 0 NOT NULL,
    status_production smallint DEFAULT 0 NOT NULL,
    status_fg smallint DEFAULT 0 NOT NULL,
    status_bill smallint DEFAULT 0 NOT NULL,
    date character varying(150),
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    vendor character varying(150),
    subcon_id integer,
    status_po integer DEFAULT 0,
    generate_po_material_subcon_by integer,
    confirm_po_material_subcon_by integer,
    confirm_po_material_irc_by integer,
    finished_irc_by integer,
    generate_po_material_subcon_at timestamp without time zone,
    confirm_po_material_subcon_at timestamp without time zone,
    confirm_po_material_irc_at timestamp without time zone,
    finished_irc_at timestamp without time zone,
    status_cancel integer DEFAULT 0,
    transaction_material integer DEFAULT 0
);
SQL_fced35);

        $db->query(<<<'SQL_b9fbe7'
CREATE SEQUENCE public.transactions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_b9fbe7);

        $db->query(<<<'SQL_302197'
ALTER SEQUENCE public.transactions_id_seq OWNED BY public.transactions.id;
SQL_302197);

        $db->query(<<<'SQL_247c5f'
CREATE SEQUENCE public.transction_reports_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_247c5f);

        $db->query(<<<'SQL_c90bd3'
ALTER SEQUENCE public.transction_reports_id_seq OWNED BY public.transaction_reports.id;
SQL_c90bd3);

        $db->query(<<<'SQL_581f2a'
CREATE TABLE public.unit_conversions (
    id integer NOT NULL,
    unit_id integer NOT NULL,
    unit_id2 integer NOT NULL,
    ratio numeric(10,4) DEFAULT 1 NOT NULL,
    ratio2 numeric(10,4) DEFAULT 1 NOT NULL
);
SQL_581f2a);

        $db->query(<<<'SQL_78bd1f'
CREATE SEQUENCE public.unit_conversions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_78bd1f);

        $db->query(<<<'SQL_de1cc1'
ALTER SEQUENCE public.unit_conversions_id_seq OWNED BY public.unit_conversions.id;
SQL_de1cc1);

        $db->query(<<<'SQL_c1d03f'
CREATE TABLE public.units (
    id integer NOT NULL,
    name character varying(100) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);
SQL_c1d03f);

        $db->query(<<<'SQL_34a3df'
CREATE SEQUENCE public.units_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_34a3df);

        $db->query(<<<'SQL_7de122'
ALTER SEQUENCE public.units_id_seq OWNED BY public.units.id;
SQL_7de122);

        $db->query(<<<'SQL_81c354'
CREATE TABLE public.users (
    id integer NOT NULL,
    role_id integer NOT NULL,
    username character varying(50) NOT NULL,
    email character varying(100) NOT NULL,
    password character varying(255) NOT NULL,
    telp character varying(20) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    reset_token character varying(255)
);
SQL_81c354);

        $db->query(<<<'SQL_6b671c'
CREATE SEQUENCE public.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
SQL_6b671c);

        $db->query(<<<'SQL_ef7f8c'
ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;
SQL_ef7f8c);

        $db->query(<<<'SQL_1d1f72'
ALTER TABLE ONLY public.boms ALTER COLUMN id SET DEFAULT nextval('public.boms_id_seq'::regclass);
SQL_1d1f72);

        $db->query(<<<'SQL_d3d2e3'
ALTER TABLE ONLY public.checkups ALTER COLUMN id SET DEFAULT nextval('public.checkups_id_seq'::regclass);
SQL_d3d2e3);

        $db->query(<<<'SQL_2c1c26'
ALTER TABLE ONLY public.delivery_material_details ALTER COLUMN id SET DEFAULT nextval('public.delivery_material_details_id_seq'::regclass);
SQL_2c1c26);

        $db->query(<<<'SQL_eed0a0'
ALTER TABLE ONLY public.delivery_materials ALTER COLUMN id SET DEFAULT nextval('public.delivery_materials_id_seq'::regclass);
SQL_eed0a0);

        $db->query(<<<'SQL_35f530'
ALTER TABLE ONLY public.delivery_product_details ALTER COLUMN id SET DEFAULT nextval('public.delivery_product_details_id_seq'::regclass);
SQL_35f530);

        $db->query(<<<'SQL_f6c31f'
ALTER TABLE ONLY public.delivery_products ALTER COLUMN id SET DEFAULT nextval('public.delivery_products_id_seq'::regclass);
SQL_f6c31f);

        $db->query(<<<'SQL_37395d'
ALTER TABLE ONLY public.employees ALTER COLUMN id SET DEFAULT nextval('public.employees_id_seq'::regclass);
SQL_37395d);

        $db->query(<<<'SQL_bca34b'
ALTER TABLE ONLY public.finish_goods ALTER COLUMN id SET DEFAULT nextval('public.finish_goods_id_seq'::regclass);
SQL_bca34b);

        $db->query(<<<'SQL_a000c3'
ALTER TABLE ONLY public.log_histories ALTER COLUMN id SET DEFAULT nextval('public.log_histories_id_seq'::regclass);
SQL_a000c3);

        $db->query(<<<'SQL_6a709a'
ALTER TABLE ONLY public.login_attempts ALTER COLUMN id SET DEFAULT nextval('public.login_attempts_id_seq'::regclass);
SQL_6a709a);

        $db->query(<<<'SQL_e354c0'
ALTER TABLE ONLY public.machines ALTER COLUMN id SET DEFAULT nextval('public.machines_id_seq'::regclass);
SQL_e354c0);

        $db->query(<<<'SQL_7549cd'
ALTER TABLE ONLY public.main_bom_details ALTER COLUMN id SET DEFAULT nextval('public.main_bom_details_id_seq'::regclass);
SQL_7549cd);

        $db->query(<<<'SQL_19554c'
ALTER TABLE ONLY public.main_boms ALTER COLUMN id SET DEFAULT nextval('public.main_boms_id_seq'::regclass);
SQL_19554c);

        $db->query(<<<'SQL_74a2fb'
ALTER TABLE ONLY public.main_pricelist_details ALTER COLUMN id SET DEFAULT nextval('public.main_pricelist_details_id_seq'::regclass);
SQL_74a2fb);

        $db->query(<<<'SQL_3d0563'
ALTER TABLE ONLY public.main_pricelist_service_details ALTER COLUMN id SET DEFAULT nextval('public.main_pricelist_service_details_id_seq'::regclass);
SQL_3d0563);

        $db->query(<<<'SQL_e9fe35'
ALTER TABLE ONLY public.main_pricelist_services ALTER COLUMN id SET DEFAULT nextval('public.main_pricelist_services_id_seq'::regclass);
SQL_e9fe35);

        $db->query(<<<'SQL_cd7dba'
ALTER TABLE ONLY public.main_pricelists ALTER COLUMN id SET DEFAULT nextval('public.main_pricelists_id_seq'::regclass);
SQL_cd7dba);

        $db->query(<<<'SQL_4821aa'
ALTER TABLE ONLY public.main_product_details ALTER COLUMN id SET DEFAULT nextval('public.main_product_details_id_seq'::regclass);
SQL_4821aa);

        $db->query(<<<'SQL_915e74'
ALTER TABLE ONLY public.main_products ALTER COLUMN id SET DEFAULT nextval('public.main_products_id_seq'::regclass);
SQL_915e74);

        $db->query(<<<'SQL_3c6088'
ALTER TABLE ONLY public.master_checkups ALTER COLUMN id SET DEFAULT nextval('public.master_checkups_id_seq'::regclass);
SQL_3c6088);

        $db->query(<<<'SQL_4650db'
ALTER TABLE ONLY public.material_order_details ALTER COLUMN id SET DEFAULT nextval('public.material_order_details_id_seq'::regclass);
SQL_4650db);

        $db->query(<<<'SQL_0d2949'
ALTER TABLE ONLY public.material_orders ALTER COLUMN id SET DEFAULT nextval('public.material_orders_id_seq'::regclass);
SQL_0d2949);

        $db->query(<<<'SQL_3e0688'
ALTER TABLE ONLY public.material_receipt_details ALTER COLUMN id SET DEFAULT nextval('public.material_receipt_details_id_seq'::regclass);
SQL_3e0688);

        $db->query(<<<'SQL_60ace6'
ALTER TABLE ONLY public.material_receipts ALTER COLUMN id SET DEFAULT nextval('public.material_receipts_id_seq'::regclass);
SQL_60ace6);

        $db->query(<<<'SQL_3c94c1'
ALTER TABLE ONLY public.material_transactions ALTER COLUMN id SET DEFAULT nextval('public.material_transactions_id_seq'::regclass);
SQL_3c94c1);

        $db->query(<<<'SQL_cda9a3'
ALTER TABLE ONLY public.materials ALTER COLUMN id SET DEFAULT nextval('public.materials_id_seq'::regclass);
SQL_cda9a3);

        $db->query(<<<'SQL_fce8a3'
ALTER TABLE ONLY public.menu_categories ALTER COLUMN id SET DEFAULT nextval('public.menu_categories_id_seq'::regclass);
SQL_fce8a3);

        $db->query(<<<'SQL_500b16'
ALTER TABLE ONLY public.menu_category_details ALTER COLUMN id SET DEFAULT nextval('public.menu_category_details_id_seq'::regclass);
SQL_500b16);

        $db->query(<<<'SQL_45237c'
ALTER TABLE ONLY public.menus ALTER COLUMN id SET DEFAULT nextval('public.menus_id_seq'::regclass);
SQL_45237c);

        $db->query(<<<'SQL_4b7f34'
ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);
SQL_4b7f34);

        $db->query(<<<'SQL_95d48a'
ALTER TABLE ONLY public.ng_checkups ALTER COLUMN id SET DEFAULT nextval('public.ng_checkups_id_seq'::regclass);
SQL_95d48a);

        $db->query(<<<'SQL_6bed38'
ALTER TABLE ONLY public.permissions ALTER COLUMN id SET DEFAULT nextval('public.permissions_id_seq'::regclass);
SQL_6bed38);

        $db->query(<<<'SQL_ccf0f8'
ALTER TABLE ONLY public.pricelists ALTER COLUMN id SET DEFAULT nextval('public.pricelists_id_seq'::regclass);
SQL_ccf0f8);

        $db->query(<<<'SQL_528f87'
ALTER TABLE ONLY public.product_transactions ALTER COLUMN id SET DEFAULT nextval('public.product_transactions_id_seq'::regclass);
SQL_528f87);

        $db->query(<<<'SQL_c98b01'
ALTER TABLE ONLY public.products ALTER COLUMN id SET DEFAULT nextval('public.products_id_seq'::regclass);
SQL_c98b01);

        $db->query(<<<'SQL_50f066'
ALTER TABLE ONLY public.purchase_order_details ALTER COLUMN id SET DEFAULT nextval('public.purchase_order_details_id_seq'::regclass);
SQL_50f066);

        $db->query(<<<'SQL_bceee6'
ALTER TABLE ONLY public.purchase_orders ALTER COLUMN id SET DEFAULT nextval('public.purchase_orders_id_seq'::regclass);
SQL_bceee6);

        $db->query(<<<'SQL_64b37a'
ALTER TABLE ONLY public.retur_details ALTER COLUMN id SET DEFAULT nextval('public.retur_details_id_seq'::regclass);
SQL_64b37a);

        $db->query(<<<'SQL_57a528'
ALTER TABLE ONLY public.returs ALTER COLUMN id SET DEFAULT nextval('public.returs_id_seq'::regclass);
SQL_57a528);

        $db->query(<<<'SQL_6a094a'
ALTER TABLE ONLY public.role_permissions ALTER COLUMN id SET DEFAULT nextval('public.role_permissions_id_seq'::regclass);
SQL_6a094a);

        $db->query(<<<'SQL_4ef5e8'
ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);
SQL_4ef5e8);

        $db->query(<<<'SQL_b32b10'
ALTER TABLE ONLY public.second_products ALTER COLUMN id SET DEFAULT nextval('public.second_products_id_seq'::regclass);
SQL_b32b10);

        $db->query(<<<'SQL_836c05'
ALTER TABLE ONLY public.services ALTER COLUMN id SET DEFAULT nextval('public.services_id_seq'::regclass);
SQL_836c05);

        $db->query(<<<'SQL_4753a6'
ALTER TABLE ONLY public.stock_reservations ALTER COLUMN id SET DEFAULT nextval('public.stock_reservations_id_seq'::regclass);
SQL_4753a6);

        $db->query(<<<'SQL_e851a0'
ALTER TABLE ONLY public.subcon_users ALTER COLUMN id SET DEFAULT nextval('public.subcon_users_id_seq'::regclass);
SQL_e851a0);

        $db->query(<<<'SQL_9084a7'
ALTER TABLE ONLY public.subcons ALTER COLUMN id SET DEFAULT nextval('public.subcons_id_seq'::regclass);
SQL_9084a7);

        $db->query(<<<'SQL_d020bc'
ALTER TABLE ONLY public.transaction_details ALTER COLUMN id SET DEFAULT nextval('public.transaction_details_id_seq'::regclass);
SQL_d020bc);

        $db->query(<<<'SQL_871a24'
ALTER TABLE ONLY public.transaction_reports ALTER COLUMN id SET DEFAULT nextval('public.transction_reports_id_seq'::regclass);
SQL_871a24);

        $db->query(<<<'SQL_142fd5'
ALTER TABLE ONLY public.transactions ALTER COLUMN id SET DEFAULT nextval('public.transactions_id_seq'::regclass);
SQL_142fd5);

        $db->query(<<<'SQL_744d01'
ALTER TABLE ONLY public.unit_conversions ALTER COLUMN id SET DEFAULT nextval('public.unit_conversions_id_seq'::regclass);
SQL_744d01);

        $db->query(<<<'SQL_37befd'
ALTER TABLE ONLY public.units ALTER COLUMN id SET DEFAULT nextval('public.units_id_seq'::regclass);
SQL_37befd);

        $db->query(<<<'SQL_766b9d'
ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);
SQL_766b9d);

        $db->query(<<<'SQL_3a28c5'
ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_code_key UNIQUE (code);
SQL_3a28c5);

        $db->query(<<<'SQL_822204'
ALTER TABLE ONLY public.machines
    ADD CONSTRAINT machines_code_key UNIQUE (code);
SQL_822204);

        $db->query(<<<'SQL_662c94'
ALTER TABLE ONLY public.material_orders
    ADD CONSTRAINT material_orders_order_number_key UNIQUE (order_number);
SQL_662c94);

        $db->query(<<<'SQL_719504'
ALTER TABLE ONLY public.material_receipts
    ADD CONSTRAINT material_receipts_receipt_number_key UNIQUE (receipt_number);
SQL_719504);

        $db->query(<<<'SQL_9106b6'
ALTER TABLE ONLY public.boms
    ADD CONSTRAINT pk_boms PRIMARY KEY (id);
SQL_9106b6);

        $db->query(<<<'SQL_9c1fea'
ALTER TABLE ONLY public.checkups
    ADD CONSTRAINT pk_checkups PRIMARY KEY (id);
SQL_9c1fea);

        $db->query(<<<'SQL_c7155b'
ALTER TABLE ONLY public.delivery_material_details
    ADD CONSTRAINT pk_delivery_material_details PRIMARY KEY (id);
SQL_c7155b);

        $db->query(<<<'SQL_db8580'
ALTER TABLE ONLY public.delivery_materials
    ADD CONSTRAINT pk_delivery_materials PRIMARY KEY (id);
SQL_db8580);

        $db->query(<<<'SQL_a7388b'
ALTER TABLE ONLY public.delivery_product_details
    ADD CONSTRAINT pk_delivery_product_details PRIMARY KEY (id);
SQL_a7388b);

        $db->query(<<<'SQL_f6db96'
ALTER TABLE ONLY public.delivery_products
    ADD CONSTRAINT pk_delivery_products PRIMARY KEY (id);
SQL_f6db96);

        $db->query(<<<'SQL_e30dad'
ALTER TABLE ONLY public.employees
    ADD CONSTRAINT pk_employees PRIMARY KEY (id);
SQL_e30dad);

        $db->query(<<<'SQL_be1a1a'
ALTER TABLE ONLY public.finish_goods
    ADD CONSTRAINT pk_finish_goods PRIMARY KEY (id);
SQL_be1a1a);

        $db->query(<<<'SQL_b4340a'
ALTER TABLE ONLY public.log_histories
    ADD CONSTRAINT pk_log_histories PRIMARY KEY (id);
SQL_b4340a);

        $db->query(<<<'SQL_af47e8'
ALTER TABLE ONLY public.login_attempts
    ADD CONSTRAINT pk_login_attempts PRIMARY KEY (id);
SQL_af47e8);

        $db->query(<<<'SQL_bdcb53'
ALTER TABLE ONLY public.machines
    ADD CONSTRAINT pk_machines PRIMARY KEY (id);
SQL_bdcb53);

        $db->query(<<<'SQL_c5c004'
ALTER TABLE ONLY public.main_bom_details
    ADD CONSTRAINT pk_main_bom_details PRIMARY KEY (id);
SQL_c5c004);

        $db->query(<<<'SQL_01b7cd'
ALTER TABLE ONLY public.main_boms
    ADD CONSTRAINT pk_main_boms PRIMARY KEY (id);
SQL_01b7cd);

        $db->query(<<<'SQL_156aa6'
ALTER TABLE ONLY public.main_pricelist_details
    ADD CONSTRAINT pk_main_pricelist_details PRIMARY KEY (id);
SQL_156aa6);

        $db->query(<<<'SQL_a2666b'
ALTER TABLE ONLY public.main_pricelist_service_details
    ADD CONSTRAINT pk_main_pricelist_service_details PRIMARY KEY (id);
SQL_a2666b);

        $db->query(<<<'SQL_908af1'
ALTER TABLE ONLY public.main_pricelist_services
    ADD CONSTRAINT pk_main_pricelist_services PRIMARY KEY (id);
SQL_908af1);

        $db->query(<<<'SQL_2e058a'
ALTER TABLE ONLY public.main_pricelists
    ADD CONSTRAINT pk_main_pricelists PRIMARY KEY (id);
SQL_2e058a);

        $db->query(<<<'SQL_aa1820'
ALTER TABLE ONLY public.main_product_details
    ADD CONSTRAINT pk_main_product_details PRIMARY KEY (id);
SQL_aa1820);

        $db->query(<<<'SQL_b3ca1b'
ALTER TABLE ONLY public.main_products
    ADD CONSTRAINT pk_main_products PRIMARY KEY (id);
SQL_b3ca1b);

        $db->query(<<<'SQL_604468'
ALTER TABLE ONLY public.master_checkups
    ADD CONSTRAINT pk_master_checkups PRIMARY KEY (id);
SQL_604468);

        $db->query(<<<'SQL_810156'
ALTER TABLE ONLY public.material_order_details
    ADD CONSTRAINT pk_material_order_details PRIMARY KEY (id);
SQL_810156);

        $db->query(<<<'SQL_23f675'
ALTER TABLE ONLY public.material_orders
    ADD CONSTRAINT pk_material_orders PRIMARY KEY (id);
SQL_23f675);

        $db->query(<<<'SQL_79e9cc'
ALTER TABLE ONLY public.material_receipt_details
    ADD CONSTRAINT pk_material_receipt_details PRIMARY KEY (id);
SQL_79e9cc);

        $db->query(<<<'SQL_6dad99'
ALTER TABLE ONLY public.material_receipts
    ADD CONSTRAINT pk_material_receipts PRIMARY KEY (id);
SQL_6dad99);

        $db->query(<<<'SQL_83f505'
ALTER TABLE ONLY public.material_transactions
    ADD CONSTRAINT pk_material_transactions PRIMARY KEY (id);
SQL_83f505);

        $db->query(<<<'SQL_5ceb09'
ALTER TABLE ONLY public.materials
    ADD CONSTRAINT pk_materials PRIMARY KEY (id);
SQL_5ceb09);

        $db->query(<<<'SQL_310f43'
ALTER TABLE ONLY public.menu_categories
    ADD CONSTRAINT pk_menu_categories PRIMARY KEY (id);
SQL_310f43);

        $db->query(<<<'SQL_9b0f42'
ALTER TABLE ONLY public.menu_category_details
    ADD CONSTRAINT pk_menu_category_details PRIMARY KEY (id);
SQL_9b0f42);

        $db->query(<<<'SQL_71222f'
ALTER TABLE ONLY public.menus
    ADD CONSTRAINT pk_menus PRIMARY KEY (id);
SQL_71222f);

        $db->query(<<<'SQL_b63f7b'
ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT pk_migrations PRIMARY KEY (id);
SQL_b63f7b);

        $db->query(<<<'SQL_8ef666'
ALTER TABLE ONLY public.ng_checkups
    ADD CONSTRAINT pk_ng_checkups PRIMARY KEY (id);
SQL_8ef666);

        $db->query(<<<'SQL_5d958c'
ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT pk_permissions PRIMARY KEY (id);
SQL_5d958c);

        $db->query(<<<'SQL_ee612f'
ALTER TABLE ONLY public.pricelists
    ADD CONSTRAINT pk_pricelists PRIMARY KEY (id);
SQL_ee612f);

        $db->query(<<<'SQL_2e88ea'
ALTER TABLE ONLY public.product_transactions
    ADD CONSTRAINT pk_product_transactions PRIMARY KEY (id);
SQL_2e88ea);

        $db->query(<<<'SQL_9d678b'
ALTER TABLE ONLY public.products
    ADD CONSTRAINT pk_products PRIMARY KEY (id);
SQL_9d678b);

        $db->query(<<<'SQL_7cd968'
ALTER TABLE ONLY public.purchase_order_details
    ADD CONSTRAINT pk_purchase_order_details PRIMARY KEY (id);
SQL_7cd968);

        $db->query(<<<'SQL_182bcf'
ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT pk_purchase_orders PRIMARY KEY (id);
SQL_182bcf);

        $db->query(<<<'SQL_fa3563'
ALTER TABLE ONLY public.retur_details
    ADD CONSTRAINT pk_retur_details PRIMARY KEY (id);
SQL_fa3563);

        $db->query(<<<'SQL_1dde5f'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT pk_returs PRIMARY KEY (id);
SQL_1dde5f);

        $db->query(<<<'SQL_c14524'
ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT pk_role_permissions PRIMARY KEY (id);
SQL_c14524);

        $db->query(<<<'SQL_5f14ca'
ALTER TABLE ONLY public.roles
    ADD CONSTRAINT pk_roles PRIMARY KEY (id);
SQL_5f14ca);

        $db->query(<<<'SQL_9ae6a7'
ALTER TABLE ONLY public.second_products
    ADD CONSTRAINT pk_second_products PRIMARY KEY (id);
SQL_9ae6a7);

        $db->query(<<<'SQL_dd48dd'
ALTER TABLE ONLY public.services
    ADD CONSTRAINT pk_services PRIMARY KEY (id);
SQL_dd48dd);

        $db->query(<<<'SQL_92bee6'
ALTER TABLE ONLY public.stock_reservations
    ADD CONSTRAINT pk_stock_reservations PRIMARY KEY (id);
SQL_92bee6);

        $db->query(<<<'SQL_b229a3'
ALTER TABLE ONLY public.subcon_users
    ADD CONSTRAINT pk_subcon_users PRIMARY KEY (id);
SQL_b229a3);

        $db->query(<<<'SQL_ed0b60'
ALTER TABLE ONLY public.subcons
    ADD CONSTRAINT pk_subcons PRIMARY KEY (id);
SQL_ed0b60);

        $db->query(<<<'SQL_fbd935'
ALTER TABLE ONLY public.transaction_details
    ADD CONSTRAINT pk_transaction_details PRIMARY KEY (id);
SQL_fbd935);

        $db->query(<<<'SQL_647a0a'
ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT pk_transactions PRIMARY KEY (id);
SQL_647a0a);

        $db->query(<<<'SQL_6dbd89'
ALTER TABLE ONLY public.transaction_reports
    ADD CONSTRAINT pk_transction_reports PRIMARY KEY (id);
SQL_6dbd89);

        $db->query(<<<'SQL_b5cd5f'
ALTER TABLE ONLY public.unit_conversions
    ADD CONSTRAINT pk_unit_conversions PRIMARY KEY (id);
SQL_b5cd5f);

        $db->query(<<<'SQL_f7c583'
ALTER TABLE ONLY public.units
    ADD CONSTRAINT pk_units PRIMARY KEY (id);
SQL_f7c583);

        $db->query(<<<'SQL_830b27'
ALTER TABLE ONLY public.users
    ADD CONSTRAINT pk_users PRIMARY KEY (id);
SQL_830b27);

        $db->query(<<<'SQL_ddb713'
ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_po_number_key UNIQUE (po_number);
SQL_ddb713);

        $db->query(<<<'SQL_043c1c'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT returs_code_key UNIQUE (code);
SQL_043c1c);

        $db->query(<<<'SQL_cfec80'
ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_role_id_permission_id UNIQUE (role_id, permission_id);
SQL_cfec80);

        $db->query(<<<'SQL_f40400'
ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_name_key UNIQUE (name);
SQL_f40400);

        $db->query(<<<'SQL_b2fb9d'
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);
SQL_b2fb9d);

        $db->query(<<<'SQL_371f63'
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_key UNIQUE (username);
SQL_371f63);

        $db->query(<<<'SQL_bd48e5'
CREATE INDEX idx_retur_details_material ON public.retur_details USING btree (material_id);
SQL_bd48e5);

        $db->query(<<<'SQL_b34575'
CREATE INDEX idx_retur_details_product ON public.retur_details USING btree (product_id);
SQL_b34575);

        $db->query(<<<'SQL_0853ab'
CREATE INDEX idx_retur_details_retur ON public.retur_details USING btree (retur_id);
SQL_0853ab);

        $db->query(<<<'SQL_cb2eb8'
CREATE INDEX idx_returs_date ON public.returs USING btree (date);
SQL_cb2eb8);

        $db->query(<<<'SQL_6d6547'
CREATE INDEX idx_returs_delivery ON public.returs USING btree (delivery_product_id);
SQL_6d6547);

        $db->query(<<<'SQL_c4ab71'
CREATE INDEX idx_returs_status ON public.returs USING btree (status);
SQL_c4ab71);

        $db->query(<<<'SQL_7df5f6'
CREATE INDEX idx_returs_transaction ON public.returs USING btree (transaction_id);
SQL_7df5f6);

        $db->query(<<<'SQL_5664eb'
CREATE INDEX idx_returs_type ON public.returs USING btree (retur_type);
SQL_5664eb);

        $db->query(<<<'SQL_b72370'
CREATE INDEX stock_reservations_material_id_status ON public.stock_reservations USING btree (material_id, status);
SQL_b72370);

        $db->query(<<<'SQL_7c41b9'
CREATE INDEX stock_reservations_transaction_id ON public.stock_reservations USING btree (transaction_id);
SQL_7c41b9);

        $db->query(<<<'SQL_d3f973'
CREATE TRIGGER update_retur_details_updated_at BEFORE UPDATE ON public.retur_details FOR EACH ROW EXECUTE FUNCTION public.update_updated_at_column();
SQL_d3f973);

        $db->query(<<<'SQL_d4c4c0'
CREATE TRIGGER update_returs_updated_at BEFORE UPDATE ON public.returs FOR EACH ROW EXECUTE FUNCTION public.update_updated_at_column();
SQL_d4c4c0);

        $db->query(<<<'SQL_7706bc'
ALTER TABLE ONLY public.boms
    ADD CONSTRAINT boms_material_id_foreign FOREIGN KEY (material_id) REFERENCES public.materials(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_7706bc);

        $db->query(<<<'SQL_b1aaba'
ALTER TABLE ONLY public.boms
    ADD CONSTRAINT boms_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_b1aaba);

        $db->query(<<<'SQL_40ec46'
ALTER TABLE ONLY public.delivery_materials
    ADD CONSTRAINT delivery_materials_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_40ec46);

        $db->query(<<<'SQL_0b4502'
ALTER TABLE ONLY public.delivery_product_details
    ADD CONSTRAINT delivery_product_details_delivery_product_id_foreign FOREIGN KEY (delivery_product_id) REFERENCES public.delivery_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_0b4502);

        $db->query(<<<'SQL_34ad14'
ALTER TABLE ONLY public.delivery_products
    ADD CONSTRAINT delivery_products_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_34ad14);

        $db->query(<<<'SQL_8f77fa'
ALTER TABLE ONLY public.finish_goods
    ADD CONSTRAINT finish_goods_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_8f77fa);

        $db->query(<<<'SQL_680f05'
ALTER TABLE ONLY public.retur_details
    ADD CONSTRAINT fk_retur_details_retur FOREIGN KEY (retur_id) REFERENCES public.returs(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_680f05);

        $db->query(<<<'SQL_ad3e51'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT fk_returs_approved_by FOREIGN KEY (approved_by) REFERENCES public.users(id) ON UPDATE SET NULL ON DELETE CASCADE;
SQL_ad3e51);

        $db->query(<<<'SQL_2f8357'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT fk_returs_created_by FOREIGN KEY (created_by) REFERENCES public.users(id) ON UPDATE SET NULL ON DELETE CASCADE;
SQL_2f8357);

        $db->query(<<<'SQL_9b75af'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT fk_returs_delivery FOREIGN KEY (delivery_product_id) REFERENCES public.delivery_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_9b75af);

        $db->query(<<<'SQL_ba969f'
ALTER TABLE ONLY public.returs
    ADD CONSTRAINT fk_returs_transaction FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_ba969f);

        $db->query(<<<'SQL_48de27'
ALTER TABLE ONLY public.log_histories
    ADD CONSTRAINT log_histories_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_48de27);

        $db->query(<<<'SQL_d064c2'
ALTER TABLE ONLY public.main_bom_details
    ADD CONSTRAINT main_bom_details_main_bom_id_foreign FOREIGN KEY (main_bom_id) REFERENCES public.main_boms(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_d064c2);

        $db->query(<<<'SQL_10db20'
ALTER TABLE ONLY public.main_bom_details
    ADD CONSTRAINT main_bom_details_main_product_id_foreign FOREIGN KEY (main_product_id) REFERENCES public.main_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_10db20);

        $db->query(<<<'SQL_65eefd'
ALTER TABLE ONLY public.main_boms
    ADD CONSTRAINT main_boms_main_product_id_foreign FOREIGN KEY (main_product_id) REFERENCES public.main_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_65eefd);

        $db->query(<<<'SQL_019297'
ALTER TABLE ONLY public.main_boms
    ADD CONSTRAINT main_boms_subcon_id_foreign FOREIGN KEY (subcon_id) REFERENCES public.subcons(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_019297);

        $db->query(<<<'SQL_ba8a49'
ALTER TABLE ONLY public.main_pricelist_details
    ADD CONSTRAINT main_pricelist_details_main_pricelist_id_foreign FOREIGN KEY (main_pricelist_id) REFERENCES public.main_pricelists(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_ba8a49);

        $db->query(<<<'SQL_9e414f'
ALTER TABLE ONLY public.main_pricelist_details
    ADD CONSTRAINT main_pricelist_details_main_product_id_foreign FOREIGN KEY (main_product_id) REFERENCES public.main_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_9e414f);

        $db->query(<<<'SQL_a89e1b'
ALTER TABLE ONLY public.main_pricelist_service_details
    ADD CONSTRAINT main_pricelist_service_details_main_pricelist_id_foreign FOREIGN KEY (main_pricelist_id) REFERENCES public.main_pricelists(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_a89e1b);

        $db->query(<<<'SQL_9297a9'
ALTER TABLE ONLY public.main_pricelist_service_details
    ADD CONSTRAINT main_pricelist_service_details_main_product_id_foreign FOREIGN KEY (main_product_id) REFERENCES public.main_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_9297a9);

        $db->query(<<<'SQL_8f8d94'
ALTER TABLE ONLY public.main_pricelist_services
    ADD CONSTRAINT main_pricelist_services_subcon_id_foreign FOREIGN KEY (subcon_id) REFERENCES public.subcons(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_8f8d94);

        $db->query(<<<'SQL_713b6e'
ALTER TABLE ONLY public.main_product_details
    ADD CONSTRAINT main_product_details_main_product_id_foreign FOREIGN KEY (main_product_id) REFERENCES public.main_products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_713b6e);

        $db->query(<<<'SQL_d798d0'
ALTER TABLE ONLY public.main_product_details
    ADD CONSTRAINT main_product_details_subcon_id_foreign FOREIGN KEY (subcon_id) REFERENCES public.subcons(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_d798d0);

        $db->query(<<<'SQL_c3dd8a'
ALTER TABLE ONLY public.main_products
    ADD CONSTRAINT main_products_unit_id_foreign FOREIGN KEY (unit_id) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_c3dd8a);

        $db->query(<<<'SQL_12e781'
ALTER TABLE ONLY public.material_order_details
    ADD CONSTRAINT material_order_details_material_order_id_foreign FOREIGN KEY (material_order_id) REFERENCES public.material_orders(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_12e781);

        $db->query(<<<'SQL_128c52'
ALTER TABLE ONLY public.material_receipt_details
    ADD CONSTRAINT material_receipt_details_material_order_detail_id_foreign FOREIGN KEY (material_order_detail_id) REFERENCES public.material_order_details(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_128c52);

        $db->query(<<<'SQL_a2afaf'
ALTER TABLE ONLY public.material_receipt_details
    ADD CONSTRAINT material_receipt_details_material_receipt_id_foreign FOREIGN KEY (material_receipt_id) REFERENCES public.material_receipts(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_a2afaf);

        $db->query(<<<'SQL_447463'
ALTER TABLE ONLY public.material_receipts
    ADD CONSTRAINT material_receipts_material_order_id_foreign FOREIGN KEY (material_order_id) REFERENCES public.material_orders(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_447463);

        $db->query(<<<'SQL_d916f5'
ALTER TABLE ONLY public.materials
    ADD CONSTRAINT materials_unit_id_foreign FOREIGN KEY (unit_id) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_d916f5);

        $db->query(<<<'SQL_83554b'
ALTER TABLE ONLY public.menu_category_details
    ADD CONSTRAINT menu_category_details_menu_category_id_foreign FOREIGN KEY (menu_category_id) REFERENCES public.menu_categories(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_83554b);

        $db->query(<<<'SQL_ca3da3'
ALTER TABLE ONLY public.menu_category_details
    ADD CONSTRAINT menu_category_details_menu_id_foreign FOREIGN KEY (menu_id) REFERENCES public.menus(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_ca3da3);

        $db->query(<<<'SQL_2b448d'
ALTER TABLE ONLY public.ng_checkups
    ADD CONSTRAINT ng_checkups_checkup_id_foreign FOREIGN KEY (checkup_id) REFERENCES public.checkups(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_2b448d);

        $db->query(<<<'SQL_6afdb6'
ALTER TABLE ONLY public.ng_checkups
    ADD CONSTRAINT ng_checkups_master_checkup_id_foreign FOREIGN KEY (master_checkup_id) REFERENCES public.master_checkups(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_6afdb6);

        $db->query(<<<'SQL_f932db'
ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_menu_id_foreign FOREIGN KEY (menu_id) REFERENCES public.menus(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_f932db);

        $db->query(<<<'SQL_8168f8'
ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.products(id) ON UPDATE CASCADE ON DELETE SET NULL;
SQL_8168f8);

        $db->query(<<<'SQL_999954'
ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_unit_id_foreign FOREIGN KEY (unit_id) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_999954);

        $db->query(<<<'SQL_dd39fc'
ALTER TABLE ONLY public.purchase_order_details
    ADD CONSTRAINT purchase_order_details_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_dd39fc);

        $db->query(<<<'SQL_10547b'
ALTER TABLE ONLY public.purchase_order_details
    ADD CONSTRAINT purchase_order_details_purchase_order_id_foreign FOREIGN KEY (purchase_order_id) REFERENCES public.purchase_orders(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_10547b);

        $db->query(<<<'SQL_7d2757'
ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_7d2757);

        $db->query(<<<'SQL_f70cb2'
ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_f70cb2);

        $db->query(<<<'SQL_04a007'
ALTER TABLE ONLY public.second_products
    ADD CONSTRAINT second_products_subcon_id_foreign FOREIGN KEY (subcon_id) REFERENCES public.subcons(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_04a007);

        $db->query(<<<'SQL_b7b0a9'
ALTER TABLE ONLY public.second_products
    ADD CONSTRAINT second_products_unit_id_foreign FOREIGN KEY (unit_id) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_b7b0a9);

        $db->query(<<<'SQL_7ad702'
ALTER TABLE ONLY public.stock_reservations
    ADD CONSTRAINT stock_reservations_material_id_foreign FOREIGN KEY (material_id) REFERENCES public.main_product_details(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_7ad702);

        $db->query(<<<'SQL_04739b'
ALTER TABLE ONLY public.stock_reservations
    ADD CONSTRAINT stock_reservations_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_04739b);

        $db->query(<<<'SQL_1df889'
ALTER TABLE ONLY public.subcon_users
    ADD CONSTRAINT subcon_users_subcon_id_foreign FOREIGN KEY (subcon_id) REFERENCES public.subcons(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_1df889);

        $db->query(<<<'SQL_dbd2dc'
ALTER TABLE ONLY public.subcon_users
    ADD CONSTRAINT subcon_users_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_dbd2dc);

        $db->query(<<<'SQL_ceb927'
ALTER TABLE ONLY public.unit_conversions
    ADD CONSTRAINT unit_conversions_unit_id2_foreign FOREIGN KEY (unit_id2) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_ceb927);

        $db->query(<<<'SQL_691332'
ALTER TABLE ONLY public.unit_conversions
    ADD CONSTRAINT unit_conversions_unit_id_foreign FOREIGN KEY (unit_id) REFERENCES public.units(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_691332);

        $db->query(<<<'SQL_1a9a02'
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE CASCADE;
SQL_1a9a02);

    }

    public function down()
    {
        $db = $this->db;

        $tables = [
            'users',
            'units',
            'unit_conversions',
            'transactions',
            'transaction_reports',
            'transaction_details',
            'subcons',
            'subcon_users',
            'stock_reservations',
            'services',
            'second_products',
            'roles',
            'role_permissions',
            'returs',
            'retur_details',
            'purchase_orders',
            'purchase_order_details',
            'products',
            'product_transactions',
            'pricelists',
            'permissions',
            'ng_checkups',
            'migrations',
            'menus',
            'menu_category_details',
            'menu_categories',
            'materials',
            'material_transactions',
            'material_receipts',
            'material_receipt_details',
            'material_orders',
            'material_order_details',
            'master_checkups',
            'main_products',
            'main_product_details',
            'main_pricelists',
            'main_pricelist_services',
            'main_pricelist_service_details',
            'main_pricelist_details',
            'main_boms',
            'main_bom_details',
            'machines',
            'login_attempts',
            'log_histories',
            'finish_goods',
            'employees',
            'delivery_products',
            'delivery_product_details',
            'delivery_materials',
            'delivery_material_details',
            'checkups',
            'boms',
        ];

        foreach ($tables as $t) {
            $db->query("DROP TABLE IF EXISTS public.{$t} CASCADE;");
        }

        $db->query('DROP FUNCTION IF EXISTS public.update_updated_at_column() CASCADE;');
    }
}
