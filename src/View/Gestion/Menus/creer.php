<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <meta name="description" content="Vite & Gourmand — Traiteur à Bordeaux. Créez vos menus facilement." />
    <title>Vite &amp; Gourmand — Créer un menu</title>

    <!-- Bootstrap CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- JS Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" defer></script>

    <!-- CSS perso -->
    <link rel="stylesheet" href="assets/css/home/home.css" />
    <link rel="stylesheet" href="assets/css/media_queries_page_accueil.css?v=2">
</head>

<body class="pt-5 bg-light">

<!-- FIL D'ARIANE / BOUTON RETOUR -->
<nav aria-label="breadcrumb" class="mb-3 p-4 mt-5">
    <ol class="breadcrumb breadcrumb-custom">
        <li class="breadcrumb-item">
            <a href="<?= \View\View::dashboardUrl() ?>"><i class="bi bi-arrow-left"></i> Retour</a>
        </li>
    </ol>
</nav>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h1 class="h3 mb-4 text-center">
                        <i class="bi bi-card-list me-2"></i>
                        Créer un menu
                    </h1>

                    <form method="post" action="?page=creer_un_menu" class="needs-validation" novalidate enctype="multipart/form-data">

                        <!-- Titre -->
                        <div class="mb-3">
                            <label class="form-label">Titre du menu</label>
                            <input type="text" name="titre" class="form-control" placeholder="Ex : Menu Gourmand" required>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Décrivez le menu..." required></textarea>
                        </div>

                        <fieldset class="border rounded-3 p-3 mb-3">
                            <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">
                                <i class="bi bi-card-checklist me-1"></i> Composition du menu
                            </legend>
                            <p class="form-text mt-0 mb-3">Sélectionnez au minimum une entrée, un plat et un dessert. Leurs images seront automatiquement utilisées dans le menu.</p>

                            <label class="form-label" for="plats-existants">Choisir un ou plusieurs plats existants</label>
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-8">
                                    <select id="plats-existants" class="form-select" multiple size="6" aria-describedby="aide-plats-existants">
                                <?php if (empty($platsDisponibles)): ?>
                                    <option disabled>Aucun plat existant pour le moment</option>
                                <?php else: ?>
                                    <?php foreach ($platsDisponibles as $platDisponible): ?>
                                        <?php $hasImagePlat = trim((string) $platDisponible->getImagePlat()) !== ''; ?>
                                        <option value="<?= (int) $platDisponible->getIdPlat() ?>" data-type="<?= htmlspecialchars($platDisponible->getTypePlat() ?? '') ?>" <?= $hasImagePlat ? '' : 'disabled' ?>>
                                            [<?= htmlspecialchars($platDisponible->getTypePlat() ?? '') ?>] <?= htmlspecialchars($platDisponible->getNomPlat() ?? '') ?><?= $hasImagePlat ? '' : ' — image manquante' ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <button id="ajouter-plats" type="button" class="btn btn-outline-primary w-100">
                                        <i class="bi bi-plus-circle me-1"></i> Ajouter au menu
                                    </button>
                                </div>
                            </div>
                            <p id="aide-plats-existants" class="form-text mb-2">Sélectionnez un ou plusieurs plats avec image, puis cliquez sur « Ajouter au menu ».</p>

                            <div class="border rounded-3 bg-light p-3 mb-3" aria-live="polite">
                                <div class="fw-semibold small mb-2"><i class="bi bi-list-check me-1"></i> Plats ajoutés à ce menu</div>
                                <div id="plats-ajoutes" class="d-flex flex-wrap gap-2">
                                    <span id="aucun-plat-ajoute" class="text-muted small">Aucun plat existant ajouté pour le moment.</span>
                                </div>
                            </div>

                        </fieldset>

                        <div class="row">
                            <!-- Thème -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Thème</label>
                                <input type="text" name="theme" class="form-control" placeholder="Ex : Italien, Brunch, Mariage">
                            </div>

                            <!-- Régime -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Régime</label>
                                <input type="text" name="regime" class="form-control" placeholder="Ex : Végétarien, Halal, Sans gluten">
                            </div>
                        </div>

                        <div class="row">
                            <!-- Nb min personnes -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre minimum de personnes</label>
                                <input type="number" name="nb_min_personne" class="form-control" min="1" required>
                            </div>

                            <!-- Prix -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prix par personne (€)</label>
                                <div class="input-group">
                                    <span class="input-group-text">€</span>
                                    <input type="number" step="0.01" name="prix_par_personne" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <!-- Conditions -->
                        <div class="mb-3">
                            <label class="form-label">Conditions</label>
                            <textarea name="conditions" class="form-control" rows="2" placeholder="Conditions particulières, délais, etc."></textarea>
                        </div>

                        <!-- Stock -->
                        <div class="mb-4">
                            <label class="form-label">Stock disponible</label>
                            <input type="number" name="stock_disponible" class="form-control" min="0" required>
                        </div>

                        <!-- Image du menu -->
                        <div class="mb-4">
                            <label class="form-label">Image principale</label>
                            <input type="file" name="image_menu" class="form-control" accept="image/*">
                            <div class="form-text">Formats acceptés : jpg, png, gif. Max 5 Mo.</div>
                        </div>


                        <!-- Boutons -->
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="<?= \View\View::dashboardUrl() ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Retour
                            </a>

                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-circle me-1"></i>
                                Créer le menu
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
// Cette petite interface transforme la liste de plats en une composition claire :
// seules les lignes ajoutées ci-dessous envoient les identifiants au PHP au submit.
(() => {
    const source = document.getElementById('plats-existants');
    const addButton = document.getElementById('ajouter-plats');
    const target = document.getElementById('plats-ajoutes');
    const emptyMessage = document.getElementById('aucun-plat-ajoute');
    if (!source || !addButton || !target || !emptyMessage) return;

    const updateEmptyMessage = () => {
        emptyMessage.classList.toggle('d-none', target.querySelectorAll('[data-plat-id]').length > 0);
    };

    addButton.addEventListener('click', () => {
        [...source.selectedOptions].forEach((option) => {
            const id = option.value;
            if (!id || target.querySelector(`[data-plat-id="${CSS.escape(id)}"]`)) return;

            const item = document.createElement('div');
            item.className = 'badge text-bg-white border text-dark d-inline-flex align-items-center gap-2 py-2 px-2';
            item.dataset.platId = id;

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'plats_existants[]';
            input.value = id;

            const label = document.createElement('span');
            label.textContent = option.textContent.trim();

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn-close ms-1';
            remove.setAttribute('aria-label', `Retirer ${option.textContent.trim()} du menu`);
            remove.addEventListener('click', () => {
                option.disabled = false;
                option.selected = false;
                item.remove();
                updateEmptyMessage();
            });

            item.append(input, label, remove);
            target.appendChild(item);
            option.disabled = true;
            option.selected = false;
        });
        updateEmptyMessage();
    });
})();
</script>

</body>
</html>
