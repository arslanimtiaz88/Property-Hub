<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| GET PROPERTY SLUG
|--------------------------------------------------------------------------
*/

$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    redirect('properties.php');
}


/*
|--------------------------------------------------------------------------
| GET PROPERTY
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        p.*,
        pt.name AS type_name
    FROM properties p
    LEFT JOIN property_types pt
        ON pt.id = p.property_type_id
    WHERE p.slug = ?
    LIMIT 1
");

$stmt->execute([$slug]);

$property = $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| PROPERTY NOT FOUND
|--------------------------------------------------------------------------
*/

if (!$property) {

    http_response_code(404);

    $pageTitle = 'Property Not Found - PropertyHub';

    require_once __DIR__ . '/includes/header.php';
    ?>

    <div class="auth-shell">

        <div class="container text-center reveal">

            <i
                class="bi bi-house-x text-brand"
                style="font-size:3.5rem;"
            ></i>

            <h2
                class="mt-3"
                style="font-family:var(--font-display);"
            >
                Property Not Found
            </h2>

            <p class="text-muted">
                The property you are looking for does not exist
                or may have been removed.
            </p>

            <a
                href="properties.php"
                class="btn btn-brand mt-2"
            >
                <i class="bi bi-arrow-left me-1"></i>
                Browse Properties
            </a>

        </div>

    </div>

    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}


/*
|--------------------------------------------------------------------------
| VIEWER ACCESS
|--------------------------------------------------------------------------
*/

$viewerRole = currentRole();
$viewerId   = $_SESSION['user_id'] ?? null;

$isOwnerOrAdmin = false;

if ($viewerRole === 'admin') {

    $isOwnerOrAdmin = true;

} elseif (
    $viewerRole === 'agent'
    && !empty($property['agent_id'])
    && (int)$property['agent_id'] === (int)$viewerId
) {

    $isOwnerOrAdmin = true;
}


/*
|--------------------------------------------------------------------------
| ONLY APPROVED PROPERTIES PUBLICLY
|--------------------------------------------------------------------------
*/

if (
    ($property['status'] ?? '') !== 'approved'
    && !$isOwnerOrAdmin
) {

    http_response_code(404);

    $pageTitle = 'Property Not Found - PropertyHub';

    require_once __DIR__ . '/includes/header.php';
    ?>

    <div class="auth-shell">

        <div class="container text-center reveal">

            <i
                class="bi bi-house-x text-brand"
                style="font-size:3.5rem;"
            ></i>

            <h2
                class="mt-3"
                style="font-family:var(--font-display);"
            >
                Property Not Available
            </h2>

            <p class="text-muted">
                This listing is not currently available for public viewing.
            </p>

            <a
                href="properties.php"
                class="btn btn-brand mt-2"
            >
                Browse Properties
            </a>

        </div>

    </div>

    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}


/*
|--------------------------------------------------------------------------
| NOTE:
| Views counter removed because your properties table does not contain
| a "views" column.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| PROPERTY IMAGES
|--------------------------------------------------------------------------
*/

$imageStmt = $pdo->prepare("
    SELECT *
    FROM property_images
    WHERE property_id = ?
    ORDER BY is_primary DESC, id ASC
");

$imageStmt->execute([
    $property['id']
]);

$images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$images) {

    $images = [
        [
            'image' => 'https://placehold.co/1200x700?text=No+Image',
            'is_primary' => 1
        ]
    ];

}


/*
|--------------------------------------------------------------------------
| AGENT
|--------------------------------------------------------------------------
*/

$agent = null;

