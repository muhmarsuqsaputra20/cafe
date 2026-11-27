CREATE DATABASE cafe;
USE cafe;

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kategori VARCHAR(20) NOT NULL,
  harga INT NOT NULL,
  aktif TINYINT NOT NULL DEFAULT 1,
  deskripsi VARCHAR(200) NOT NULL DEFAULT ''
);

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  meja INT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'baru',
  total INT NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  nama VARCHAR(50) NOT NULL DEFAULT '',
  catatan VARCHAR(200) NOT NULL DEFAULT '',
  pembayaran VARCHAR(20) NOT NULL DEFAULT 'Tunai',
  pajak INT NOT NULL DEFAULT 0
);

CREATE TABLE detail_pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  menu_id INT NOT NULL,
  jumlah INT NOT NULL,
  harga INT NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id),
  FOREIGN KEY (menu_id) REFERENCES menu(id)
);

CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

INSERT INTO menu (nama, kategori, harga) VALUES
('Es Kopi Susu', 'Minuman', 18000),
('Es Teh Manis', 'Minuman', 8000),
('Nasi Goreng', 'Makanan', 22000),
('Kentang Goreng', 'Makanan', 15000);