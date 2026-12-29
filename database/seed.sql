-- =====================================================
-- Bella Tavola - Seed Data
-- File: database/seed.sql
-- Run AFTER schema.sql
-- =====================================================

USE bella_tavola;

SET NAMES utf8mb4;

-- -----------------------------------------------------
-- Admin user
-- Username: admin
-- Password: BellaAdmin2026!   (change this after first login)
-- -----------------------------------------------------
INSERT INTO admins (username, email, password_hash) VALUES
('admin', 'admin@bellatavola.test',
 '$2y$10$2KprBLLY1O6uF4yUNZd.wOpDiR2rKaBMD5U3xs81FTVFW3I2jHq7q');

-- -----------------------------------------------------
-- Categories (ids 1-6 in this order)
-- -----------------------------------------------------
INSERT INTO categories (slug, name_en, name_it, sort_order) VALUES
('pizza',     'Pizza',      'Pizze',     1),
('pasta',     'Pasta',      'Paste',     2),
('antipasti', 'Starters',   'Antipasti', 3),
('secondi',   'Main Dishes','Secondi',   4),
('dolci',     'Desserts',   'Dolci',     5),
('bevande',   'Drinks',     'Bevande',   6);

-- -----------------------------------------------------
-- Menu items
-- category_id: 1 pizza, 2 pasta, 3 antipasti, 4 secondi,
--              5 dolci, 6 bevande
-- -----------------------------------------------------
INSERT INTO menu_items
(category_id, name_en, name_it, description_en, description_it,
 price, image, is_vegetarian, is_spicy, is_gluten_free, is_featured, sort_order)
VALUES
-- PIZZA
(1, 'Margherita', 'Margherita',
 'San Marzano tomato, fior di latte mozzarella, fresh basil and extra virgin olive oil on our 48-hour dough.',
 'Pomodoro San Marzano, mozzarella fior di latte, basilico fresco e olio extravergine d''oliva su impasto lievitato 48 ore.',
 12.00, 'margherita.jpg', 1, 0, 0, 1, 1),

(1, 'Diavola', 'Diavola',
 'Tomato, mozzarella, spicy Calabrian salami and chili oil.',
 'Pomodoro, mozzarella, salame piccante calabrese e olio al peperoncino.',
 15.00, 'diavola.jpg', 0, 1, 0, 0, 2),

(1, 'Quattro Formaggi', 'Quattro Formaggi',
 'Mozzarella, gorgonzola, fontina and parmigiano reggiano on a white base.',
 'Mozzarella, gorgonzola, fontina e parmigiano reggiano su base bianca.',
 16.00, 'quattro-formaggi.jpg', 1, 0, 0, 0, 3),

-- PASTA
(2, 'Spaghetti Carbonara', 'Spaghetti alla Carbonara',
 'Spaghetti with crispy guanciale, egg yolk, pecorino romano and black pepper. No cream, the Roman way.',
 'Spaghetti con guanciale croccante, tuorlo d''uovo, pecorino romano e pepe nero. Senza panna, come a Roma.',
 16.00, 'carbonara.jpg', 0, 0, 0, 1, 1),

(2, 'Lasagna della Nonna', 'Lasagna della Nonna',
 'Layers of fresh egg pasta, slow-cooked beef ragù, creamy béchamel and parmigiano, baked until golden.',
 'Strati di pasta fresca all''uovo, ragù di manzo cotto lentamente, besciamella e parmigiano, gratinata al forno.',
 17.00, 'lasagna.jpg', 0, 0, 0, 1, 2),

(2, 'Penne all''Arrabbiata', 'Penne all''Arrabbiata',
 'Penne in a fiery tomato sauce with garlic, fresh chili and parsley.',
 'Penne in un sugo di pomodoro piccante con aglio, peperoncino fresco e prezzemolo.',
 13.00, 'penne-arrabbiata.jpg', 1, 1, 0, 0, 3),

(2, 'Tagliatelle al Ragù', 'Tagliatelle al Ragù',
 'Hand-cut tagliatelle with a traditional Bolognese ragù simmered for six hours.',
 'Tagliatelle tagliate a mano con ragù alla bolognese cotto per sei ore.',
 17.00, 'tagliatelle-ragu.jpg', 0, 0, 0, 0, 4),

-- ANTIPASTI
(3, 'Bruschetta al Pomodoro', 'Bruschetta al Pomodoro',
 'Grilled country bread topped with ripe tomatoes, garlic, basil and olive oil.',
 'Pane di campagna grigliato con pomodori maturi, aglio, basilico e olio d''oliva.',
 8.00, 'bruschetta.jpg', 1, 0, 0, 0, 1),

(3, 'Caprese', 'Caprese',
 'Buffalo mozzarella, vine-ripened tomatoes, basil and a drizzle of extra virgin olive oil.',
 'Mozzarella di bufala, pomodori maturi, basilico e un filo di olio extravergine d''oliva.',
 11.00, 'caprese.jpg', 1, 0, 1, 0, 2),

(3, 'Arancini', 'Arancini',
 'Crispy Sicilian rice balls filled with ragù, peas and melted mozzarella.',
 'Crocchette di riso siciliane croccanti, ripiene di ragù, piselli e mozzarella filante.',
 9.00, 'arancini.jpg', 0, 0, 0, 0, 3),

