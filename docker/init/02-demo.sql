USE users_db;
INSERT INTO `roles` VALUES
(1,'Admin','System administrator'),
(2,'Donor','Blood donor'),
(3,'Hospital','Hospital representative'),
(4,'Staff','Blood bank employee');
INSERT INTO users (user_id,role_id,full_name,email,password_hash,phone,status) VALUES (1,2,'Demo Donor','donor@example.com','$2y$12$j4xQSvTpowKOk3xa30PavesBHrhEyWCJyLmHaNmAdVEAqek/bq06C','0000000001','active');
INSERT INTO users (user_id,role_id,full_name,email,password_hash,phone,status) VALUES (2,1,'Demo Admin','admin@example.com','$2y$12$z3pI4FKg.hSNDdp6JelUU.5SmzO3ECG2upomhedX4YqEhySM5S7iW','0000000002','active');
INSERT INTO users (user_id,role_id,full_name,email,password_hash,phone,status) VALUES (4,3,'Demo Hospital','hospital@example.com','$2y$12$4KQ.3dH9YRQfpTlZ.iatwO3WMcbpqnabRnD12Y7E6EPLYnAruPwAa','0000000004','active');
INSERT INTO users (user_id,role_id,full_name,email,password_hash,phone,status) VALUES (5,4,'Demo Staff','staff@example.com','$2y$12$XERTy.arCLZ8iNjtQrF.8.44VbphC7VNy3zKUJXwlZwQa/YoeJY2a','0000000005','active');
INSERT INTO donors (donor_id,user_id,blood_type,date_of_birth,gender,city) VALUES (1,1,'O+','1990-01-01','Male','Demo City');
INSERT INTO hospitals (hospital_id,user_id,hospital_name,license_number,hospital_type,city,address,phone,status) VALUES (2,4,'Demo Hospital','TEST-H','Public','Demo City','Example Street','0000000012','active');
INSERT INTO blood_banks (bank_id,user_id,bank_name,license_number,city,address,phone,status) VALUES (1,5,'Demo Bank','TEST-B','Demo City','Example Road','0000000013','active');
USE blood_db;
INSERT INTO `blood_types` VALUES
(2,'A-'),
(1,'A+'),
(6,'AB-'),
(5,'AB+'),
(4,'B-'),
(3,'B+'),
(8,'O-'),
(7,'O+');
