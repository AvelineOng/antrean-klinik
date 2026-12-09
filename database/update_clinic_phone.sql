-- Update Nomor Telepon & WhatsApp Resmi Klinik ke +62 818-0388-1011
INSERT INTO queue_settings (`key`, `value`, `description`, `updated_at`)
VALUES ('clinic_phone', '+62 818-0388-1011', 'System Setting', CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE `value` = '+62 818-0388-1011', updated_at = CURRENT_TIMESTAMP;

-- Perbarui juga riwayat payload WhatsApp device jika ada nomor lama
UPDATE whatsapp_messages 
SET payload = REPLACE(REPLACE(payload, '6285100657232', '6281803881011'), '085100657232', '+62 818-0388-1011')
WHERE payload LIKE '%85100657232%';