-- SECONDI
(4, 'Saltimbocca alla Romana', 'Saltimbocca alla Romana',
 'Tender veal topped with prosciutto and sage, finished in a white wine butter sauce.',
 'Vitello tenero con prosciutto crudo e salvia, rifinito con burro e vino bianco.',
 24.00, 'saltimbocca.jpg', 0, 0, 1, 0, 1),

(4, 'Branzino al Forno', 'Branzino al Forno',
 'Whole oven-roasted sea bass with lemon, herbs and roasted potatoes.',
 'Branzino intero al forno con limone, erbe aromatiche e patate arrosto.',
 26.00, 'branzino.jpg', 0, 0, 1, 0, 2),

-- DOLCI
(5, 'Tiramisù', 'Tiramisù',
 'Our signature dessert: espresso-soaked savoiardi, mascarpone cream and a dusting of cocoa.',
 'Il nostro dolce signature: savoiardi imbevuti nell''espresso, crema al mascarpone e cacao in polvere.',
 8.00, 'tiramisu.jpg', 1, 0, 0, 1, 1),

(5, 'Panna Cotta', 'Panna Cotta',
 'Silky vanilla cream served with a wild berry sauce.',
 'Crema alla vaniglia vellutata servita con salsa ai frutti di bosco.',
 7.00, 'panna-cotta.jpg', 1, 0, 1, 0, 2),

(5, 'Cannoli Siciliani', 'Cannoli Siciliani',
 'Crisp pastry shells filled with sweet ricotta, chocolate chips and candied orange.',
 'Cialde croccanti ripiene di ricotta dolce, gocce di cioccolato e arancia candita.',
 8.00, 'cannoli.jpg', 1, 0, 0, 0, 3),

-- BEVANDE (no photos)
(6, 'Espresso', 'Caffè Espresso',
 'Strong, aromatic Italian espresso.',
 'Caffè espresso italiano forte e aromatico.',
 3.00, NULL, 1, 0, 1, 0, 1),

(6, 'Aperol Spritz', 'Aperol Spritz',
 'Aperol, prosecco and soda with a slice of orange.',
 'Aperol, prosecco e soda con una fetta d''arancia.',
 9.00, NULL, 1, 0, 1, 0, 2),

(6, 'Chianti Classico (glass)', 'Chianti Classico (calice)',
 'Tuscan red wine with notes of cherry and spice.',
 'Vino rosso toscano con note di ciliegia e spezie.',
 10.00, NULL, 1, 0, 1, 0, 3),

(6, 'San Pellegrino', 'San Pellegrino',
 'Italian sparkling mineral water, 750 ml.',
 'Acqua minerale frizzante italiana, 750 ml.',
 4.00, NULL, 1, 0, 1, 0, 4);

-- -----------------------------------------------------
-- Testimonials
-- -----------------------------------------------------
INSERT INTO testimonials (author_name, quote_en, quote_it, rating) VALUES
('Sarah M.',
 'The best carbonara I have had outside of Rome. The atmosphere is warm and the service made us feel like family.',
 'La migliore carbonara che abbia mangiato fuori Roma. Atmosfera calda e un servizio che ci ha fatto sentire come in famiglia.',
 5),
('David L.',
 'We celebrated our anniversary here. The pizza crust was perfect and the tiramisù was unforgettable.',
 'Abbiamo festeggiato qui il nostro anniversario. La pizza aveva un impasto perfetto e il tiramisù è stato indimenticabile.',
 5),
('Giulia R.',
 'Finally, authentic Italian food. The lasagna tastes exactly like my grandmother''s.',
 'Finalmente cucina italiana autentica. La lasagna sa esattamente come quella di mia nonna.',
 5),
('Karim H.',
 'Beautiful restaurant, wonderful wine list and very attentive staff. We will be back every month.',
 'Ristorante bellissimo, ottima carta dei vini e personale molto attento. Torneremo ogni mese.',
 5);

-- -----------------------------------------------------
-- Gallery images
-- -----------------------------------------------------
INSERT INTO gallery_images (filename, alt_en, alt_it, sort_order) VALUES
('gallery-01.jpg', 'Wood-fired pizza fresh from the oven', 'Pizza appena sfornata dal forno a legna', 1),
('gallery-02.jpg', 'Our elegant dining room', 'La nostra elegante sala da pranzo', 2),
('gallery-03.jpg', 'Fresh handmade pasta', 'Pasta fresca fatta a mano', 3),
('gallery-04.jpg', 'Chef preparing a dish in the kitchen', 'Lo chef prepara un piatto in cucina', 4),
('gallery-05.jpg', 'A selection of Italian wines', 'Una selezione di vini italiani', 5),
('gallery-06.jpg', 'Outdoor terrace at sunset', 'Terrazza all''aperto al tramonto', 6),
('gallery-07.jpg', 'Classic tiramisù dessert', 'Il classico dolce tiramisù', 7),
('gallery-08.jpg', 'Antipasti platter to share', 'Tagliere di antipasti da condividere', 8),
('gallery-09.jpg', 'Warm and welcoming restaurant interior', 'Interno caldo e accogliente del ristorante', 9);