<main class="container my-4 my-md-5">

    <nav class="mb-4">
        <a href="<?= \View\View::dashboardUrl() ?>" class="back-link">
            <i class="bi bi-arrow-left"></i> Retour au tableau de bord
        </a>
    </nav>

    <article class="menu-card">

        <!-- IMAGE -->
        <section class="menu-media">

            <img src="<?= htmlspecialchars($imagePath) ?>"
                 alt="Photo du menu <?= htmlspecialchars($menu->getTitre()) ?>"
                 class="menu-img" loading="lazy">

            <div class="top-badges">
                <span class="badge-theme"><i class="bi bi-palette me-1"></i> <?= htmlspecialchars($menu->getTheme()) ?></span>
                <span class="badge-soft"><i class="bi bi-check2-circle me-1"></i> <?= htmlspecialchars($menu->getRegime()) ?></span>
            </div>

            <div class="price-pill">
                <?= number_format($menu->getPrixParPersonne(), 2, ',', ' ') ?> € <span>/ personne</span>
            </div>

        </section>

        <!-- CONTENT -->
        <section class="content">

            <h1><?= htmlspecialchars($menu->getTitre()) ?></h1>

            <p class="menu-desc">
                <?= nl2br(htmlspecialchars($menu->getDescription())) ?>
            </p>

            <div class="divider"></div>



            <!-- INFOS + COMMANDE -->
            <section class="row g-3 mb-3">

                <!-- INFOS -->
                <div class="col-12 col-md-7">
                    <div class="info-card h-100">

                        <?php
                        $details = [
                                ["bi-people-fill", "Nombre minimum de personnes", $menu->getNbMinPersonne()],
                                ["bi-box-seam", "Stock disponible", $menu->getStockDisponible()],
                                ["bi-palette", "Thème", $menu->getTheme()],
                                ["bi-leaf", "Régime", $menu->getRegime()]
                        ];
                        ?>

                        <?php foreach ($details as [$icon, $label, $value]): ?>
                            <div class="info-item">
                                <span class="info-icon"><i class="bi <?= $icon ?>"></i></span>
                                <div>
                                    <div class="info-label"><?= $label ?></div>
                                    <div class="info-value"><?= htmlspecialchars($value) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>

                <!-- PRIX + COMMANDE -->
                <div class="col-12 col-md-5">

                    <?php $prixTotalMin = $menu->getPrixParPersonne() * $menu->getNbMinPersonne(); ?>

                    <aside class="info-card h-100 d-flex flex-column justify-content-between">

                        <div>

                            <div class="info-label">Tarif</div>

                            <div class="price-value">
                                <i class="bi bi-currency-euro"></i>
                                <?= number_format($menu->getPrixParPersonne(), 2, ',', ' ') ?>
                            </div>

                            <p class="text-muted mb-0">par personne</p>

                            <div class="mt-2 text-muted small">
                                <i class="bi bi-calculator"></i>
                                Total minimum (<?= (int)$menu->getNbMinPersonne() ?> pers) :
                                <strong><?= number_format($prixTotalMin, 2, ',', ' ') ?> €</strong>
                            </div>

                        </div>

                        <?php if (!isset($_SESSION['id_role']) || (int) $_SESSION['id_role'] === 1): ?>
                            <form method="POST" action="index.php?page=commander_menu">
                                <input type="hidden" name="id" value="<?= (int)$menu->getIdMenu() ?>">

                                <button class="btn btn-order btn-sm w-100 py-2">
                                    <i class="bi bi-cart-plus me-1"></i>
                                    Commander
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-light border small mb-0 text-center">
                                <i class="bi bi-info-circle me-1"></i> La commande est réservée aux clients.
                            </div>
                        <?php endif; ?>

                    </aside>

                </div>

            </section>

            <!-- CONDITIONS -->
            <?php if ($menu->getConditions()): ?>
                <section class="alert conditions mb-0">
                    <h2 class="fw-bold mb-1">
                        <i class="bi bi-info-circle me-1"></i> Conditions
                    </h2>
                    <p class="text-muted mb-0">
                        <?= nl2br(htmlspecialchars($menu->getConditions())) ?>
                    </p>
                </section>
            <?php endif; ?>

        </section>

        <?php if (!empty($menuPlats)): ?>
            <section class="menu-gallery px-3 px-md-4 pb-4" aria-label="Composition du menu en images">
                <h2 class="h5 mb-3">Composition du menu</h2>
                <div class="row g-3">
                        <?php foreach ($menuPlats as $plat): ?>
                            <?php
                            $labelGalerie = ['entree' => 'Entrée', 'plat' => 'Plat', 'dessert' => 'Dessert'][$plat->getTypePlat() ?? ''] ?? 'Plat';
                            $hasImage = (string) ($plat->getImagePlat() ?? '') !== '';
                            ?>
                            <div class="col-6 col-md-4">
                                <?php if ($hasImage): ?>
                                    <a href="/index.php?page=media_image&amp;type=plat&amp;id=<?= (int) $plat->getIdPlat() ?>&amp;name=<?= rawurlencode((string) $plat->getImagePlat()) ?>" target="_blank" rel="noopener">
                                        <img class="menu-gallery-image" src="/index.php?page=media_image&amp;type=plat&amp;id=<?= (int) $plat->getIdPlat() ?>&amp;name=<?= rawurlencode((string) $plat->getImagePlat()) ?>" alt="<?= $labelGalerie ?> : <?= htmlspecialchars((string) $plat->getNomPlat()) ?>" loading="lazy">
                                    </a>
                                <?php endif; ?>
                                <span class="small fw-semibold d-block mt-1 text-center"><?= $labelGalerie ?> · <?= htmlspecialchars((string) $plat->getNomPlat()) ?></span>
                            </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    </article>

</main>
