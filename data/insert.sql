INSERT INTO carton_box (kode, `group_carton`, seri, panjang, lebar, tinggi)
VALUES 
('CB01','A','S1',50,40,30),
('CB02','A','S2',100,50,40);

INSERT INTO part_item 
(kode, partno, partname, dim_panjang, dim_lebar, dim_tinggi, berat, snp, metode_packing)
VALUES
('P001','PN-001','Motor A',30,20,15,2.5,1,'direct'),
('P002','PN-002','Bracket',10,10,5,0.5,5,'carton_box'),
('P003','PN-003','Panel',60,40,5,3.0,1,'mix_frame');

INSERT INTO steelcase 
(`type`, caseout_panjang, caseout_lebar, caseout_tinggi, 
 casein_panjang, casein_lebar, casein_tinggi, label)
VALUES 
('SC-Standard',210,120,120,200,110,110,'SC-01');

