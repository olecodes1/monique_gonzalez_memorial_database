<?php
/**
 * public/about.php — About the memorial site
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$districtName  = $GLOBALS['mg_config']['public']['district_name'] ?? '19th Episcopal District YPD';
$encouragement = $GLOBALS['mg_config']['public']['encouragement'] ?? '';

$pageTitle    = 'About';
$publicActive = 'about';
require_once MG_INCLUDES . '/public_header.php';
?>

<!-- === HERO === -->
<section class="mg-hero mb-4">
  <div class="mg-hero-icon mb-3"><i class="fa-solid fa-dove"></i></div>
  <h1 class="mg-hero-title">About This Memorial</h1>
  <p class="mg-hero-sub mb-0">
    Monique Gonzalez Memorial &mdash; <?= e($districtName) ?>
  </p>
</section>

<!-- === ABOUT / PURPOSE === -->
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-book-open me-2 text-gold"></i>Purpose of This Site</h5>
  </div>
  <div class="card-body">
    <p>
      The <strong>Monique Gonzalez Memorial Service</strong> is a cherished tradition of the AME Church's
      Young People's Division (YPD). It is a moment where the YPD pauses to honour the lives of members who
      have <em>gone on to glory</em>.
    </p>
    <p>
      This site is the memorial record of the <strong><?= e($districtName) ?></strong>. It preserves the
      stories of our departed members &mdash; who they were, where they served, and how they touched our
      lives. Families, friends and fellow YPDers can visit each memorial page to see photographs, read the
      official tribute, view documents such as the obituary, and share a message of condolence.
    </p>
    <p class="mb-0">
      Every life is a gift. Every memory is a treasure. We remember, so that they are never forgotten.
    </p>
  </div>
</div>

<!-- === HOW TO USE === -->
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-compass me-2 text-gold"></i>How to Use This Site</h5>
  </div>
  <div class="card-body">
    <ul class="mb-0">
      <li class="mb-2"><strong>Remembered</strong> &mdash; browse the list of members who have gone on to glory.</li>
      <li class="mb-2"><strong>Visit Memorial</strong> &mdash; open a member's page to see photos, the official tribute, documents and condolences.</li>
      <li class="mb-2"><strong>Words of Comfort</strong> &mdash; read messages shared by family, friends and fellow YPDers.</li>
      <li class="mb-0"><strong>Share a Message</strong> &mdash; add a short condolence on any memorial page.</li>
    </ul>
  </div>
</div>

<?php if ($encouragement): ?>
<!-- === ENCOURAGEMENT === -->
<div class="card mg-card mg-encouragement mb-4">
  <div class="card-body">
    <h5 class="mb-2"><i class="fa-solid fa-hands-praying me-2 text-gold"></i>
      A Message from the <?= e($districtName) ?>
    </h5>
    <p class="fst-italic mb-0"><?= e($encouragement) ?></p>
  </div>
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/public_footer.php'; ?>