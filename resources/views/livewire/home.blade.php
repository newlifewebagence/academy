<div>
    {{-- Hero --}}
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <span class="pill"><x-icon name="cap" class="icon-sm" /> Par NewLife Webagence · Abidjan</span>
                <h1>Apprenez un métier du digital, <em>à votre rythme.</em></h1>
                <p class="hero-lead">Des formations vidéo pratiques, conçues par des professionnels, avec un suivi de votre progression et un certificat NewLife Academy à la fin.</p>
                <div class="hero-cta">
                    <a href="{{ route('courses.index') }}" class="btn btn-primary">Explorer les cours <x-icon name="arrow-right" class="icon-sm" /></a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-outline">Créer mon compte</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="btn btn-outline">Mon espace</a>
                    @endguest
                </div>
                <ul class="ticks">
                    <li><x-icon name="check" class="icon-sm" /> Certificat de formation</li>
                    <li><x-icon name="check" class="icon-sm" /> Sur mobile et ordinateur</li>
                    <li><x-icon name="check" class="icon-sm" /> Accès illimité aux leçons</li>
                </ul>
            </div>
            <div class="hero-visual">
                <div class="hero-photo">
                    <img src="{{ asset('images/promotion-5.jpg') }}" alt="Les diplômés de la 5e promotion de NewLife Academy, certificats en main" width="1600" height="854">
                </div>
                <div class="float-card" aria-hidden="true">
                    <div class="flex between">
                        <span class="small bold">Votre progression</span>
                        <span class="badge badge-orange">En cours</span>
                    </div>
                    <div class="xs muted mt-1">Suivez chaque leçon terminée, cours par cours.</div>
                    <div class="progress"><span style="width: 68%"></span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Atouts --}}
    <section class="section" style="padding-top:64px">
        <div class="container grid-4">
            <div class="feature">
                <span class="feature-icon"><x-icon name="video" /></span>
                <div><h3>Cours en vidéo</h3><p>Des leçons courtes, claires, à revoir autant que nécessaire.</p></div>
            </div>
            <div class="feature">
                <span class="feature-icon"><x-icon name="users" /></span>
                <div><h3>Formateurs experts</h3><p>Des professionnels qui pratiquent ce qu'ils enseignent.</p></div>
            </div>
            <div class="feature">
                <span class="feature-icon orange"><x-icon name="chart" /></span>
                <div><h3>Progression suivie</h3><p>Reprenez exactement là où vous vous êtes arrêté.</p></div>
            </div>
            <div class="feature">
                <span class="feature-icon orange"><x-icon name="award" /></span>
                <div><h3>Certificat reconnu</h3><p>Remis lors de la cérémonie de fin de promotion.</p></div>
            </div>
        </div>
    </section>

    {{-- Catégories --}}
    @if ($categories->isNotEmpty())
        <section class="section section-alt">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">Domaines</span>
                    <h2>Que voulez-vous apprendre ?</h2>
                </div>
                <div class="grid-4">
                    @foreach ($categories as $category)
                        <a href="{{ route('courses.index', ['categorie' => $category->slug]) }}" class="cat-card">
                            <span class="cat-dot" style="background: {{ $category->color }}"><x-icon name="book" /></span>
                            <span>
                                {{ $category->name }}
                                <span class="xs muted" style="display:block;font-weight:500">{{ $category->courses_count }} cours</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Cours à la une --}}
    <section class="section">
        <div class="container">
            <div class="flex between flex-wrap section-head" style="max-width:none">
                <div>
                    <span class="eyebrow">Cours à la une</span>
                    <h2 class="mb-0">Les dernières formations publiées</h2>
                </div>
                <a href="{{ route('courses.index') }}" class="btn btn-outline">Tout le catalogue</a>
            </div>
            @if ($featured->isEmpty())
                <div class="card empty">
                    <x-icon name="book" />
                    Les premières formations arrivent très bientôt.
                </div>
            @else
                <div class="grid-4">
                    @foreach ($featured as $course)
                        <x-course-card :course="$course" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Comment ça marche --}}
    <section class="section section-dark" id="comment-ca-marche">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Comment ça marche</span>
                <h2>Une plateforme, deux espaces</h2>
                <p>Créez votre compte en une minute, choisissez votre formation et commencez tout de suite.</p>
            </div>
            <div class="grid-2">
                <div>
                    <h3 class="mb-2">Pour les étudiants</h3>
                    <ol class="steps">
                        <li class="step"><span class="step-num">1</span><div><h3>Créez votre compte</h3><p>Choisissez une formation et inscrivez-vous en ligne.</p></div></li>
                        <li class="step"><span class="step-num">2</span><div><h3>Suivez vos cours</h3><p>Regardez les leçons vidéo, à votre rythme, sur mobile ou ordinateur.</p></div></li>
                        <li class="step"><span class="step-num">3</span><div><h3>Validez votre parcours</h3><p>Marquez chaque leçon terminée et visez le certificat.</p></div></li>
                    </ol>
                </div>
                <div>
                    <h3 class="mb-2">Pour les formateurs</h3>
                    <ol class="steps">
                        <li class="step"><span class="step-num">1</span><div><h3>Créez votre cours</h3><p>Titre, description, niveau, catégorie et prix.</p></div></li>
                        <li class="step"><span class="step-num">2</span><div><h3>Ajoutez vos vidéos</h3><p>Collez un lien YouTube ou Vimeo : la vidéo est détectée automatiquement.</p></div></li>
                        <li class="step"><span class="step-num">3</span><div><h3>Suivez vos étudiants</h3><p>Inscrivez-les et voyez leur progression leçon par leçon.</p></div></li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Promotions --}}
    <section class="section" id="promotions">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Nos promotions</span>
                <h2>Ils ont été certifiés NewLife Academy</h2>
                <p class="muted">Chaque session se termine par une cérémonie de remise des certificats de formation.</p>
            </div>
            <div class="gallery">
                <figure>
                    <img src="{{ asset('images/ceremonie-nb.jpg') }}" alt="Deux diplômés en toge et toque applaudissent pendant la cérémonie" loading="lazy">
                    <figcaption>Cérémonie de remise des certificats</figcaption>
                </figure>
                <figure>
                    <img src="{{ asset('images/certificat.jpg') }}" alt="Une diplômée présente son certificat de formation NewLife Academy" loading="lazy">
                </figure>
                <figure>
                    <img src="{{ asset('images/diplomes-formateur.jpg') }}" alt="Deux diplômés aux côtés de leur formateur" loading="lazy">
                </figure>
            </div>

            <div class="quote mt-4">
                <img src="{{ asset('images/temoignage.jpg') }}" alt="Une diplômée prend la parole au micro lors de la cérémonie" loading="lazy">
                <div>
                    <span class="eyebrow">Notre engagement</span>
                    <blockquote>Former des talents prêts pour le marché, les accompagner jusqu'au bout et célébrer leur réussite ensemble.</blockquote>
                    <div class="grid-3 mt-3">
                        <div><div class="stat-value">{{ $stats['courses'] }}</div><div class="stat-label">cours publié{{ $stats['courses'] > 1 ? 's' : '' }}</div></div>
                        <div><div class="stat-value">{{ $stats['instructors'] }}</div><div class="stat-label">formateur{{ $stats['instructors'] > 1 ? 's' : '' }}</div></div>
                        <div><div class="stat-value">{{ $stats['students'] }}</div><div class="stat-label">étudiant{{ $stats['students'] > 1 ? 's' : '' }}</div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="section" style="padding-top:0">
        <div class="container">
            <div class="cta-band">
                <div>
                    <h2>Prêt à rejoindre la prochaine promotion ?</h2>
                    <p>Parcourez le catalogue et choisissez la formation qui vous fera avancer.</p>
                </div>
                <a href="{{ route('courses.index') }}" class="btn btn-light">Voir les formations <x-icon name="arrow-right" class="icon-sm" /></a>
            </div>
        </div>
    </section>
</div>
