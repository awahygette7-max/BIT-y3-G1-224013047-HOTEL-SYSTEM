INSERT INTO users (username, email, password_hash, role)
VALUES
('awa', 'awa@gmail.com', 'test123', 'admin'),
('john', 'john@gmail.com', 'test123', 'manager'),
('mary', 'mary@gmail.com', 'test123', 'manager');

INSERT INTO hotels (name, location, rating)
VALUES
('Light Hotel', 'Huye', 0.00),
('Dove Hotel', 'Kigali', 0.00),
('Peace Hotel', 'Musanze', 0.00);

INSERT INTO guests (full_name, email, phone)
VALUES
('Eric Ndayisenga', 'eric@gmail.com', '0788123456'),
('Alice Mukamana', 'alice@gmail.com', '0788234567'),
('Patrick Niyonzima', 'patrick@gmail.com', '0788345678');

INSERT INTO feedbacks
(hotel_id, guest_id, rating, comment, response)
VALUES
(1, 1, 4, 'The rooms were clean and the staff were helpful.',
 'Thank you for visiting our hotel.'),

(2, 2, 5, 'I enjoyed my stay. Everything was good.',
 'We appreciate your feedback.'),

(3, 3, 3, 'The food was good but the service took some time.',
 NULL);

INSERT INTO hotel_managers (user_id, hotel_id)
VALUES
(2, 1),
(3, 2);