if (!empty($property['agent_id'])) {

    $agentStmt = $pdo->prepare("
        SELECT
            u.*,
            a.bio,
            a.experience_years,
            a.office
        FROM users u
        LEFT JOIN agents a
            ON a.user_id = u.id
        WHERE u.id = ?
        LIMIT 1
    ");

    $agentStmt->execute([
        $property['agent_id']
    ]);

    $agent = $agentStmt->fetch(PDO::FETCH_ASSOC);
}


/*
|--------------------------------------------------------------------------
| AMENITIES
|--------------------------------------------------------------------------
*/

$amenities = array_filter(
    array_map(
        'trim',
        explode(',', $property['amenities'] ?? '')
    )
);


/*
|--------------------------------------------------------------------------
| FAVORITE
|--------------------------------------------------------------------------
*/

$isFav = false;

if (isLoggedIn()) {

    $favStmt = $pdo->prepare("
        SELECT id
        FROM favorites
        WHERE user_id = ?
        AND property_id = ?
        LIMIT 1
    ");

    $favStmt->execute([
        $_SESSION['user_id'],
        $property['id']
    ]);

    $isFav = (bool)$favStmt->fetch();
}


/*
|--------------------------------------------------------------------------
| PAGE TITLE
|--------------------------------------------------------------------------
*/

$pageTitle = $property['title'] . ' - PropertyHub';

require_once __DIR__ . '/includes/header.php';

?>

<div class="container py-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">

        <ol class="breadcrumb small">

            <li class="breadcrumb-item">

                <a
                    href="index.php"
                    class="footer-link text-brand text-decoration-none"
                >
                    Home
                </a>

            </li>

            <li class="breadcrumb-item">

                <a
                    href="properties.php"
                    class="text-brand text-decoration-none"
                >
                    Properties
                </a>

            </li>

            <li
                class="breadcrumb-item active"
                aria-current="page"
            >
                <?= e($property['title']) ?>
            </li>

        </ol>

    </nav>


    <!-- Preview Mode -->
    <?php if (($property['status'] ?? '') !== 'approved'): ?>

        <div class="alert alert-warning">

            <i class="bi bi-eye me-2"></i>

            Preview mode — this property's status is

            <?php
            $statusInfo = statusBadge($property['status']);
            ?>

            <span class="badge <?= e($statusInfo[0]) ?>">
                <?= e($statusInfo[1]) ?>
            </span>

            and is not yet visible to the public.

        </div>

    <?php endif; ?>


    <div class="row g-4 reveal">


        <!-- =====================================================
             PROPERTY CONTENT
        ====================================================== -->

        <div class="col-lg-8">


            <!-- Gallery -->
            <div
                id="propertyCarousel"
                class="carousel slide rounded-16 overflow-hidden mb-2"
                data-bs-ride="false"
            >

                <div class="carousel-inner">

                    <?php foreach ($images as $i => $img): ?>

                        <div
                            class="carousel-item <?= $i === 0 ? 'active' : '' ?>"
                        >

                            <img
                                src="<?= e(resolveImageUrl($img['image'])) ?>"
                                class="d-block w-100"
                                style="
                                    height:460px;
                                    object-fit:cover;
                                "
                                alt="<?= e($property['title']) ?>"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>


                <?php if (count($images) > 1): ?>

                    <button
                        class="carousel-control-prev"
                        type="button"
                        data-bs-target="#propertyCarousel"
                        data-bs-slide="prev"
                    >

                        <span class="carousel-control-prev-icon"></span>

                    </button>


                    <button
                        class="carousel-control-next"
                        type="button"
                        data-bs-target="#propertyCarousel"
                        data-bs-slide="next"
                    >

                        <span class="carousel-control-next-icon"></span>

                    </button>

                <?php endif; ?>

            </div>


            <!-- Thumbnails -->
            <?php if (count($images) > 1): ?>

                <div class="d-flex gap-2 flex-wrap mb-4">

                    <?php foreach ($images as $i => $img): ?>

                        <img
                            src="<?= e(resolveImageUrl($img['image'])) ?>"
                            data-bs-target="#propertyCarousel"
                            data-bs-slide-to="<?= (int)$i ?>"
                            style="
                                width:90px;
                                height:65px;
                                object-fit:cover;
                                cursor:pointer;
                            "
                            class="rounded border"
                            alt="Property thumbnail"
                        >

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- Property Title -->
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">

                <div>

                    <span
                        class="badge <?= $property['purpose'] === 'sale'
                            ? 'bg-brand'
                            : 'bg-brass' ?> mb-2"
                    >
                        <?= $property['purpose'] === 'sale'
                            ? 'For Sale'
                            : 'For Rent' ?>
                    </span>


                    <h1 class="h3 fw-bold mb-1">

                        <?= e($property['title']) ?>

                    </h1>


                    <p class="text-muted mb-0">

                        <i class="bi bi-geo-alt me-1"></i>

                        <?= e(
                            $property['address']
                            ?: (
                                ($property['area_name'] ?? '')
                                . ', '
                                . ($property['city'] ?? '')
                            )
                        ) ?>

                    </p>

                </div>


                <!-- Favorite -->
                <button
                    type="button"
                    class="btn btn-outline-brand favorite-btn <?= $isFav ? 'active' : '' ?>"
                    data-property-id="<?= (int)$property['id'] ?>"
                >

                    <i
                        class="bi <?= $isFav
                            ? 'bi-heart-fill'
                            : 'bi-heart' ?> me-1"
                    ></i>

                    <?= $isFav ? 'Saved' : 'Save Property' ?>

                </button>

            </div>


            <!-- Price -->
            <h3 class="property-price mb-4">

                <?= formatPrice($property['price']) ?>

                <?php if ($property['purpose'] === 'rent'): ?>

                    <span class="text-muted fs-6">
                        /month
                    </span>

                <?php endif; ?>

            </h3>


            <!-- Key Facts -->
            <div class="row g-3 text-center mb-4">

                <div class="col-4 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-door-closed text-brand"></i>

                        <div class="fw-bold">
                            <?= (int)$property['bedrooms'] ?>
                        </div>

                        <div class="small text-muted">
                            Beds
                        </div>

                    </div>

                </div>


                <div class="col-4 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-droplet text-brand"></i>

                        <div class="fw-bold">
                            <?= (int)$property['bathrooms'] ?>
                        </div>

                        <div class="small text-muted">
                            Baths
                        </div>

                    </div>

                </div>


                <div class="col-4 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-p-square text-brand"></i>

                        <div class="fw-bold">
                            <?= (int)$property['parking_spaces'] ?>
                        </div>

                        <div class="small text-muted">
                            Parking
                        </div>

                    </div>

                </div>


                <div class="col-6 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-arrows-angle-expand text-brand"></i>

                        <div class="fw-bold">
                            <?= number_format(
                                (float)$property['area'],
                                0
                            ) ?>
                        </div>

                        <div class="small text-muted">
                            <?= e($property['area_unit']) ?>
                        </div>

                    </div>

                </div>


                <div class="col-6 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-calendar3 text-brand"></i>

                        <div class="fw-bold">
                            <?= e(
                                $property['year_built']
                                ?: 'N/A'
                            ) ?>
                        </div>

                        <div class="small text-muted">
                            Year Built
                        </div>

                    </div>

                </div>


                <div class="col-12 col-md-2">

                    <div class="stat-card p-3">

                        <i class="bi bi-tag text-brand"></i>

                        <div class="fw-bold">
                            <?= e(
                                $property['type_name']
                                ?: 'N/A'
                            ) ?>
                        </div>

                        <div class="small text-muted">
                            Type
                        </div>

                    </div>

                </div>

            </div>


            <!-- Description -->
            <h5 class="fw-bold mb-2">
                Description
            </h5>

            <p class="text-muted mb-4">
                <?= nl2br(
                    e($property['description'])
                ) ?>
            </p>


            <!-- Amenities -->
            <?php if ($amenities): ?>

                <h5 class="fw-bold mb-3">
                    Amenities
                </h5>

                <div class="row g-2 mb-4">

                    <?php foreach ($amenities as $amenity): ?>

                        <div class="col-6 col-md-4">

                            <i
                                class="bi <?= e(
                                    amenityIcon($amenity)
                                ) ?> text-brand me-2"
                            ></i>

                            <?= e($amenity) ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>


        <!-- =====================================================
             SIDEBAR
        ====================================================== -->

        <div class="col-lg-4">


            <!-- Agent -->
            <?php if ($agent): ?>

                <div class="dash-sidebar mb-4">

                    <h6 class="fw-bold mb-3">
                        Listed By
                    </h6>


                    <div class="d-flex align-items-center gap-3 mb-3">

                        <img
                            src="<?= e(
                                $agent['profile_image']
                                ?: 'https://ui-avatars.com/api/?background=0B5E4F&color=fff&name='
                                . urlencode($agent['name'])
                            ) ?>"
                            class="avatar-sm"
                            alt="<?= e($agent['name']) ?>"
                        >


                        <div>

                            <div class="fw-semibold">
                                <?= e($agent['name']) ?>
                            </div>

                            <div class="small text-muted">
                                <?= (int)(
                                    $agent['experience_years'] ?? 0
                                ) ?>
                                years experience
                            </div>

                        </div>

                    </div>


                    <?php if (!empty($agent['bio'])): ?>

                        <p class="small text-muted">
                            <?= e($agent['bio']) ?>
                        </p>

                    <?php endif; ?>


                    <ul class="list-unstyled small text-muted mb-3">

                        <li class="mb-1">

                            <i class="bi bi-envelope me-2"></i>

                            <?= e($agent['email'] ?? 'N/A') ?>

                        </li>


                        <li class="mb-1">

                            <i class="bi bi-telephone me-2"></i>

                            <?= e($agent['phone'] ?? 'N/A') ?>

                        </li>


                        <?php if (!empty($agent['office'])): ?>

                            <li>

                                <i class="bi bi-building me-2"></i>

                                <?= e($agent['office']) ?>

                            </li>

                        <?php endif; ?>

                    </ul>


                    <?php if (!empty($agent['phone'])): ?>

                        <a
                            href="tel:<?= e($agent['phone']) ?>"
                            class="btn btn-brand w-100"
                        >

                            <i class="bi bi-telephone me-2"></i>

                            Contact Agent

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


            <!-- Inquiry -->
            <div class="dash-sidebar">

                <h6 class="fw-bold mb-3">
                    Send Inquiry
                </h6>


                <form class="ajax-inquiry-form">

                    <?= csrfField() ?>


                    <input
                        type="hidden"
                        name="property_id"
                        value="<?= (int)$property['id'] ?>"
                    >


                    <div class="mb-3">

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            placeholder="Your Name"
                            required
                            value="<?= isLoggedIn()
                                ? e(currentUser($pdo)['name'])
                                : '' ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="Your Email"
                            required
                            value="<?= isLoggedIn()
                                ? e(currentUser($pdo)['email'])
                                : '' ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <input
                            type="text"
                            name="phone"
                            class="form-control"
                            placeholder="Your Phone"
                            value="<?= isLoggedIn()
                                ? e(currentUser($pdo)['phone'])
                                : '' ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <textarea
                            name="message"
                            class="form-control"
                            rows="4"
                            placeholder="I'm interested in this property..."
                            required
                        ></textarea>

                    </div>


                    <button
                        type="submit"
                        class="btn btn-brand w-100"
                    >

                        <i class="bi bi-send me-1"></i>

                        Send Inquiry

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>


<?php

require_once __DIR__ . '/includes/footer.php';

?>