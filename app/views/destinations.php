<?php
$islandId = $island['id'] ?? '';
$islandSelection = ['pulau' => $islandId];
?>
<div class="wrap destinations" id="peta-nusantara" data-destinations>
    <nav class="destination-bar" data-destination-bar aria-label="<?= e('Jalur destinasi') ?>"<?= $island ? '' : ' hidden' ?>>
        <?php if ($island): ?>
            <a class="btn outline destination-back" href="<?= h(destinationUrl($province ? $islandSelection : [])) ?>" data-destination-link>
                <?= icon('back') ?> <?= e($province ? 'Kembali ke provinsi' : 'Kembali ke peta') ?>
            </a>
            <ol class="breadcrumbs">
                <li><a href="<?= h(destinationUrl()) ?>" data-destination-link><?= e('Destinasi') ?></a></li>
                <?php if ($province): ?>
                    <li><a href="<?= h(destinationUrl($islandSelection)) ?>" data-destination-link><?= h($island['name']) ?></a></li>
                    <li aria-current="page"><?= h($province['name']) ?></li>
                <?php else: ?>
                    <li aria-current="page"><?= h($island['name']) ?></li>
                <?php endif; ?>
            </ol>
        <?php endif; ?>
    </nav>
    <section class="atlas" aria-labelledby="atlas-title">
        <div class="atlas-header">
            <div>
                <p class="eyebrow"><?= icon('pin') ?> <?= e('Destinasi') ?></p>
                <h1 id="atlas-title" tabindex="-1"><?= e('Jelajahi') ?> <em><?= e('Nusantara.') ?></em></h1>
            </div>
            <p class="atlas-intro"><?= e('Pilih pulau di peta, lalu buka provinsi dan kota tujuanmu.') ?></p>
        </div>
        <div class="atlas-art">
            <svg class="atlas-map" viewBox="0 0 1024 374" role="group" aria-label="<?= e('Peta interaktif Indonesia. Pilih pulau untuk membuka daftar provinsi.') ?>">
                <defs>
                    <pattern id="atlas-grid" width="46" height="46" patternUnits="userSpaceOnUse">
                        <path d="M46 0H0V46" class="atlas-grid-line" fill="none"/>
                    </pattern>
                    <pattern id="atlas-land" width="6" height="6" patternUnits="userSpaceOnUse">
                        <circle cx="1" cy="1" r=".65" fill="#f1f6d9" opacity=".36"/>
                    </pattern>
                    <?php foreach ($islands as $item): ?>
                        <path id="land-<?= h($item['id']) ?>" d="<?= h($item['path']) ?>"/>
                    <?php endforeach; ?>
                </defs>
                <rect class="atlas-grid" width="1024" height="374" fill="url(#atlas-grid)" aria-hidden="true"/>
                <path class="atlas-trace" d="M118 172Q274 6 440 114T703 184T933 179" pathLength="100" aria-hidden="true"/>
                <g class="atlas-world">
                <?php foreach ($islands as $index => $item): ?>
                    <?php
                    [$x, $y] = $item['label'];
                    [$pinX, $pinY] = $item['point'];
                    $labelWidth = max(68, mb_strlen($item['name']) * 9 + 26);
                    ?>
                    <a class="atlas-island" style="--island-order: <?= $index ?>" data-destination-link data-island-link="<?= h($item['id']) ?>"
                        href="<?= h(destinationUrl(['pulau' => $item['id']])) ?>"
                        aria-label="<?= h($item['name']) ?>"
                        <?= $item['id'] === $islandId ? 'aria-current="true"' : '' ?>>
                        <use class="atlas-land" href="#land-<?= h($item['id']) ?>"/>
                        <use class="atlas-land-texture" href="#land-<?= h($item['id']) ?>" fill="url(#atlas-land)" aria-hidden="true"/>
                        <g class="atlas-marker" aria-hidden="true">
                            <path d="M<?= $pinX ?> <?= $pinY ?>L<?= $x ?> <?= $y ?>"/>
                            <circle class="atlas-ring" cx="<?= $pinX ?>" cy="<?= $pinY ?>" r="9"/>
                            <circle class="atlas-point" cx="<?= $pinX ?>" cy="<?= $pinY ?>" r="3.5"/>
                        </g>
                        <g class="atlas-label" aria-hidden="true">
                            <rect x="<?= $x - $labelWidth / 2 ?>" y="<?= $y - 15 ?>" width="<?= $labelWidth ?>" height="30" rx="8"/>
                            <text x="<?= $x ?>" y="<?= $y ?>" dominant-baseline="central" text-anchor="middle"><?= h($item['name']) ?></text>
                        </g>
                    </a>
                <?php endforeach; ?>
                </g>
            </svg>
        </div>
        <nav class="island-nav" aria-label="<?= e('Pilih pulau') ?>">
            <a href="<?= h(destinationUrl()) ?>" data-destination-link data-island-link="" <?= $island === null ? 'aria-current="true"' : '' ?>><?= e('Semua pulau') ?></a>
            <?php foreach ($islands as $item): ?>
                <a href="<?= h(destinationUrl(['pulau' => $item['id']])) ?>" data-destination-link data-island-link="<?= h($item['id']) ?>"
                    <?= $item['id'] === $islandId ? 'aria-current="true"' : '' ?>><?= h($item['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    </section>
    <section class="destination-explorer" id="jelajah-pulau" tabindex="-1" data-selected-island="<?= h($islandId) ?>"
        <?= $island ? 'aria-labelledby="explorer-title"' : 'hidden' ?>>
        <?php if ($island): ?>
        <?php
        $cityCount = array_sum(array_map(static fn ($region) => count($region['cities']), $island['provinces']));
        $title = $province['name'] ?? $island['name'];
        ?>
        <div class="island-overview" data-reveal>
            <div class="island-overview-top">
                <p class="eyebrow"><?= e($province ? 'Provinsi' : 'Pulau') ?></p>
            </div>
            <h2 id="explorer-title"><?= h($title) ?></h2>
            <?php if ($province): ?>
                <p class="island-count"><?= h(quantity(count($province['cities']), 'kota', 'city', 'cities')) ?></p>
            <?php else: ?>
                <p class="muted"><?= e($island['description']) ?></p>
                <p class="island-count"><?= h(quantity(count($island['provinces']), 'provinsi', 'province', 'provinces')) ?> <span aria-hidden="true">·</span> <?= h(quantity($cityCount, 'kota', 'city', 'cities')) ?></p>
            <?php endif; ?>
            <div class="island-art"><?php destinationLandscape($island['palette'], $title); ?></div>
        </div>
        <div class="destination-choices">
            <?php if ($province): ?>
                <h3><?= e('Pilih kota') ?></h3>
                <ul class="city-list">
                    <?php foreach ($province['cities'] as $index => $city): ?>
                        <li data-reveal style="--motion-order: <?= min($index, 5) ?>">
                            <a href="<?= h(url('hotel', ['city' => $city])) ?>"><?= icon('pin') ?> <?= h($city) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <h3><?= e('Pilih provinsi') ?></h3>
                <ul class="province-list">
                    <?php foreach ($island['provinces'] as $index => $region): ?>
                        <li data-reveal style="--motion-order: <?= min($index, 5) ?>">
                            <a class="province" href="<?= h(destinationUrl($islandSelection + ['provinsi' => $region['name']])) ?>" data-destination-link>
                                <span class="province-thumb"><?php destinationLandscape($island['palette'], $region['name']); ?></span>
                                <strong><?= h($region['name']) ?></strong>
                                <span class="province-meta"><?= h(quantity(count($region['cities']), 'kota', 'city', 'cities')) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
</div>
