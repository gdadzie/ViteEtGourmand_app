<?php
declare(strict_types=1);

// CLI uniquement. La sauvegarde contient les originaux : jamais dans public/ ou Git.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/Config/Database.php';
require dirname(__DIR__) . '/src/Service/ImageOptimizer.php';

$mode = $argv[1] ?? '';
$directory = $argv[2] ?? '';
if (!in_array($mode, ['--prepare', '--apply'], true) || $directory === '') {
    fwrite(STDERR, "Usage: php scripts/optimize_stored_images.php --prepare|--apply BACKUP_DIRECTORY\n");
    exit(1);
}
$db = Config\Database::getConnection();
$tables = ['media_images' => 'id_media', 'menu_gallery_images' => 'id_menu_gallery'];
if ($mode === '--prepare') {
    if (file_exists($directory)) throw new RuntimeException('Utilisez un nouveau dossier de sauvegarde.');
    if (!mkdir($directory, 0700, true)) throw new RuntimeException('Sauvegarde impossible.');
    $manifest = [];
    foreach ($tables as $table => $key) {
        if (!$db->query("SHOW TABLES LIKE '$table'")->fetchColumn()) continue;
        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        $manifest[$table] = [];
        foreach ($rows as $row) {
            $id = (int) $row[$key];
            $original = $row['content'];
            $row['content'] = base64_encode($original);
            $backup = json_encode($row, JSON_THROW_ON_ERROR);
            $file = "$directory/$table-$id.json";
            if (file_put_contents($file, $backup, LOCK_EX) !== strlen($backup)) throw new RuntimeException('Sauvegarde incomplète.');
            $saved = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            if (base64_decode($saved['content'], true) !== $original) throw new RuntimeException('Vérification de sauvegarde échouée.');
            $optimized = Service\ImageOptimizer::optimize($original, ($row['resource_type'] ?? '') === 'profil');
            if (strlen($optimized['content']) > strlen($original)) throw new RuntimeException('Image plus lourde après optimisation.');
            if (file_put_contents("$directory/$table-$id.optimized", $optimized['content']) !== strlen($optimized['content'])) throw new RuntimeException('Écriture de la photo optimisée échouée.');
            $manifest[$table][] = ['id'=>$id, 'original_sha256'=>hash('sha256', $original), 'optimized_sha256'=>hash('sha256', $optimized['content']), 'mime_type'=>$optimized['mime_type'], 'before'=>strlen($original), 'after'=>strlen($optimized['content'])];
            echo "$table #$id: ", strlen($original), ' -> ', strlen($optimized['content']), " bytes\n";
        }
    }
    $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (file_put_contents("$directory/manifest.json", $json, LOCK_EX) !== strlen($json)) throw new RuntimeException('Manifeste incomplet.');
    echo "Sauvegarde et images optimisées vérifiées. Aucune modification de la base.\n";
    exit;
}

$manifest = json_decode(file_get_contents("$directory/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
$db->beginTransaction();
try {
    foreach ($manifest as $table => $rows) {
        if (!isset($tables[$table])) throw new RuntimeException('Table invalide.');
        $key = $tables[$table];
        foreach ($rows as $entry) {
            $id = (int) $entry['id'];
            $original = json_decode(file_get_contents("$directory/$table-$id.json"), true, 512, JSON_THROW_ON_ERROR);
            $optimized = file_get_contents("$directory/$table-$id.optimized");
            if (hash('sha256', base64_decode($original['content'], true)) !== $entry['original_sha256'] || hash('sha256', $optimized) !== $entry['optimized_sha256']) throw new RuntimeException('Sauvegarde ou optimisation altérée.');
            if ($entry['original_sha256'] === $entry['optimized_sha256']) continue;
            $read = $db->prepare("SELECT content FROM `$table` WHERE `$key` = ? FOR UPDATE");
            $read->execute([$id]);
            $current = $read->fetchColumn();
            if ($current === false || hash('sha256', $current) !== $entry['original_sha256']) throw new RuntimeException('Image modifiée depuis la sauvegarde. Préparez une nouvelle sauvegarde.');
            $write = $db->prepare("UPDATE `$table` SET content = :content, mime_type = :mime WHERE `$key` = :id");
            $write->bindValue(':content', $optimized, PDO::PARAM_LOB);
            $write->bindValue(':mime', $entry['mime_type']);
            $write->bindValue(':id', $id, PDO::PARAM_INT);
            $write->execute();
            $read->execute([$id]);
            if (hash('sha256', $read->fetchColumn()) !== $entry['optimized_sha256']) throw new RuntimeException('Vérification après écriture échouée.');
            echo "$table #$id optimisée et vérifiée.\n";
        }
    }
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
echo "Optimisation terminée. Originaux conservés dans le dossier de sauvegarde.\n";
