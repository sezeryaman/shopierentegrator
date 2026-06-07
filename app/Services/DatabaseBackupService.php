<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DatabaseBackupService
{
    /**
     * Barcodes tablosunun yedeğini al
     */
    public function backupBarcodesTable()
    {
        try {
            $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
            $filename = "barcodes-{$timestamp}.sql";
            $backupPath = database_path("backups/{$filename}");
            
            // Backups klasörünü oluştur (yoksa)
            $backupDir = database_path('backups');
            if (!file_exists($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            // Barcodes tablosundaki tüm verileri al
            $barcodes = DB::table('barcodes')->get();
            
            // SQL dosyası oluştur
            $sqlContent = $this->generateSqlBackup($barcodes);
            
            // Dosyayı yaz
            if (file_put_contents($backupPath, $sqlContent) === false) {
                throw new \Exception("Yedek dosyası yazılamadı: {$backupPath}");
            }
            
            $fileSize = filesize($backupPath);
            
            Log::info('Barcodes tablosu yedeklendi', [
                'filename' => $filename,
                'path' => $backupPath,
                'size' => $fileSize,
                'timestamp' => $timestamp,
                'record_count' => $barcodes->count()
            ]);
            
            return [
                'success' => true,
                'filename' => $filename,
                'path' => $backupPath,
                'size' => $fileSize,
                'timestamp' => $timestamp,
                'record_count' => $barcodes->count()
            ];
            
        } catch (\Exception $e) {
            Log::error('Barcodes tablosu yedekleme hatası', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * SQL yedek dosyası oluştur
     */
    private function generateSqlBackup($barcodes)
    {
        $sql = "-- Barcodes Tablosu Yedek Dosyası\n";
        $sql .= "-- Oluşturulma Tarihi: " . Carbon::now()->format('Y-m-d H:i:s') . "\n";
        $sql .= "-- Toplam Kayıt: " . $barcodes->count() . "\n\n";
        
        // Tablo yapısı
        $sql .= "-- Tablo yapısı\n";
        $sql .= "DROP TABLE IF EXISTS `barcodes`;\n";
        $sql .= "CREATE TABLE `barcodes` (\n";
        $sql .= "  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n";
        $sql .= "  `product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `product_type` enum('product','variant') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'product',\n";
        $sql .= "  `variation_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `barcode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,\n";
        $sql .= "  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `category_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `category_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `price` decimal(12,2) DEFAULT NULL,\n";
        $sql .= "  `discounted_price` decimal(12,2) DEFAULT NULL,\n";
        $sql .= "  `shipping_cost` decimal(10,2) DEFAULT NULL,\n";
        $sql .= "  `stock_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `description` text COLLATE utf8mb4_unicode_ci,\n";
        $sql .= "  `sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,\n";
        $sql .= "  `supplier_id` bigint(20) unsigned DEFAULT NULL,\n";
        $sql .= "  `purchase_price` decimal(12,2) DEFAULT NULL,\n";
        $sql .= "  `shopier_created_at` timestamp NULL DEFAULT NULL,\n";
        $sql .= "  `created_at` timestamp NULL DEFAULT NULL,\n";
        $sql .= "  `updated_at` timestamp NULL DEFAULT NULL,\n";
        $sql .= "  PRIMARY KEY (`id`),\n";
        $sql .= "  UNIQUE KEY `barcodes_barcode_unique` (`barcode`),\n";
        $sql .= "  KEY `barcodes_product_id_index` (`product_id`),\n";
        $sql .= "  KEY `barcodes_product_type_index` (`product_type`),\n";
        $sql .= "  KEY `barcodes_variation_id_index` (`variation_id`),\n";
        $sql .= "  CONSTRAINT `barcodes_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL\n";
        $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
        
        // Veriler
        $sql .= "-- Veriler\n";
        foreach ($barcodes as $barcode) {
            $sql .= "INSERT INTO `barcodes` VALUES (";
            $sql .= $barcode->id . ", ";
            $sql .= ($barcode->product_id ? "'" . addslashes($barcode->product_id) . "'" : "NULL") . ", ";
            $sql .= "'" . addslashes($barcode->product_type) . "', ";
            $sql .= ($barcode->variation_id ? "'" . addslashes($barcode->variation_id) . "'" : "NULL") . ", ";
            $sql .= "'" . addslashes($barcode->barcode) . "', ";
            $sql .= ($barcode->product_name ? "'" . addslashes($barcode->product_name) . "'" : "NULL") . ", ";
            $sql .= ($barcode->category_id ? "'" . addslashes($barcode->category_id) . "'" : "NULL") . ", ";
            $sql .= ($barcode->category_name ? "'" . addslashes($barcode->category_name) . "'" : "NULL") . ", ";
            $sql .= ($barcode->price ? $barcode->price : "NULL") . ", ";
            $sql .= ($barcode->discounted_price ? $barcode->discounted_price : "NULL") . ", ";
            $sql .= ($barcode->shipping_cost ? $barcode->shipping_cost : "NULL") . ", ";
            $sql .= ($barcode->stock_status ? "'" . addslashes($barcode->stock_status) . "'" : "NULL") . ", ";
            $sql .= ($barcode->image_url ? "'" . addslashes($barcode->image_url) . "'" : "NULL") . ", ";
            $sql .= ($barcode->description ? "'" . addslashes($barcode->description) . "'" : "NULL") . ", ";
            $sql .= ($barcode->sku ? "'" . addslashes($barcode->sku) . "'" : "NULL") . ", ";
            $sql .= ($barcode->supplier_id ? $barcode->supplier_id : "NULL") . ", ";
            $sql .= ($barcode->purchase_price ? $barcode->purchase_price : "NULL") . ", ";
            $sql .= ($barcode->shopier_created_at ? "'" . $barcode->shopier_created_at . "'" : "NULL") . ", ";
            $sql .= ($barcode->created_at ? "'" . $barcode->created_at . "'" : "NULL") . ", ";
            $sql .= ($barcode->updated_at ? "'" . $barcode->updated_at . "'" : "NULL");
            $sql .= ");\n";
        }
        
        return $sql;
    }
    
    /**
     * Yedek dosyalarının listesini al
     */
    public function getBackupFiles()
    {
        $backupDir = database_path('backups');
        
        if (!file_exists($backupDir)) {
            return [];
        }
        
        $files = glob($backupDir . '/barcodes-*.sql');
        $backups = [];
        
        foreach ($files as $file) {
            $filename = basename($file);
            $backups[] = [
                'filename' => $filename,
                'path' => $file,
                'size' => filesize($file),
                'created_at' => filemtime($file)
            ];
        }
        
        // Tarihe göre sırala (en yeni önce)
        usort($backups, function($a, $b) {
            return $b['created_at'] - $a['created_at'];
        });
        
        return $backups;
    }
    
    /**
     * Eski yedek dosyalarını temizle (30 günden eski)
     */
    public function cleanupOldBackups()
    {
        $backupDir = database_path('backups');
        
        if (!file_exists($backupDir)) {
            return 0;
        }
        
        $files = glob($backupDir . '/barcodes-*.sql');
        $deletedCount = 0;
        $cutoffTime = time() - (30 * 24 * 60 * 60); // 30 gün önce
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                $deletedCount++;
                
                Log::info('Eski yedek dosyası silindi', [
                    'filename' => basename($file)
                ]);
            }
        }
        
        return $deletedCount;
    }
} 