-- Script SQL pour ajouter la colonne image_url à la table posts
-- Ce script ajoute la colonne image_url pour stocker l'URL de l'image associée à un post

ALTER TABLE posts 
ADD COLUMN image_url VARCHAR(500) NULL DEFAULT NULL 
AFTER content;

-- Commentaire sur la colonne
ALTER TABLE posts 
MODIFY COLUMN image_url VARCHAR(500) NULL DEFAULT NULL COMMENT 'URL de l''image associée au post';
