-- Card Game Database Setup
-- Run this script to initialize the database

CREATE DATABASE IF NOT EXISTS cardgame CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE cardgame;

DROP TABLE IF EXISTS cards;

CREATE TABLE cards (
    id           INT          NOT NULL AUTO_INCREMENT,
    name         VARCHAR(100) NOT NULL,
    image_url    VARCHAR(255) NOT NULL,
    attack_type  VARCHAR(50)  NOT NULL,
    attack_power INT          NOT NULL,
    level        INT          NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cards (name, image_url, attack_type, attack_power, level) VALUES
('Inferno Drake',    'https://placehold.co/200x280/e74c3c/fff?text=Inferno+Drake',    'Fire',      85, 5),
('Frost Wraith',     'https://placehold.co/200x280/3498db/fff?text=Frost+Wraith',     'Ice',       70, 4),
('Thunder Wolf',     'https://placehold.co/200x280/f39c12/fff?text=Thunder+Wolf',     'Lightning', 60, 3),
('Shadow Stalker',   'https://placehold.co/200x280/8e44ad/fff?text=Shadow+Stalker',   'Dark',      75, 4),
('Iron Golem',       'https://placehold.co/200x280/7f8c8d/fff?text=Iron+Golem',       'Earth',     90, 5),
('Sea Serpent',      'https://placehold.co/200x280/1abc9c/fff?text=Sea+Serpent',      'Water',     65, 3),
('Wind Dancer',      'https://placehold.co/200x280/2ecc71/fff?text=Wind+Dancer',      'Wind',      55, 2),
('Lava Titan',       'https://placehold.co/200x280/e67e22/fff?text=Lava+Titan',       'Fire',      95, 6),
('Crystal Sage',     'https://placehold.co/200x280/9b59b6/fff?text=Crystal+Sage',     'Magic',     80, 5),
('Stone Crusher',    'https://placehold.co/200x280/95a5a6/fff?text=Stone+Crusher',    'Earth',     78, 4),
('Phantom Blade',    'https://placehold.co/200x280/2c3e50/fff?text=Phantom+Blade',    'Dark',      68, 3),
('Storm Eagle',      'https://placehold.co/200x280/5dade2/fff?text=Storm+Eagle',      'Lightning', 72, 4);
