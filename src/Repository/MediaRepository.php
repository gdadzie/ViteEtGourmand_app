<?php
declare(strict_types=1);

namespace Repository;

use PDO;
use Service\ImageOptimizer;

final class MediaRepository
{
    private bool $tableReady = false;
    private bool $galleryTableReady = false;

    public function __construct(private PDO $conn) {}

    public function save(string $resourceType, int $resourceId, string $filename, string $mimeType, string $content): void
    {
        $optimized = ImageOptimizer::optimize($content, $resourceType === 'profil');
        $mimeType = $optimized['mime_type'];
        $content = $optimized['content'];
        $this->ensureTable();
        $stmt = $this->conn->prepare(
            'INSERT INTO media_images (resource_type, resource_id, filename, mime_type, content)
             VALUES (:type, :id, :filename, :mime, :content)
             ON DUPLICATE KEY UPDATE filename = VALUES(filename), mime_type = VALUES(mime_type), content = VALUES(content), updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->bindValue(':type', $resourceType);
        $stmt->bindValue(':id', $resourceId, PDO::PARAM_INT);
        $stmt->bindValue(':filename', $filename);
        $stmt->bindValue(':mime', $mimeType);
        $stmt->bindValue(':content', $content, PDO::PARAM_LOB);
        $stmt->execute();
    }

    /** @return array{mime_type: string, content: string}|null */
    public function find(string $resourceType, int $resourceId): ?array
    {
        $this->ensureTable();
        $stmt = $this->conn->prepare(
            'SELECT mime_type, content FROM media_images WHERE resource_type = :type AND resource_id = :id'
        );
        $stmt->execute(['type' => $resourceType, 'id' => $resourceId]);
        $media = $stmt->fetch(PDO::FETCH_ASSOC);

        return $media ?: null;
    }

    public function delete(string $resourceType, int $resourceId): void
    {
        $this->ensureTable();
        $stmt = $this->conn->prepare('DELETE FROM media_images WHERE resource_type = :type AND resource_id = :id');
        $stmt->execute(['type' => $resourceType, 'id' => $resourceId]);
    }

    /** Enregistre ou remplace une des trois photos de composition d'un menu. */
    public function saveMenuGalleryImage(int $menuId, string $slot, string $filename, string $mimeType, string $content): void
    {
        $optimized = ImageOptimizer::optimize($content);
        $mimeType = $optimized['mime_type'];
        $content = $optimized['content'];
        $this->ensureGalleryTable();
        $stmt = $this->conn->prepare(
            'INSERT INTO menu_gallery_images (id_menu, gallery_slot, filename, mime_type, content)
             VALUES (:menu_id, :slot, :filename, :mime_type, :content)
             ON DUPLICATE KEY UPDATE filename = VALUES(filename), mime_type = VALUES(mime_type), content = VALUES(content), created_at = CURRENT_TIMESTAMP'
        );
        $stmt->bindValue(':menu_id', $menuId, PDO::PARAM_INT);
        $stmt->bindValue(':slot', $slot);
        $stmt->bindValue(':filename', $filename);
        $stmt->bindValue(':mime_type', $mimeType);
        $stmt->bindValue(':content', $content, PDO::PARAM_LOB);
        $stmt->execute();
    }

    /** @return array<int, array{id:int, filename:string, slot:string}> */
    public function findMenuGallery(int $menuId): array
    {
        $this->ensureGalleryTable();
        $stmt = $this->conn->prepare(
            "SELECT id_menu_gallery AS id, filename, gallery_slot AS slot
             FROM menu_gallery_images
             WHERE id_menu = :menu_id AND gallery_slot IN ('entree', 'plat', 'dessert')
             ORDER BY FIELD(gallery_slot, 'entree', 'plat', 'dessert')"
        );
        $stmt->execute(['menu_id' => $menuId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{mime_type:string, content:string}|null */
    public function findMenuGalleryImage(int $imageId): ?array
    {
        $this->ensureGalleryTable();
        $stmt = $this->conn->prepare('SELECT mime_type, content FROM menu_gallery_images WHERE id_menu_gallery = :id');
        $stmt->execute(['id' => $imageId]);
        $image = $stmt->fetch(PDO::FETCH_ASSOC);
        return $image ?: null;
    }

    public function deleteMenuGallery(int $menuId): void
    {
        $this->ensureGalleryTable();
        $stmt = $this->conn->prepare('DELETE FROM menu_gallery_images WHERE id_menu = :menu_id');
        $stmt->execute(['menu_id' => $menuId]);
    }

    /** Supprime seulement la photo de composition indiquée, sans toucher aux deux autres. */
    public function deleteMenuGallerySlot(int $menuId, string $slot): void
    {
        $this->ensureGalleryTable();
        $stmt = $this->conn->prepare('DELETE FROM menu_gallery_images WHERE id_menu = :menu_id AND gallery_slot = :slot');
        $stmt->execute(['menu_id' => $menuId, 'slot' => $slot]);
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) return;

        $this->conn->exec(
            'CREATE TABLE IF NOT EXISTS media_images (
                id_media INT AUTO_INCREMENT PRIMARY KEY,
                resource_type VARCHAR(20) NOT NULL,
                resource_id INT NOT NULL,
                filename VARCHAR(255) NOT NULL,
                mime_type VARCHAR(100) NOT NULL,
                content LONGBLOB NOT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_media_resource (resource_type, resource_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $this->tableReady = true;
    }

    private function ensureGalleryTable(): void
    {
        if ($this->galleryTableReady) return;
        $this->conn->exec(
            'CREATE TABLE IF NOT EXISTS menu_gallery_images (
                id_menu_gallery INT AUTO_INCREMENT PRIMARY KEY,
                id_menu INT NOT NULL,
                gallery_slot VARCHAR(20) NOT NULL,
                filename VARCHAR(255) NOT NULL,
                mime_type VARCHAR(100) NOT NULL,
                content LONGBLOB NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_menu_gallery (id_menu, id_menu_gallery),
                UNIQUE KEY uniq_menu_gallery_slot (id_menu, gallery_slot)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        // Migration automatique des anciennes galeries : les trois premières
        // photos deviennent Entrée, Plat et Dessert. Les anciennes photos en
        // trop restent conservées mais ne sont plus affichées dans la galerie.
        $columns = $this->conn->query("SHOW COLUMNS FROM menu_gallery_images LIKE 'gallery_slot'")->fetchAll(PDO::FETCH_ASSOC);
        if ($columns === []) {
            $this->conn->exec('ALTER TABLE menu_gallery_images ADD COLUMN gallery_slot VARCHAR(20) NULL AFTER id_menu');
            $rows = $this->conn->query('SELECT id_menu_gallery, id_menu FROM menu_gallery_images ORDER BY id_menu, id_menu_gallery')->fetchAll(PDO::FETCH_ASSOC);
            $slots = ['entree', 'plat', 'dessert'];
            $positions = [];
            $assign = $this->conn->prepare('UPDATE menu_gallery_images SET gallery_slot = :slot WHERE id_menu_gallery = :id');
            foreach ($rows as $row) {
                $menuId = (int) $row['id_menu'];
                $position = $positions[$menuId] ?? 0;
                if (isset($slots[$position])) {
                    $assign->execute(['slot' => $slots[$position], 'id' => (int) $row['id_menu_gallery']]);
                }
                $positions[$menuId] = $position + 1;
            }
            $this->conn->exec('ALTER TABLE menu_gallery_images ADD UNIQUE KEY uniq_menu_gallery_slot (id_menu, gallery_slot)');
        }
        $this->galleryTableReady = true;
    }
}
