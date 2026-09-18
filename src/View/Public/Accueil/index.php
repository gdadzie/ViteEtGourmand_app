<header class="hero">
    <div class="hero-content">
        <div class="mb-2 d-flex align-items-center justify-content-center">
            <span class="brand-dot"></span>
            <span class="fw-semibold" style="color:rgba(255,255,255,.9)">Traiteur • Bordeaux</span>
        </div>

        <h1 class="titre-h1">Vite &amp; Gourmand</h1>
        <p>Des menus savoureux pour tous vos événements</p>

        <div class="hero-badges">
            <span class="hero-chip"><i class="bi bi-award"></i> +25 ans d’expérience</span>
            <span class="hero-chip"><i class="bi bi-truck"></i> Commandes en ligne</span>
            <span class="hero-chip"><i class="bi bi-heart"></i> Fait avec passion</span>
        </div>
    </div>
</header>

<main class="container-fluid">

    <!-- QUI SOMMES-NOUS -->
    <section class="row g-4 align-items-center justify-content-center px-2 px-md-4 py-4">

        <div class="col-12 col-md-3 align-self-start mt-5">
            <img class="frame-img about-image" src="assets/images/images/menu_noel_2.jpg" alt="Menu Noël">
        </div>
        <div class="col-12 col-md-3 align-self-end mt-5">
            <img class="frame-img about-image" src="assets/images/images/menu_noel_1.jpg" alt="Menu Noël">
        </div>

        <div class="col-12 col-md-6">
            <div class="mt-5">
                <h2 class="h-title mb-3 ">Qui sommes-nous ?</h2>

                <p class="  mb-2">
                    Depuis plus de 25 ans, Vite & Gourmand accompagne vos moments importants avec une cuisine savoureuse, généreuse et de qualité.
                    Basée à Bordeaux, notre entreprise familiale met tout son savoir-faire au service de vos événements privés ou professionnels.
                </p>

                <p class="  mb-2">
                    Nous créons des menus sur mesure pour Noël, Pâques, anniversaires, mariages ou toute autre célébration.
                    Chaque plat est préparé avec passion, pour garantir fraîcheur, goût et présentation irréprochable.
                </p>

                <p class="  mb-3">
                    Grâce à notre application web, vous pouvez consulter facilement tous nos menus, filtrer vos choix selon vos envies,
                    et passer vos commandes directement en ligne. Toutes les informations sur les plats, les régimes alimentaires et les conditions
                    de commande sont disponibles pour préparer vos événements en toute sérénité.
                </p>

                <button class="btn btn-outline-brand">
                    En savoir plus <i class="bi bi-chevron-right ms-1"></i>
                </button>
            </div>
        </div>

    </section>

    <hr class="section-divider">

    <!-- ÉQUIPE -->
    <section class="section-slab bg-tint team-section">
        <div class="container px-2 px-md-4 text-center">

            <h3 class="h-title mb-4 titre-h3">Notre Équipe Gourmand</h3>

            <div class="row justify-content-center g-4">

                <div class="col-12 col-sm-6 col-lg-4">
                    <article class="team-bubble">
                        <div class="team-speech-bubble">
                            <h4>José Almeida</h4>
                            <p><i class="bi bi-briefcase me-1"></i>Co-fondateur &amp; Directeur Général</p>
                        </div>
                        <div class="team-bubble__portrait">
                            <img src="assets/images/avatars/jose-pdg-vite-et-gourmand.jpg"
                                 class="team-photo"
                                 alt="Portrait de José Almeida">
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                    <article class="team-bubble">
                        <div class="team-speech-bubble">
                            <h4>Julie Fernandes</h4>
                            <p><i class="bi bi-egg-fried me-1"></i>Co-fondatrice &amp; Directrice Culinaire</p>
                        </div>
                        <div class="team-bubble__portrait">
                            <img src="assets/images/avatars/julie-pdg-vite-et-gourmand.jpg"
                                 class="team-photo"
                                 alt="Portrait de Julie Fernandes">
                        </div>
                    </article>
                </div>

            </div>

        </div>
    </section>

    <hr class="section-divider">

    <!-- AVIS -->
    <section class="section-slab">
        <div class="container px-2 px-md-4">

            <h2 class="text-center h-title mb-4">
                Avis de nos clients
            </h2>

            <div class="row g-4 mt-4 justify-content-center">

                <?php if (!empty($avisValides)): ?>

                    <?php
                    // La largeur dépend du nombre réel d'avis afin d'éviter les
                    // espaces vides à droite lorsqu'il y en a moins de quatre.
                    $nombreAvis = count($avisValides);
                    $classeColonneAvis = match (true) {
                        $nombreAvis === 1 => 'col-12 col-md-9 col-lg-6',
                        $nombreAvis === 2 => 'col-12 col-md-6 col-lg-5',
                        default => 'col-12 col-md-6 col-lg-4 col-xl-3',
                    };
                    ?>

                    <?php foreach ($avisValides as $avis): ?>

                        <?php
                        $nomClient = $avis->getNomUtilisateur() ?: 'Client';

                        // Les avis ne stockent pas encore de photo de profil : un portrait local
                        // est choisi de façon stable pour conserver un rendu cohérent à l'écran.
                        $avatarNumero = ((int) $avis->getIdAvis() % 4) + 1;
                        ?>

                        <div class="<?= $classeColonneAvis ?>">

                            <div class="h-100">

                                <div class="d-flex align-items-start">

                                    <img class="review-avatar me-3"
                                         src="/assets/images/avatars/<?= $avatarNumero ?>.jpg"
                                         alt="Photo de profil de <?= htmlspecialchars($nomClient) ?>">

                                    <div class="flex-grow-1">

                                        <h6 class="fw-semibold mb-1">
                                            <?= htmlspecialchars($nomClient) ?>
                                        </h6>

                                        <!-- ÉTOILES -->
                                        <div class="stars mb-2">

                                            <?php for ($i = 1; $i <= 5; $i++): ?>

                                                <?php if ($i <= (int)$avis->getNote()): ?>

                                                    <i class="bi bi-star-fill"></i>

                                                <?php else: ?>

                                                    <i class="bi bi-star"></i>

                                                <?php endif; ?>

                                            <?php endfor; ?>

                                        </div>

                                        <!-- COMMENTAIRE -->
                                        <p class="text-muted small mb-0">
                                            <span class="quote">“</span>

                                            <?= nl2br(htmlspecialchars($avis->getCommentaire())) ?>
                                        </p>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="col-12 text-center text-muted">
                        Aucun avis pour le moment
                    </div>

                <?php endif; ?>

            </div>

        </div>
    </section>

</main>
