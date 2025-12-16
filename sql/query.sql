SELECT 
    j.hari,
    j.jam_mulai,
    j.ruangan,
    mk.nama_mk,
    mk.sks,
    d.nama AS nama_dosen
FROM jadwal_kuliah j
INNER JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
LEFT JOIN dosen d ON j.dosen_nidn = d.nidn
ORDER BY j.hari, j.jam_mulai;

SELECT 
    m.nim,
    m.nama AS mahasiswa,
    ot.nama AS orang_tua,
    ot.telepon
FROM mahasiswa m
LEFT JOIN orang_tua ot ON m.orang_tua_id = ot.id;

SELECT nama, nim 
FROM mahasiswa 
WHERE nim IN (
    SELECT mahasiswa_nim 
    FROM krs 
    WHERE total_sks > 20 AND tahun_akademik = '2025/2026'
);

SELECT nama_mk 
FROM mata_kuliah 
WHERE id NOT IN (SELECT DISTINCT mata_kuliah_id FROM krs_detail);

SELECT AVG(nilai) as rata_rata_uts 
FROM nilai 
WHERE mata_kuliah_id = 1 AND jenis_nilai = 'uts';

SELECT status, COUNT(*) as jumlah 
FROM mahasiswa 
GROUP BY status;

SELECT 
    d.nama, 
    COUNT(mk.id) as jumlah_mk
FROM dosen d
JOIN mata_kuliah mk ON d.nidn = mk.dosen_pengampu
GROUP BY d.nidn, d.nama
HAVING COUNT(mk.id) > 1;

SELECT 
    mahasiswa_nim, 
    COUNT(*) as jumlah_alpha
FROM absensi
WHERE status = 'alpha'
GROUP BY mahasiswa_nim
HAVING count(*) > 3;

DELIMITER $$

CREATE PROCEDURE sp_input_nilai(
    IN p_nim VARCHAR(15),
    IN p_mk_id INT,
    IN p_jenis VARCHAR(20),
    IN p_nilai DECIMAL(5,2),
    IN p_user_id INT
)
BEGIN

    INSERT INTO nilai (mahasiswa_nim, mata_kuliah_id, jenis_nilai, nilai, bobot)
    VALUES (p_nim, p_mk_id, p_jenis, p_nilai, 0); 

    INSERT INTO log_aktivitas (user_id, aktivitas, detail)
    VALUES (p_user_id, 'Input Nilai', CONCAT('Input nilai ', p_jenis, ' untuk NIM ', p_nim));
END$$

DELIMITER ;

DELIMITER $$

CREATE TRIGGER trg_after_krs_update
AFTER UPDATE ON krs
FOR EACH ROW
BEGIN
    IF OLD.status != 'disetujui' AND NEW.status = 'disetujui' THEN
        INSERT INTO notifikasi (user_id, judul, pesan, tipe)
        SELECT 
            user_id, 
            'KRS Disetujui', 
            'Kartu Rencana Studi Anda telah disetujui oleh Dosen Wali.',
            'success'
        FROM mahasiswa 
        WHERE nim = NEW.mahasiswa_nim;
    END IF;
END$$

DELIMITER ;

START TRANSACTION;

INSERT INTO krs (mahasiswa_nim, semester, tahun_akademik, status, total_sks) 
VALUES ('241712041', 2, '2025/2026', 'draft', 0);

SET @krs_id = LAST_INSERT_ID();

INSERT INTO krs_detail (krs_id, mata_kuliah_id) VALUES (@krs_id, 10);
INSERT INTO krs_detail (krs_id, mata_kuliah_id) VALUES (@krs_id, 11);

UPDATE krs SET total_sks = 7 WHERE id = @krs_id;

COMMIT;