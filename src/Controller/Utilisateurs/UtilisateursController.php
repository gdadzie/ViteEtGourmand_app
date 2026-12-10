<?php

namespace Controller\Utilisateurs;

use Entity\Utilisateurs;
use PDO;
use Repository\UtilisateursRepository;
use Repository\VillesRepository;
use Repository\MediaRepository;

class UtilisateursController
{
    private UtilisateursRepository $repo;
    private VillesRepository $villesRepo;
    private MediaRepository $mediaRepository;

    // =========================================================
    // CONSTRUCTEUR
    // =========================================================
    public function __construct(PDO $conn)
    {
        $this->repo = new UtilisateursRepository($conn);
        $this->villesRepo = new VillesRepository($conn);
        $this->mediaRepository = new MediaRepository($conn);
    }

    // =========================================================
    // READ - LISTE UTILISATEURS
    // =========================================================
    public function readAllUtilisateurs()
    {
        $this->requireAuth();

        if (!in_array((int)($_SESSION['id_role'] ?? 0), [2, 3])) {
            $_SESSION['error'] = "Accès interdit";
            $this->redirect('home');
        }

        $utilisateurs = $this->repo->readAll();

        require __DIR__ . '/../../View/Admin/Utilisateurs/liste.php';

        return $utilisateurs;
    }

    // =========================================================
    // READ - AFFICHER UN UTILISATEUR PAR SON ID
    // =========================================================
    public function readUtilisateurById(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['id_utilisateur'])) {
            $_SESSION['error'] = "Connexion requise";
            header('Location: index.php?page=connexion');
            exit;
        }

        $id = (int)$_SESSION['id_utilisateur'];

        $utilisateur = $this->repo->readById($id);

        if (!$utilisateur) {
            $_SESSION['error'] = "Utilisateur introuvable";
            header('Location: index.php?page=home');
            exit;
        }

        $villes = $this->villesRepo->findAll();
        $hasProfilePhoto = $this->mediaRepository->find('profil', $id) !== null;

        require __DIR__ . '/../../View/Account/profil_legacy.php';
    }

    // =========================================================
    // UPDATE - METTRE A JOUR UN UTILISATEUR
    // =========================================================
    public function updateUtilisateur(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=espace_utilisateur');
            exit;
        }

        if (!isset($_SESSION['id_utilisateur'])) {
            $_SESSION['error'] = "Connexion requise";
            header('Location: index.php?page=connexion');
            exit;
        }

        $id = (int)$_SESSION['id_utilisateur'];

        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $numero_rue = trim($_POST['numero_rue'] ?? '');
        $nom_rue = trim($_POST['nom_rue'] ?? '');
        $code_postal = trim($_POST['code_postal'] ?? '');
        $id_ville = (int) ($_POST['id_ville'] ?? 0);

        if ($prenom === '' || $nom === '' || $email === '') {
            $_SESSION['error'] = "Prénom, nom et email sont obligatoires";
            header('Location: index.php?page=profil');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "L'adresse email n'est pas valide";
            header('Location: index.php?page=profil');
            exit;
        }

        if ($id_ville <= 0 || !$this->villesRepo->findById($id_ville)) {
            $_SESSION['error'] = "Veuillez sélectionner une ville valide";
            header('Location: index.php?page=profil');
            exit;
        }

        $emailOwner = $this->repo->readByEmail($email);
        if ($emailOwner && $emailOwner->getIdUtilisateur() !== $id) {
            $_SESSION['error'] = "Cette adresse email est déjà utilisée";
            header('Location: index.php?page=profil');
            exit;
        }

        try {
            $ok = $this->repo->updateUtilisateur(
                $id,
                $prenom,
                $nom,
                $email,
                $telephone,
                $numero_rue,
                $nom_rue,
                (int) $code_postal,
                $id_ville
            );
            $this->updateProfilePhoto($id);
        } catch (\Throwable $exception) {
            error_log('Mise à jour du profil impossible : ' . $exception->getMessage());
            $_SESSION['error'] = $exception instanceof \InvalidArgumentException
                ? $exception->getMessage()
                : 'La mise à jour du profil a échoué. Vérifiez la configuration serveur et réessayez.';
            header('Location: index.php?page=profil');
            exit;
        }

        if ($ok) {
            $_SESSION['success'] = "Profil mis à jour avec succès";
        } else {
            $_SESSION['error'] = "Erreur lors de la mise à jour";
        }

        header('Location: index.php?page=profil');
        exit;
    }

    /** Enregistre, remplace ou supprime la photo facultative du compte connecté. */
    private function updateProfilePhoto(int $userId): void
    {
        $file = $_FILES['photo_profil'] ?? null;
        $remove = isset($_POST['supprimer_photo_profil']);

        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($remove) {
                $this->mediaRepository->delete('profil', $userId);
                $_SESSION['has_profile_photo'] = false;
            }
            return;
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            throw new \InvalidArgumentException("La photo de profil n'a pas pu être envoyée.");
        }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new \InvalidArgumentException('La photo de profil ne doit pas dépasser 2 Mo.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            throw new \InvalidArgumentException('Choisissez une image JPG, PNG ou WebP.');
        }
        $content = file_get_contents($file['tmp_name']);
        if ($content === false) {
            throw new \InvalidArgumentException("La photo de profil n'a pas pu être lue.");
        }

        $this->mediaRepository->save('profil', $userId, 'profil_' . uniqid('', true) . '.' . $extensions[$mime], $mime, $content);
        $_SESSION['has_profile_photo'] = true;
    }

    // =========================================================
    // UPDATE - ACTIVER / DÉSACTIVER UTILISATEUR
    // =========================================================
    public function activateUtilisateur()
    {
        if ((int) ($_SESSION['id_role'] ?? 0) !== 3) {
            http_response_code(403);
            exit('Accès interdit');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=liste_des_utilisateurs');
            exit;
        }

        if (empty($_POST['id']) || !isset($_POST['est_actif'])) {
            $_SESSION['error'] = "Données manquantes";
            header('Location: index.php?page=liste_des_utilisateurs');
            exit;
        }

        $id = (int) $_POST['id'];
        $estActif = (int) $_POST['est_actif'];

        $u = new Utilisateurs();
        $u->setIdUtilisateur($id);
        $u->setEstActif($estActif);

        if ($this->repo->update($u)) {
            $_SESSION['success'] = "Statut de l'utilisateur mis à jour";
        } else {
            $_SESSION['error'] = "Modification impossible";
        }

        header('Location: index.php?page=liste_des_utilisateurs');
        exit;
    }

    // =========================================================
    // DELETE - SUPPRIMER UN UTILISATEUR PAR SON ID
    // =========================================================
    public function deleteUtilisateurById()
    {
        if ((int) ($_SESSION['id_role'] ?? 0) !== 3) {
            http_response_code(403);
            exit('Accès interdit');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=liste_des_utilisateurs');
            exit;
        }

        if (empty($_POST['id'])) {
            $_SESSION['error'] = "ID de l'utilisateur manquant";
            header('Location: index.php?page=liste_des_utilisateurs');
            exit;
        }

        $id = (int) $_POST['id'];

        if ($this->repo->delete($id)) {
            $_SESSION['success'] = "Utilisateur supprimé avec succès";
        } else {
            $_SESSION['error'] = "Utilisateur introuvable";
        }

        header('Location: index.php?page=liste_des_utilisateurs');
        exit;
    }
}
