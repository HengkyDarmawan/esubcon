<?php

namespace App\Models;

use CodeIgniter\Model;

class Transactions extends Model
{
    protected $table            = 'transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'name_sj',
        'status_sj',
        'status_accept_item',
        'status_production',
        'status_fg',
        'status_bill',
        'status_cancel',
        'date',
        'created_by',
        'updated_by',
        'vendor',
        'subcon_id',
        'main_subcon_id',
        'generate_po_material_subcon_by',
        'confirm_po_material_subcon_by',
        'confirm_po_material_irc_by',
        'finished_irc_by',
        'generate_po_material_subcon_at',
        'confirm_po_material_subcon_at',
        'confirm_po_material_irc_at',
        'finished_irc_at',
        'transaction_material',
        'deleted_at',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];

    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function getWithDetails($id)
    {
        $query = $this->db->table('transactions')->select("
            transactions.*,
            subcons.address as subcons_address,
            subcons.name as subcons_name,
            subcons.phone as subcons_phone,
            subcons.email as subcons_email,
            users1.username as users1_username,
            users2.username as users2_username,
            users3.username as users3_username,
            users4.username as users4_username,
            subcons.phone as subcons_phone
        ")
        ->join('subcons', 'subcons.id = transactions.subcon_id', 'left')
        ->join('users users1', 'users1.id = transactions.generate_po_material_subcon_by', 'left')
        ->join('users users2', 'users2.id = transactions.confirm_po_material_subcon_by', 'left')
        ->join('users users3', 'users3.id = transactions.confirm_po_material_irc_by', 'left')
        ->join('users users4', 'users4.id = transactions.finished_irc_by', 'left')
        ->where('transactions.id', $id)->get();

        if ($query === false) {
            throw new \RuntimeException('Query getWithDetails gagal: ' . json_encode($this->db->error()));
        }
        $data = $query->getFirstRow('array');

        if (!$data) {
            return null; // transaksi tidak ditemukan
        }

        $data['details'] = $this->db->table('transaction_details')->where('transaction_id', $id)->get()->getResultArray();

        foreach ($data['details'] as $no => $value) {
            $today = date("Y-m-d");

            // Dua tambahan pada select di bawah, keduanya untuk menyatakan
            // SATUAN dari harga (§11):
            //
            //   `pricing_unit_name`  satuan harga master. Hanya sumber inilah
            //                        yang satuannya tercatat — harga snapshot
            //                        di `product_transactions` tidak menyimpan
            //                        satuan di mana pun.
            //   `price_snapshot`     supaya pemanggil tahu SUMBER MANA yang
            //                        menang di COALESCE `grand_total_price_per_pcs`.
            //                        Tanpa itu satuan master bisa terbawa ke
            //                        harga yang datang dari snapshot, dan
            //                        tebakan berubah menjadi klaim.
            //
            // Penjelasan ini TIDAK boleh masuk ke dalam string select: query
            // builder memecahnya per koma, sehingga komentar SQL di sana
            // diperlakukan sebagai nama kolom dan query-nya gagal.
            $product = $this->db->table('main_product_details')->select("
                main_product_details.*, 
                main_product_details.id as main_product_details_id,
                main_products.*, 
                main_product_details.quantity as products_quantity,
                units.name as unit_name, 
                units.id as unit_id, 
                COALESCE(product_transactions.price, main_pricelist_details.total_price, 0) as grand_total_price_per_pcs,
                COALESCE(product_transactions.quantity, main_product_details.quantity, 0) as quantity,
                main_pricelists.number as pricelists_code,
                main_pricelist_details.total_price,
                pricing_unit.name as pricing_unit_name,
                product_transactions.price as price_snapshot
            ")
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('main_pricelist_details', 'main_pricelist_details.id = '.(int) ($value['fix_main_pricelist_detail_id'] ?? 0), 'left')
            ->join('main_pricelists', 'main_pricelists.id = main_pricelist_details.main_pricelist_id', 'left')
            ->join('units pricing_unit', 'pricing_unit.id = main_pricelist_details.pricing_unit_id', 'left')
            ->join('product_transactions', 'main_product_details.id = product_transactions.product_id AND product_transactions.transaction_id = '.$id, 'left')
            ->where('main_product_details.id', $value['product_id'])
            ->get()->getFirstRow('array');

            $boms = [];
            if ($product) {
                $subconId = (int) $data['subcon_id'];
                // Subquery harga material — mencegah duplikat baris akibat JOIN ke
                // main_pricelist_details yang bisa menghasilkan N baris per BOM detail.
                $bomPriceSubquery = "(SELECT prd.total_price
                    FROM main_pricelists pr
                    JOIN main_pricelist_details prd
                        ON prd.main_pricelist_id = pr.id
                       AND prd.main_product_id   = main_bom_details.main_product_id
                       AND prd.status = 1
                    WHERE pr.status = 1
                      AND pr.subcon_id = $subconId
                      AND '$today' BETWEEN pr.start_date AND pr.end_date
                    ORDER BY pr.end_date ASC
                    LIMIT 1)";
                $bomPriceCodeSubquery = "(SELECT pr.number
                    FROM main_pricelists pr
                    JOIN main_pricelist_details prd
                        ON prd.main_pricelist_id = pr.id
                       AND prd.main_product_id   = main_bom_details.main_product_id
                       AND prd.status = 1
                    WHERE pr.status = 1
                      AND pr.subcon_id = $subconId
                      AND '$today' BETWEEN pr.start_date AND pr.end_date
                    ORDER BY pr.end_date ASC
                    LIMIT 1)";

                $boms = $this->db->table('main_bom_details')
                    ->select("
                        main_bom_details.*,
                        main_bom_details.id as bom_detail_id,
                        main_product_details.id,
                        main_product_details.id as main_product_details_id,
                        main_product_details.id as material_id,
                        main_products.name as material_name,
                        main_products.code as material_code,
                        main_products.category as material_category,
                        units.name as unit_name,
                        units.id as unit_id,
                        bom_units.name as bom_unit_name,
                        COALESCE(material_transactions.quantity, main_product_details.quantity, 0) as material_quantity_real,
                        COALESCE(material_transactions.price, $bomPriceSubquery, 0) as grand_total_price_per_pcs,
                        -- §16, §68: kebutuhan per FG diambil dari SNAPSHOT yang
                        -- dibekukan saat schedule dibuat, bukan dari master yang
                        -- masih dapat disunting. Tanpa ini, mengubah satu komponen
                        -- BOM akan mengubah kebutuhan schedule yang sudah berjalan.
                        --
                        -- COALESCE ke master menjaga baris yang belum bersnapshot;
                        -- pada baris itu keduanya memang sama.
                        COALESCE(tdbs.quantity, main_bom_details.quantity, 0) AS material_quantity,
                        $bomPriceCodeSubquery as pricelists_code,
                        main_product_details.quantity as materials_quantity,
                        material_transactions.price2,
                        mp2.code as product_code,
                        main_products.unit_id as main_products_unit_id,
                        main_bom_details.unit_id as main_bom_details_unit_id,
                        uc1.unit_id as uc_unit_id,
                        uc1.unit_id2 as uc_unit_id2,
                        uc2.ratio as uc_ratio,
                        uc2.ratio2 as uc_ratio2
                    ", false)
                    ->join('main_boms', 'main_boms.id = main_bom_details.main_bom_id','left')
                    ->join('main_product_details', 'main_product_details.main_product_id = main_bom_details.main_product_id and main_product_details.subcon_id = '.$subconId, 'left')
                    ->join('main_products', 'main_products.id = main_product_details.main_product_id','left')
                    ->join('material_transactions', 'main_product_details.id = material_transactions.material_id AND material_transactions.transaction_id = '.$id,'left')
                    ->join('units', 'units.id = main_products.unit_id', 'left')
                    ->join('units bom_units', 'bom_units.id = main_bom_details.unit_id', 'left')
                    ->join('unit_conversions uc1', 'uc1.unit_id = main_bom_details.unit_id and uc1.unit_id2 = main_products.unit_id', 'left')
                    ->join('unit_conversions uc2', 'uc2.unit_id2 = main_bom_details.unit_id and uc2.unit_id = main_products.unit_id', 'left')
                    ->join('main_product_details mpd2', 'mpd2.id = main_boms.main_product_id','left')
                    ->join('main_products mp2', 'mp2.id = mpd2.main_product_id','left')
                    ->join(
                        'transaction_detail_bom_snapshots tdbs',
                        'tdbs.transaction_detail_id = ' . (int) ($value['id'] ?? 0)
                        . ' AND tdbs.main_product_id = main_bom_details.main_product_id',
                        'left',
                    )
                    ->where('main_boms.id', (int) ($value['fix_main_bom_id'] ?? 0))
                    ->where('main_bom_details.status', '1')
                    ->orderBy('main_bom_details.id', 'ASC')
                    ->get()
                    ->getResultArray();

                    // Buang FG (hanya material yang boleh jadi komponen BOM) + dedup berdasarkan
                    // main_bom_details.id (alias bom_detail_id, karena kolom `id` di-overwrite oleh
                    // main_product_details.id pada SELECT di atas).
                    $seen_bom_ids = [];
                    foreach ($boms as $i_bom => $value_bom) {
                        // Normalisasi kategori: case-insensitive + trim supaya 'fg', ' FG ',
                        // atau 'Finished Goods' tetap terbuang. Hanya material yang boleh jadi komponen BOM.
                        $category = strtoupper(trim((string) ($value_bom['material_category'] ?? '')));
                        if ($category === 'FG' || $category === 'FINISHED GOODS') {
                            unset($boms[$i_bom]);
                            continue;
                        }
                        // Guard: baris tanpa main_product_details (material_id kosong) tak bisa diorder —
                        // join material gagal untuk subcon ini, jangan diloloskan sebagai material valid.
                        if (empty($value_bom['material_id'])) {
                            unset($boms[$i_bom]);
                            continue;
                        }
                        if (in_array($value_bom['bom_detail_id'], $seen_bom_ids, true)) {
                            unset($boms[$i_bom]);
                        } else {
                            $seen_bom_ids[] = $value_bom['bom_detail_id'];
                        }
                    }
                    $boms = array_values($boms);
            }
            $data['details'][$no]['boms'] = $boms;
            $data['details'][$no]['product'] = $product;
        }

        return $data;
    }

    public function getWithDetailDelivery($id)
    {
        $deliveryMD = new DeliveryMaterialDetailModel();
        $data = $this->db->table('transactions')->select("
            transactions.*,
            subcons.address as subcons_address,
            subcons.name as subcons_name,
            subcons.phone as subcons_phone,
            subcons.email as subcons_email,
            users1.username as users1_username,
            users2.username as users2_username,
            users3.username as users3_username,
            users4.username as users4_username,
            subcons.phone as subcons_phone
        ")
        ->join('subcons', 'subcons.id = transactions.subcon_id', 'left')
        ->join('users users1', 'users1.id = transactions.generate_po_material_subcon_by', 'left')
        ->join('users users2', 'users2.id = transactions.confirm_po_material_subcon_by', 'left')
        ->join('users users3', 'users3.id = transactions.confirm_po_material_irc_by', 'left')
        ->join('users users4', 'users4.id = transactions.finished_irc_by', 'left')
        ->where('transactions.id', $id)->get()->getFirstRow('array');

        $data['details'] = $this->db->table('transaction_details')->where('transaction_id', $id)->get()->getResultArray();

        foreach ($data['details'] as $no => $value) {
            $today = date("Y-m-d");
            $product = $this->db->table('main_product_details')->select("
                main_product_details.*, 
                main_product_details.id as main_product_details_id,
                main_products.*, 
                main_product_details.quantity as products_quantity,
                units.name as unit_name, 
                units.id as unit_id, 
                COALESCE(product_transactions.price, main_pricelist_details.total_price, 0) as grand_total_price_per_pcs,
                COALESCE(product_transactions.quantity, main_product_details.quantity, 0) as quantity,
                main_pricelists.number as pricelists_code,
                main_pricelist_details.total_price
            ")
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('main_pricelist_details', 'main_pricelist_details.id = '.(int) ($value['fix_main_pricelist_detail_id'] ?? 0), 'left')
            ->join('main_pricelists', 'main_pricelists.id = main_pricelist_details.main_pricelist_id', 'left')
            ->join('product_transactions', 'main_product_details.id = product_transactions.product_id AND product_transactions.transaction_id = '.$id, 'left')
            ->where('main_product_details.id', $value['product_id'])
            ->get()->getFirstRow('array');

            $boms = [];
            if ($product) {
                $boms = $this->db->table('main_bom_details')
                    ->select("
                        main_bom_details.*,
                        main_product_details.id as main_product_details_id,
                        main_product_details.id as material_id,
                        main_products.name as material_name,
                        main_products.code as material_code,
                        units.name as unit_name,
                        units.id as unit_id,
                        bom_units.name as bom_unit_name,
                        COALESCE(material_transactions.quantity, main_product_details.quantity, 0) as material_quantity_real,
                        COALESCE(material_transactions.price, main_pricelist_details.total_price, 0) as grand_total_price_per_pcs,
                        -- §16, §68: kebutuhan per FG diambil dari SNAPSHOT yang
                        -- dibekukan saat schedule dibuat, bukan dari master yang
                        -- masih dapat disunting. Tanpa ini, mengubah satu komponen
                        -- BOM akan mengubah kebutuhan schedule yang sudah berjalan.
                        --
                        -- COALESCE ke master menjaga baris yang belum bersnapshot;
                        -- pada baris itu keduanya memang sama.
                        COALESCE(tdbs.quantity, main_bom_details.quantity, 0) AS material_quantity,
                        main_pricelists.number as pricelists_code,
                        COALESCE(material_order_details.quantity_ordered, 0) as materials_quantity,
                        COALESCE(material_order_details.quantity_ordered, 0) as quantity_ordered,
                        COALESCE(material_order_details.quantity_ordered2, 0) as quantity_ordered2,
                        material_order_details.unit1 as order_unit1,
                        material_order_details.unit2 as order_unit2,
                        material_transactions.price2,
                        mp2.code as product_code,
                        main_products.unit_id as main_products_unit_id,
                        main_bom_details.unit_id as main_bom_details_unit_id,
                        uc1.unit_id as uc_unit_id,
                        uc1.unit_id2 as uc_unit_id2,
                        uc2.ratio as uc_ratio,
                        uc2.ratio2 as uc_ratio2,
                        COALESCE(material_order_details.quantity_received, 0) as quantity_received
                    ")
                    ->join('main_boms', 'main_boms.id = main_bom_details.main_bom_id','left')
                    // ->join('main_boms', 'main_boms.id = '.$value['fix_main_bom_id'],'left')
                    ->join('main_product_details', 'main_product_details.main_product_id = main_bom_details.main_product_id and main_product_details.subcon_id = '. $data['subcon_id'],'left')
                    ->join('main_products', 'main_products.id = main_product_details.main_product_id','left')
                    ->join('material_transactions', 'main_product_details.id = material_transactions.material_id AND material_transactions.transaction_id = '.$id,'left')
                    ->join('units', 'units.id = main_products.unit_id', 'left')
                    ->join('units bom_units', 'bom_units.id = main_bom_details.unit_id', 'left')
                    ->join('unit_conversions uc1', 'uc1.unit_id = main_bom_details.unit_id and uc1.unit_id2 = main_products.unit_id', 'left')
                    ->join('unit_conversions uc2', 'uc2.unit_id2 = main_bom_details.unit_id and uc2.unit_id = main_products.unit_id', 'left')
                    ->join('main_pricelist_details', "main_pricelist_details.main_product_id = main_bom_details.main_product_id", 'left')
                    ->join('main_pricelists', "main_pricelists.id = main_pricelist_details.main_pricelist_id AND main_pricelists.subcon_id = ".(int) $data['subcon_id']." AND '$today' BETWEEN main_pricelists.start_date AND main_pricelists.end_date", 'left')
                    ->join('material_orders', "material_orders.purchase_order_id = $id", 'inner')
                    ->join('material_order_details', "material_order_details.material_order_id = material_orders.id and material_order_details.material_id = main_product_details.id", 'inner')
                    // ->join('products', 'products.id = main_boms.main_product_id', 'left')
                    ->join('main_product_details mpd2', 'mpd2.id = main_boms.main_product_id','left')
                    ->join('main_products mp2', 'mp2.id = mpd2.main_product_id','left')
                    ->join(
                        'transaction_detail_bom_snapshots tdbs',
                        'tdbs.transaction_detail_id = ' . (int) ($value['id'] ?? 0)
                        . ' AND tdbs.main_product_id = main_bom_details.main_product_id',
                        'left',
                    )
                    ->where('main_boms.id', (int) ($value['fix_main_bom_id'] ?? 0))
                    ->where('main_bom_details.status', '1')
                    ->orderBy('main_bom_details.id', 'ASC')
                    ->get()
                    ->getResultArray();

                    // Dedup baris hasil cross-join (mis. 2 pricelist aktif overlap untuk material yg sama)
                    // Pakai main_bom_details.id (PK natural) — lebih robust dari material_code.
                    $seen_bom_ids = [];
                    foreach ($boms as $i_bom => $value_bom) {
                        if (in_array($value_bom['id'], $seen_bom_ids, true)) {
                            unset($boms[$i_bom]);
                        } else {
                            $seen_bom_ids[] = $value_bom['id'];
                        }
                    }

                    // Subcon MAIN (PT IRC) → kebutuhan stok delivery material diambil dari sini.
                    // Pakai SubconModel::getMain() agar definisi "subcon utama" konsisten
                    // di seluruh sistem (menghormati soft delete, sama seperti PDF & delivery).
                    $mainSubcon    = (new \App\Models\SubconModel())->getMain();
                    $mainSubconId  = $mainSubcon ? (int) $mainSubcon['id'] : 0;

                    foreach ($boms as $no_d => $value_d) {
                        // Ambil SEMUA delivery (pending + confirm) untuk material ini.
                        // Pending dihitung pakai qty (yg dikirim), confirm pakai qty_received (yg diterima).
                        // Ini supaya CREATE delivery langsung mengurangi remaining → cegah over-deliver.
                        $get_delivery = $this->db->table('delivery_material_details')
                            ->select('delivery_material_details.*, delivery_materials.status')
                            ->join('delivery_materials', 'delivery_material_details.delivery_material_id = delivery_materials.id', 'inner')
                            ->where('delivery_material_details.material_id', (int) $value_d['main_product_details_id'])
                            ->where('delivery_material_details.transaction_id', $id)
                            ->whereIn('delivery_materials.status', ['pending', 'confirm'])
                            ->get()->getResultArray();

                        // Rasio konversi: display unit → base unit.
                        // qty di delivery_material_details disimpan dalam display unit (sama seperti create()).
                        // qty_received disimpan dalam base unit (oleh updateStatus).
                        $qtyOrdered  = (float) ($value_d['quantity_ordered'] ?? 0);
                        $qtyOrdered2 = (float) ($value_d['quantity_ordered2'] ?? 0);
                        $dispToBase  = ($qtyOrdered2 > 0 && $qtyOrdered > 0) ? ($qtyOrdered / $qtyOrdered2) : 1.0;

                        $delivered_qty = 0.0;
                        foreach ($get_delivery as $value_g) {
                            if (($value_g['status'] ?? '') === 'confirm') {
                                // qty_received sudah dalam base unit
                                $delivered_qty += (float) ($value_g['qty_received'] ?? 0);
                            } else {
                                // qty dalam display unit → konversi ke base unit sebelum dibanding
                                $delivered_qty += (float) ($value_g['qty'] ?? 0) * $dispToBase;
                            }
                        }

                        $boms[$no_d]['delivered_qty']      = $delivered_qty;
                        $boms[$no_d]['delivery_materials'] = $get_delivery;
                        // materials_quantity semantik utk halaman create-delivery = sisa yg masih harus dikirim
                        // (quantity_ordered - delivered_qty pending+confirm).
                        $ordered = (float) ($value_d['materials_quantity'] ?? 0);
                        $boms[$no_d]['materials_quantity'] = max($ordered - $delivered_qty, 0);

                        // Stok subcon MAIN (PT IRC) untuk material ini → dalam satuan gudang (main_products.unit_id).
                        $mainStock = 0.0;
                        if ($mainSubconId > 0 && !empty($value_d['main_product_id'])) {
                            $mainStockRow = $this->db->table('main_product_details')
                                ->where('main_product_id', (int) $value_d['main_product_id'])
                                ->where('subcon_id', $mainSubconId)
                                ->get()->getRow();
                            $mainStock = (float) ($mainStockRow->quantity ?? 0);
                        }
                        $boms[$no_d]['main_subcon_stock'] = $mainStock;
                    }
            }
            $data['details'][$no]['boms'] = $boms;
            $data['details'][$no]['product'] = $product;
        }

        // Baris Others Material (manual) milik transaksi ini.
        // Others bukan komponen BOM → query terpisah, tapi ber-material_id NYATA
        // (main_product_details.id) sehingga diperlakukan seperti material biasa
        // di render/create/confirm delivery.
        $data['others'] = [];
        $othersRows = $this->db->table('material_order_details mord')
            ->select('mord.id as mod_id, mord.material_id, mord.material_name, mord.unit1,
                      mord.quantity_ordered, mp.code as material_code, mp.name as mp_name, mp.id as main_product_id')
            ->join('material_orders mo', 'mo.id = mord.material_order_id')
            ->join('main_product_details mpd', 'mpd.id = mord.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->where('mo.purchase_order_id', $id)
            ->where('mord.is_others_material', true)
            ->get()->getResultArray();

        foreach ($othersRows as $o) {
            $materialId = (int) ($o['material_id'] ?? 0);
            if ($materialId <= 0) {
                continue; // Others lama tanpa material_id (pre Design B) → dilewati
            }

            // Delivered = pending(qty) + confirm(qty_received), di-key material_id (nyata) + transaction_id.
            // Others tanpa unit2 → dispToBase = 1.
            $get_delivery = $this->db->table('delivery_material_details')
                ->select('delivery_material_details.*, delivery_materials.status')
                ->join('delivery_materials', 'delivery_material_details.delivery_material_id = delivery_materials.id', 'inner')
                ->where('delivery_material_details.material_id', $materialId)
                ->where('delivery_material_details.transaction_id', $id)
                ->whereIn('delivery_materials.status', ['pending', 'confirm'])
                ->get()->getResultArray();

            $delivered_qty = 0.0;
            foreach ($get_delivery as $g) {
                $delivered_qty += (($g['status'] ?? '') === 'confirm')
                    ? (float) ($g['qty_received'] ?? 0)
                    : (float) ($g['qty'] ?? 0);
            }

            $ordered = (float) ($o['quantity_ordered'] ?? 0);
            $data['others'][] = [
                'material_id'              => $materialId,
                'main_product_details_id'  => $materialId,
                'main_product_id'          => $o['main_product_id'] ?? null,
                'is_others_material'       => true,
                'material_name'            => $o['mp_name'] ?: $o['material_name'],
                'material_code'            => $o['material_code'] ?: '-',
                'order_unit1'              => $o['unit1'],
                'order_unit2'              => null,
                'unit_name'                => $o['unit1'],
                'quantity_ordered'         => $ordered,
                'quantity_ordered2'        => 0,
                'delivered_qty'            => $delivered_qty,
                'materials_quantity'       => max($ordered - $delivered_qty, 0),
            ];
        }

        return $data;
    }

    public function getPOStats($dateFrom, $dateTo)
    {
        $builder = $this->builder();
        
        $builder = $builder->where('created_at >=', $dateFrom)
         ->where('created_at <=', $dateTo);
        
        return [
            'total_pos' => $builder->countAllResults(false),
            'status_sj' => $builder->where('status_sj', '1')->countAllResults(false),
            'status_bill' => $builder->where('status_bill', '1')->countAllResults(false),
        ];
    }

    public function updateStatus($id, $status)
    {
        $validStatuses = ['draft', 'pending', 'cancelled', 'check_stock', 'delivery_item_to_subcon', 'item_accepted_subcon', 'process_production', 'delivery', 'accept_delivery', 'completed'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        return $this->update($id, [
            'status' => $status,
            'is_draft' => $status === 'draft'
        ]);
    }
}