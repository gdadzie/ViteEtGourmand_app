<?php

namespace Service\Menus;

use Entity\Menus;
use Entity\Plats;
use Repository\MediaRepository;
use Repository\MenusRepository;
use Repository\PlatsRepository;

class MenusService
{
    private MenusRepository $menusRepo;
    private PlatsRepository $platsRepo;
    private MediaRepository $mediaRepo;

    public function __construct(MenusRepository $menusRepo, PlatsRepository $platsRepo, MediaRepository $mediaRepo)
    {
        $this->menusRepo = $menusRepo;
        $this->platsRepo = $platsRepo;
        $this->mediaRepo = $mediaRepo;
    }

    //=======================================================================
    // 0 - INDEX
    //=======================================================================
    public function index()
    {
        return $this->menusRepo->readAll();
    }

    public function getPlatsDisponibles(): array
    {
        return $this->platsRepo->findAll();
    }

    //=======================================================================
    // 1 - CREATE
    //=======================================================================
    public function createMenu(array $data, array $files)
    {
        $platsExistants = $this->platsRepo->findByIds($data['plats_existants'] ?? []);
        $typesSelectionnes = [];
        foreach ($platsExistants as $platExistant) {
            if (trim((string) $platExistant->getImagePlat()) === '') {
                throw new \Exception('Le plat « ' . $platExistant->getNomPlat() . ' » doit avoir une image avant d’être ajouté à un menu.');
            }
            $typesSelectionnes[$platExistant->getTypePlat()] = true;
        }

        if (!isset($typesSelectionnes['entree'], $typesSelectionnes['plat'], $typesSelectionnes['dessert'])) {
            throw new \Exception('La composition doit contenir une entree, un plat et un dessert.');
        }

        $menu = new Menus();
        $menu->setTitre(trim($data['titre'] ?? ''));
        $menu->setDescription(trim($data['description'] ?? ''));
        $menu->setTheme(trim($data['theme'] ?? ''));
        $menu->setRegime(trim($data['regime'] ?? ''));
        $menu->setNbMinPersonne((int)($data['nb_min_personne'] ?? 0));
        $menu->setPrixParPersonne((float)($data['prix_par_personne'] ?? 0));
        $menu->setConditions(trim($data['conditions'] ?? ''));
        $menu->setStockDisponible((int)($data['stock_disponible'] ?? 0));
        $menu->setDateCreation(date('Y-m-d H:i:s'));

        $imageNom = null;
        $imageMime = null;
        $imageContent = null;

        if (
            isset($files['image_menu']) &&
            $files['image_menu']['error'] === UPLOAD_ERR_OK &&
            !empty($files['image_menu']['tmp_name'])
        ) {

            $dossierUploads = ROOT . '/public/uploads/';

            if (!is_dir($dossierUploads)) {
                mkdir($dossierUploads, 0755, true);
            }

            $tmp = $files['image_menu']['tmp_name'];
            $size = (int)$files['image_menu']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);

            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$mime]) || $size > 5 * 1024 * 1024) {
                throw new \Exception("Format ou taille d'image invalide");
            }

            $ext = $allowedMimes[$mime];
            $imageNom = uniqid('menu_', true) . '.' . $ext;

            $cheminFinal = $dossierUploads . $imageNom;

            if (!move_uploaded_file($tmp, $cheminFinal)) {
                throw new \Exception("Erreur upload image");
            }

            $imageMime = $mime;
            $imageContent = file_get_contents($cheminFinal) ?: null;
        }

        $menu->setImage($imageNom);

        if (!$this->menusRepo->create($menu)) {
            return false;
        }

        if ($imageNom !== null && $imageMime !== null && $imageContent !== null) {
            $this->mediaRepo->save('menu', (int) $menu->getIdMenu(), $imageNom, $imageMime, $imageContent);
        }
        foreach ($platsExistants as $platExistant) {
            if (!$this->platsRepo->attachToMenu($menu->getIdMenu(), (int) $platExistant->getIdPlat())) {
                throw new \Exception('Impossible d\'ajouter un plat existant au menu.');
            }
        }

        return true;
    }

    //=======================================================================
    // 2 - READ LIST
    //=======================================================================
    public function readMenus(array $filters = [])
    {
        $hasFilters =
            !empty($filters['prix_max']) ||
            !empty($filters['theme']) ||
            !empty($filters['regime']) ||
            !empty($filters['nb_min_personne']);

        return $hasFilters
            ? $this->menusRepo->readByFiltre($filters)
            : $this->menusRepo->readAll();
    }

    //=======================================================================
    // 3 - DETAIL
    //=======================================================================
    public function readDetailMenu(int $id)
    {
        if ($id <= 0) {
            return null;
        }

        return $this->menusRepo->readById($id);
    }

    /** @return array<int, array{id:int, filename:string}> */
    public function getGalleryImages(int $menuId): array
    {
        return $this->mediaRepo->findMenuGallery($menuId);
    }

    /** Les trois visuels du menu sont ceux des plats sélectionnés. */
    public function getMenuPlats(int $menuId): array
    {
        return $this->platsRepo->findByMenuId($menuId);
    }

    //=======================================================================
    // 4 - UPDATE (CORRIGÉ)
    //=======================================================================
    public function updateMenu(int $id, array $data, array $files)
    {
        if ($id <= 0) {
            return false;
        }

        $currentMenu = $this->menusRepo->readById($id);

        if (!$currentMenu) {
            throw new \Exception("Menu introuvable");
        }

        $menu = new Menus();

        $menu->setIdMenu($id);
        $menu->setTitre(trim($data['titre'] ?? ''));
        $menu->setDescription(trim($data['description'] ?? ''));
        $menu->setTheme(trim($data['theme'] ?? ''));
        $menu->setRegime(trim($data['regime'] ?? ''));
        $menu->setNbMinPersonne((int)($data['nb_min_personne'] ?? 0));
        $menu->setPrixParPersonne((float)($data['prix_par_personne'] ?? 0));
        $menu->setConditions(trim($data['conditions'] ?? ''));
        $menu->setStockDisponible((int)($data['stock_disponible'] ?? 0));

        $dossierUploads = ROOT . '/public/uploads/';

        if (!is_dir($dossierUploads)) {
            mkdir($dossierUploads, 0755, true);
        }

        // On garde l'image actuelle par défaut
        $imageNom = $currentMenu->getImage() ?? '';
        $imageMime = null;
        $imageContent = null;

        // Une nouvelle image a été envoyée
        if (
            isset($files['image_menu']) &&
            $files['image_menu']['error'] === UPLOAD_ERR_OK &&
            !empty($files['image_menu']['tmp_name'])
        ) {

            $tmp = $files['image_menu']['tmp_name'];
            $size = (int)$files['image_menu']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);

            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$mime])) {
                throw new \Exception("Format d'image invalide.");
            }

            if ($size > 5 * 1024 * 1024) {
                throw new \Exception("L'image dépasse 5 Mo.");
            }

            $extension = $allowedMimes[$mime];
            $imageNom = uniqid('menu_', true) . '.' . $extension;

            $cheminFinal = $dossierUploads . $imageNom;

            if (!move_uploaded_file($tmp, $cheminFinal)) {
                throw new \Exception("Impossible d'enregistrer l'image.");
            }

            $imageMime = $mime;
            $imageContent = file_get_contents($cheminFinal) ?: null;

            // Suppression de l'ancienne image
            if (!empty($currentMenu->getImage())) {
                $ancienneImage = $dossierUploads . $currentMenu->getImage();

                if (file_exists($ancienneImage)) {
                    unlink($ancienneImage);
                }
            }
        }

        $menu->setImage($imageNom);
        $menu->setDateModification(date('Y-m-d H:i:s'));

        $updated = $this->menusRepo->update($menu);
        if ($updated && $imageMime !== null && $imageContent !== null) {
            $this->mediaRepo->save('menu', $id, $imageNom, $imageMime, $imageContent);
        }
        return $updated;
    }

    //=======================================================================
    // 5 - DELETE
    //=======================================================================
    public function deleteMenu(int $id)
    {
        if ($id <= 0) {
            return false;
        }

        $deleted = $this->menusRepo->delete($id);
        if ($deleted) {
            $this->mediaRepo->delete('menu', $id);
            $this->mediaRepo->deleteMenuGallery($id);
        }

        return $deleted;
    }

    /** Enregistre les trois photos nommées de la galerie : entrée, plat et dessert. */
    private function storeGalleryUploads(int $menuId, array $galleryFiles): void
    {
        if (empty($galleryFiles['name']) || !is_array($galleryFiles['name'])) return;

        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        foreach (['entree', 'plat', 'dessert'] as $slot) {
            if (($galleryFiles['error'][$slot] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if (($galleryFiles['error'][$slot] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($galleryFiles['tmp_name'][$slot])) {
                throw new \Exception('Une image de galerie n’a pas pu être envoyée.');
            }

            $tmp = (string) $galleryFiles['tmp_name'][$slot];
            $size = (int) ($galleryFiles['size'][$slot] ?? 0);
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);
            if (!isset($allowedMimes[$mime]) || $size <= 0 || $size > 5 * 1024 * 1024) {
                throw new \Exception('Chaque image de galerie doit être au format JPG, PNG, GIF ou WEBP et peser 5 Mo maximum.');
            }

            $content = file_get_contents($tmp);
            if ($content === false) throw new \Exception('Lecture impossible d’une image de galerie.');
            $filename = uniqid('menu_gallery_', true) . '.' . $allowedMimes[$mime];
            $this->mediaRepo->saveMenuGalleryImage($menuId, $slot, $filename, $mime, $content);
        }
    }

    /** Traite les cases de suppression choisies depuis le formulaire de modification. */
    private function deleteRequestedGalleryImages(int $menuId, mixed $requestedSlots): void
    {
        if (!is_array($requestedSlots)) return;
        foreach (['entree', 'plat', 'dessert'] as $slot) {
            if (in_array($slot, $requestedSlots, true)) {
                $this->mediaRepo->deleteMenuGallerySlot($menuId, $slot);
            }
        }
    }
}
